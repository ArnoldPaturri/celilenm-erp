<?php

namespace Webkul\Peru\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Webkul\Account\Models\Account;
use Webkul\Account\Models\Journal;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\MoveLine;
use Webkul\Account\Models\Partner;
use Webkul\Accounting\Filament\Clusters\Vendors\Resources\BillResource;
use Webkul\Peru\Filament\Clusters\Peru;
use Webkul\Support\Models\Company;
use Webkul\Support\Support\AccesoAdministrador;

class QuickPurchase extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-arrow-up';

    protected static ?string $navigationLabel = 'Registrar compra rápida';

    protected static ?string $title = 'Registrar compra (rápido)';

    protected static ?string $cluster = Peru::class;

    protected static ?int $navigationSort = 15;

    protected string $view = 'peru::filament.pages.quick-purchase';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return AccesoAdministrador::permitido();
    }

    public function mount(): void
    {
        $this->form->fill([
            'invoice_date' => now()->format('Y-m-d'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Datos del comprobante')
                    ->description('Registra la compra con lo mínimo. Se crea una factura de proveedor en borrador (ya con cuenta de gasto y por pagar). Luego puedes abrirla para revisar o completar.')
                    ->schema([
                        Select::make('partner_id')
                            ->label('Proveedor')
                            ->searchable()
                            ->preload()
                            ->options(fn () => Partner::query()->orderBy('name')->limit(500)->pluck('name', 'id')->all())
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nombre / Raz?n social')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('tax_id')
                                    ->label('RUC / documento (opcional)')
                                    ->maxLength(20),
                            ])
                            ->createOptionUsing(function (array $data): int {
                                $partner = Partner::query()->create([
                                    'name'          => $data['name'],
                                    'tax_id'        => $data['tax_id'] ?? null,
                                    'sub_type'      => 'supplier',
                                    'supplier_rank' => 1,
                                ]);

                                return $partner->id;
                            })
                            ->required()
                            ->helperText('Selecciona un proveedor. Si no existe, usa "+ Crear opci?n" para registrarlo aqu? mismo.'),
                        DatePicker::make('invoice_date')
                            ->label('Fecha del comprobante')
                            ->required(),
                        TextInput::make('ref')
                            ->label('Serie y número (SUNAT)')
                            ->placeholder('F008-5526')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('amount_total')
                            ->label('Total (S/)')
                            ->numeric()
                            ->minValue(0.01)
                            ->required(),
                        TextInput::make('description')
                            ->label('Descripción (opcional)')
                            ->placeholder('Ej. Compra de protectores / mercadería')
                            ->maxLength(255),
                        FileUpload::make('attachment')
                            ->label('Foto/PDF/XML del comprobante')
                            ->disk('local')
                            ->directory('peru/comprobantes/compras')
                            ->preserveFilenames()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'application/pdf', 'text/xml', 'application/xml', '.xml'])
                            ->helperText('Recomendado. Se adjunta al comprobante al guardar.'),
                    ])->columns(2),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('guardar')
                ->label('Guardar compra')
                ->action('save')
                ->color('primary'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $companyId = Auth::user()?->default_company_id;
        $journal = $companyId
            ? Journal::query()->where('company_id', $companyId)->where('type', 'purchase')->first()
            : null;
        $expenseAccount = $companyId
            ? (Account::query()
                ->where('id', $journal?->default_account_id)
                ->where(owned_by_company($companyId))
                ->first()
                ?? Account::query()
                    ->where('account_type', 'expense')
                    ->where(owned_by_company($companyId))
                    ->orderBy('code')
                    ->first())
            : null;
        $partner = Partner::query()->find($data['partner_id']);
        $payableAccount = $companyId
            ? (Account::query()
                ->where('id', $partner?->property_account_payable_id)
                ->where(owned_by_company($companyId))
                ->first()
                ?? Account::query()
                    ->where('account_type', 'liability_payable')
                    ->where(owned_by_company($companyId))
                    ->orderBy('code')
                    ->first())
            : null;

        if (! $companyId || ! $journal || ! $expenseAccount || ! $payableAccount) {
            Notification::make()->title('Falta configuración contable')->body('No se encontró empresa, diario de compras o cuentas.')->danger()->send();

            return;
        }

        $amount = round((float) $data['amount_total'], 2);
        $ref = trim((string) $data['ref']);
        $name = trim((string) ($data['description'] ?? '')) ?: 'Compra '.$ref;
        $currencyId = $journal->currency_id ?: $this->defaultCurrencyId($companyId);

        $move = new Move;
        $move->move_type = 'in_invoice';
        $move->state = 'draft';
        $move->company_id = $companyId;
        $move->journal_id = $journal->id;
        $move->partner_id = (int) $data['partner_id'];
        $move->currency_id = $currencyId;
        $move->invoice_date = $data['invoice_date'];
        $move->invoice_date_due = $data['invoice_date'];
        $move->date = $data['invoice_date'];
        $move->reference = $ref;
        $move->invoice_origin = 'Registro rápido';
        $move->amount_untaxed = $amount;
        $move->amount_tax = 0;
        $move->amount_total = $amount;
        $move->amount_residual = $amount;
        $move->amount_untaxed_signed = $amount;
        $move->amount_tax_signed = 0;
        $move->amount_total_signed = $amount;
        $move->amount_residual_signed = $amount;
        $move->save();

        MoveLine::query()->create([
            'move_id'                  => $move->id,
            'company_id'               => $companyId,
            'journal_id'               => $journal->id,
            'partner_id'               => $move->partner_id,
            'account_id'               => $expenseAccount->id,
            'currency_id'              => $currencyId,
            'name'                     => $name,
            'display_type'             => 'product',
            'quantity'                 => 1,
            'price_unit'               => $amount,
            'price_subtotal'           => $amount,
            'price_total'              => $amount,
            'debit'                    => $amount,
            'credit'                   => 0,
            'balance'                  => $amount,
            'amount_currency'          => $amount,
            'amount_residual'          => 0,
            'amount_residual_currency' => 0,
        ]);

        MoveLine::query()->create([
            'move_id'                  => $move->id,
            'company_id'               => $companyId,
            'journal_id'               => $journal->id,
            'partner_id'               => $move->partner_id,
            'account_id'               => $payableAccount->id,
            'currency_id'              => $currencyId,
            'name'                     => $ref,
            'display_type'             => 'payment_term',
            'quantity'                 => 1,
            'price_unit'               => -$amount,
            'price_subtotal'           => -$amount,
            'price_total'              => -$amount,
            'debit'                    => 0,
            'credit'                   => $amount,
            'balance'                  => -$amount,
            'amount_currency'          => -$amount,
            'amount_residual'          => $amount,
            'amount_residual_currency' => $amount,
        ]);

        $this->attachFile($move, $data['attachment'] ?? null);

        Notification::make()
            ->title('Compra registrada (borrador)')
            ->body('Se creó la factura de proveedor y se adjuntó el comprobante (si subiste uno).')
            ->success()
            ->send();

        $this->redirect(BillResource::getUrl('edit', ['record' => $move->id], panel: 'admin'));
    }

    private function attachFile(Move $move, mixed $path): void
    {
        $paths = is_array($path) ? $path : [$path];
        foreach ($paths as $item) {
            if (! is_string($item) || $item === '') {
                continue;
            }

            $disk = Storage::disk('local');
            if (! $disk->exists($item)) {
                continue;
            }

            $move->attachments()->create([
                'company_id'         => $move->company_id,
                'creator_id'         => Auth::id(),
                'file_size'          => $disk->size($item),
                'name'               => basename($item),
                'file_path'          => $item,
                'original_file_name' => basename($item),
                'mime_type'          => $disk->mimeType($item) ?: 'application/octet-stream',
            ]);
        }
    }

    private function defaultCurrencyId(int $companyId): ?int
    {
        $moneda = Company::query()->whereKey($companyId)->value('currency_id');

        return $moneda ? (int) $moneda : null;
    }
}
