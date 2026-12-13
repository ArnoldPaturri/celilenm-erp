<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div style="margin-top: 1rem;">
            <x-filament::button type="submit" icon="heroicon-o-check-circle">
                Guardar compra
            </x-filament::button>
        </div>
    </form>

    <x-filament::section style="margin-top: 1.5rem;">
        <x-slot name="heading">Cómo usarlo</x-slot>
        <ul style="margin:0; padding-left: 1.2rem; line-height: 1.8;">
            <li>Completa proveedor, fecha, serie-número y total.</li>
            <li>Sube la foto/PDF/XML del comprobante (recomendado).</li>
            <li>Al guardar se crea una <strong>factura de proveedor en borrador</strong> con el comprobante adjunto.</li>
            <li>Si necesitas agregar productos/cantidades detalladas, abre la factura creada y edítala.</li>
        </ul>
    </x-filament::section>
</x-filament-panels::page>
