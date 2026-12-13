<?php

namespace Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Throwable;
use Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource;
use Webkul\Peru\Services\SireService;

class EditCompanyProfile extends EditRecord
{
    protected static string $resource = CompanyProfileResource::class;

    protected static ?string $navigationLabel = null;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('probarSire')
                ->label('Probar conexión SIRE')
                ->icon('heroicon-o-signal')
                ->color('gray')
                ->action(function (): void {
                    try {
                        $result = app(SireService::class)->testConnection($this->getRecord());

                        Notification::make()
                            ->title('Conexión SIRE correcta')
                            ->body($result['message'])
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('No se pudo probar la conexión SIRE')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('consultarPeriodosSire')
                ->label('Consultar periodos RVIE')
                ->icon('heroicon-o-calendar-days')
                ->color('gray')
                ->action(function (): void {
                    try {
                        $result = app(SireService::class)->consultarPeriodosRvie($this->getRecord());

                        Notification::make()
                            ->title($result['ok'] ? 'Periodos RVIE consultados' : 'No se pudieron consultar los periodos')
                            ->body(($result['message'] ?? 'Sin mensaje').(isset($result['path']) ? "\nArchivo: storage/app/private/{$result['path']}" : ''))
                            ->status($result['ok'] ? 'success' : 'danger')
                            ->persistent()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Error al consultar periodos RVIE')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('descargarRvie')
                ->label('Descargar RVIE')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->form([
                    TextInput::make('periodo')
                        ->label('Periodo (AAAAMM)')
                        ->placeholder(now()->format('Ym'))
                        ->default(now()->format('Ym'))
                        ->required()
                        ->regex('/^\d{6}$/')
                        ->helperText('Ejemplo: 202611 para noviembre 2026.'),
                    Select::make('tipo')
                        ->label('Tipo de descarga')
                        ->options([
                            'propuesta' => 'Propuesta RVIE (exportapropuesta)',
                            'periodo'   => 'Registro RVIE por periodo (descarga)',
                        ])
                        ->default('propuesta')
                        ->required(),
                    Select::make('formato')
                        ->label('Formato')
                        ->options([
                            '0' => 'TXT',
                            '1' => 'Excel',
                        ])
                        ->default('0')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    try {
                        $service = app(SireService::class);
                        $result = $data['tipo'] === 'periodo'
                            ? $service->exportRviePeriod($this->getRecord(), $data['periodo'], $data['formato'])
                            : $service->exportRvieProposal($this->getRecord(), $data['periodo'], $data['formato']);

                        $body = $result['message'] ?? 'Sin mensaje';
                        if (! empty($result['ticket'])) {
                            $body .= "\nTicket: {$result['ticket']}";
                        }
                        if (! empty($result['path'])) {
                            $body .= "\nArchivo: storage/app/private/{$result['path']}";
                        }
                        if (! empty($result['status'])) {
                            $body .= "\nHTTP: {$result['status']}";
                        }

                        Notification::make()
                            ->title($result['ok'] ? 'Solicitud RVIE procesada' : 'La solicitud RVIE devolvió un error')
                            ->body($body)
                            ->status($result['ok'] ? 'success' : 'danger')
                            ->persistent()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Error al descargar RVIE')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('conciliarRvie')
                ->label('Conciliar RVIE')
                ->icon('heroicon-o-document-magnifying-glass')
                ->color('warning')
                ->form([
                    TextInput::make('periodo')
                        ->label('Periodo (AAAAMM)')
                        ->default('202611')
                        ->required()
                        ->regex('/^\d{6}$/')
                        ->helperText('Usa un periodo que ya hayas descargado (ej. 202611).'),
                ])
                ->action(function (array $data): void {
                    try {
                        $result = app(SireService::class)->reconciliarRvie($this->getRecord(), $data['periodo']);
                        $report = $result['report'] ?? [];
                        $body = 'SUNAT: '.($report['total_sunat'] ?? 0)
                            .' | ERP: '.($report['total_erp'] ?? 0)
                            .' | Coinciden: '.($report['coinciden'] ?? 0)
                            .' | Faltan en ERP: '.count($report['faltan_en_erp'] ?? [])
                            .' | Faltan en SUNAT: '.count($report['faltan_en_sunat'] ?? [])
                            .' | Montos distintos: '.count($report['monto_diferente'] ?? [])
                            ."\nArchivo: storage/app/private/".($result['path'] ?? '');

                        Notification::make()
                            ->title('Conciliación RVIE generada')
                            ->body($body)
                            ->success()
                            ->persistent()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('No se pudo conciliar el RVIE')
                            ->body($exception->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),

            Action::make('descargarRce')
                ->label('Descargar RCE')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->form([
                    TextInput::make('periodo')
                        ->label('Periodo (AAAAMM)')
                        ->placeholder(now()->format('Ym'))
                        ->default(now()->format('Ym'))
                        ->required()
                        ->regex('/^\d{6}$/')
                        ->helperText('Ejemplo: 202611 para noviembre 2026.'),
                    Select::make('tipo')
                        ->label('Tipo de descarga')
                        ->options([
                            'propuesta' => 'Propuesta RCE (exportacioncomprobantepropuesta)',
                            'periodo'   => 'Registro RCE por periodo (descarga)',
                        ])
                        ->default('propuesta')
                        ->required(),
                    Select::make('formato')
                        ->label('Formato')
                        ->options([
                            '0' => 'TXT',
                            '1' => 'Excel',
                        ])
                        ->default('0')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    try {
                        $service = app(SireService::class);
                        $result = $data['tipo'] === 'periodo'
                            ? $service->exportRcePeriod($this->getRecord(), $data['periodo'], $data['formato'])
                            : $service->exportRceProposal($this->getRecord(), $data['periodo'], $data['formato']);

                        $body = $result['message'] ?? 'Sin mensaje';
                        if (! empty($result['ticket'])) {
                            $body .= "\nTicket: {$result['ticket']}";
                        }
                        if (! empty($result['path'])) {
                            $body .= "\nArchivo: storage/app/private/{$result['path']}";
                        }
                        if (! empty($result['status'])) {
                            $body .= "\nHTTP: {$result['status']}";
                        }

                        Notification::make()
                            ->title($result['ok'] ? 'Solicitud RCE procesada' : 'La solicitud RCE devolvi? un error')
                            ->body($body)
                            ->status($result['ok'] ? 'success' : 'danger')
                            ->persistent()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Error al descargar RCE')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('conciliarRce')
                ->label('Conciliar RCE')
                ->icon('heroicon-o-document-magnifying-glass')
                ->color('warning')
                ->form([
                    TextInput::make('periodo')
                        ->label('Periodo (AAAAMM)')
                        ->default('202611')
                        ->required()
                        ->regex('/^\d{6}$/')
                        ->helperText('Usa un periodo que ya hayas descargado (ej. 202611).'),
                ])
                ->action(function (array $data): void {
                    try {
                        $result = app(SireService::class)->reconciliarRce($this->getRecord(), $data['periodo']);
                        $report = $result['report'] ?? [];
                        $body = 'SUNAT: '.($report['total_sunat'] ?? 0)
                            .' | ERP: '.($report['total_erp'] ?? 0)
                            .' | Coinciden: '.($report['coinciden'] ?? 0)
                            .' | Faltan en ERP: '.count($report['faltan_en_erp'] ?? [])
                            .' | Faltan en SUNAT: '.count($report['faltan_en_sunat'] ?? [])
                            .' | Montos distintos: '.count($report['monto_diferente'] ?? [])
                            ."\nArchivo: storage/app/private/".($result['path'] ?? '');

                        Notification::make()
                            ->title('Conciliaci?n RCE generada')
                            ->body($body)
                            ->success()
                            ->persistent()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('No se pudo conciliar el RCE')
                            ->body($exception->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }
}
