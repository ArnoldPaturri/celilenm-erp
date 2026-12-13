<?php

namespace Webkul\Protectores\Filament\Pages;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Webkul\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\QuantityResource as OperationQuantityResource;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource;
use Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource;
use Webkul\Inventory\Filament\Clusters\Reporting\Resources\QuantityResource;
use Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource;
use Webkul\Peru\Filament\Pages\RevisarComprobante;
use Webkul\Peru\Filament\Pages\SireReports;
use Webkul\Peru\Filament\Pages\SubirComprobante;
use Webkul\Peru\Models\ComprobanteCompra;
use Webkul\PointOfSale\Filament\Admin\Clusters\Configurations\Resources\ConfigResource;
use Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\SessionResource;
use Webkul\PointOfSale\Filament\Admin\Pages\Registers;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource;
use Webkul\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource;

class Mostrador extends Page
{
    protected static ?string $title = 'Mostrador';

    protected static ?int $navigationSort = -100;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected string $view = 'protectores::mostrador';

    protected function getViewData(): array
    {
        $panel = Filament::getCurrentPanel();
        $registered = array_merge($panel->getPages(), $panel->getResources());
        $operations = [
            [Registers::class, 'Vender', 'Abrir el punto de venta y cobrar.', 'heroicon-o-shopping-bag'],
            [InvoiceResource::class, 'Registrar venta / factura', 'Registrar boleta o factura de cliente en el ERP.', 'heroicon-o-document-text'],
            [SubirComprobante::class, 'Registrar compra', 'Sube la foto o PDF de la factura y la app la lee.', 'heroicon-o-document-arrow-up'],
            [RevisarComprobante::class, 'Revisar compras subidas', 'Confirma los productos antes de sumar stock.', 'heroicon-o-clipboard-document-check'],
            [ReceiptResource::class, 'Recibir mercadería', 'Registrar el ingreso de productos al almacén.', 'heroicon-o-truck'],
            [QuantityResource::class, 'Consultar stock', 'Ver existencias por producto y ubicación.', 'heroicon-o-cube'],
            [OperationQuantityResource::class, 'Conteo de inventario', 'Anotar lo que hay físicamente y corregir diferencias.', 'heroicon-o-clipboard-document-list'],
            [SessionResource::class, 'Caja', 'Revisar sesiones, cobros y movimientos.', 'heroicon-o-banknotes'],
        ];
        $catalog = [
            [AsistenteProducto::class, 'Alta de producto (asistente)', 'Registrar un producto nuevo con ayuda. Se aprueba antes de venderlo.', 'heroicon-o-sparkles'],
            [ProductResource::class, 'Productos y precios', 'Registrar un SKU o buscar por marca y modelo.', 'heroicon-o-tag'],
            [SireReports::class, 'Compras y ventas SIRE', 'Ver comprobantes SUNAT y nombre sugerido para archivos.', 'heroicon-o-document-chart-bar'],
            [CompanyProfileResource::class, 'Empresa y claves SUNAT', 'Pega aquí Gemini, SIRE y SOL. Solo configuración.', 'heroicon-o-key'],
            [ModeloEquipoResource::class, 'Marcas y modelos', 'Equipos compatibles con cada protector.', 'heroicon-o-device-phone-mobile'],
            [MaterialResource::class, 'Materiales', 'Goma, silicona, TPU y otros materiales.', 'heroicon-o-squares-2x2'],
            [AdicionalResource::class, 'Adicionales', 'Micas, MagSafe y otros complementos.', 'heroicon-o-plus-circle'],
            [VendorResource::class, 'Proveedores', 'Contactos y datos de compra.', 'heroicon-o-user-group'],
            [ConfigResource::class, 'Puntos de venta', 'Crear y configurar las cajas de la tienda.', 'heroicon-o-computer-desktop'],
        ];

        $links = function (array $items) use ($registered): array {
            $links = [];

            foreach ($items as [$destination, $label, $description, $icon]) {
                if (in_array($destination, $registered, true) && $destination::canAccess()) {
                    $links[] = [
                        'url'         => $destination::getUrl(panel: 'admin'),
                        'label'       => $label,
                        'description' => $description,
                        'icon'        => $icon,
                    ];
                }
            }

            return $links;
        };

        $pendientes = class_exists(ComprobanteCompra::class)
            ? ComprobanteCompra::query()->whereIn('status', [ComprobanteCompra::LEIDO, ComprobanteCompra::MANUAL])->count()
            : 0;

        return ['operations' => $links($operations), 'catalog' => $links($catalog), 'pendientes' => $pendientes];
    }
}
