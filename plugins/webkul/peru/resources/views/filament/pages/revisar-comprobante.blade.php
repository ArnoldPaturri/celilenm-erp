<x-filament-panels::page>
    @if (! $comprobanteId)
        <x-filament::section>
            <x-slot name="heading">Comprobantes por revisar</x-slot>
            <x-slot name="description">Estos comprobantes se subieron y están esperando tu confirmación. Ninguno suma stock hasta que lo confirmes.</x-slot>

            @php($pendientes = $this->pendientes())

            @if (empty($pendientes))
                <p class="text-sm text-gray-500 dark:text-gray-400">No hay comprobantes pendientes.</p>
            @else
                <div class="space-y-3">
                    @foreach ($pendientes as $c)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 p-4 dark:border-white/10">
                            <div>
                                <div class="font-semibold text-gray-950 dark:text-white">{{ $c->original_name }}</div>
                                <div class="text-sm text-gray-600 dark:text-gray-300">
                                    @if ($c->status === 'leido')
                                        Leído automáticamente. Revisa los productos antes de confirmar.
                                    @else
                                        No se pudo leer: {{ $c->error }}
                                    @endif
                                </div>
                            </div>
                            <x-filament::button tag="a" href="?comprobante={{ $c->id }}" icon="heroicon-o-eye">
                                {{ $c->status === 'leido' ? 'Revisar' : 'Ingresar a mano' }}
                            </x-filament::button>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    @else
        <div style="border:1px solid rgba(128,128,128,.35); border-radius:.75rem; padding:1rem; margin-bottom:1rem;">
            <p style="margin:0 0 .35rem 0; font-weight:600;">Paso 2 de 3 · Revisar y confirmar</p>
            <p style="margin:0;">Revisa proveedor, fecha, subtotal e IGV y cada producto. Si falta un producto, usa <strong>“Crear opción”</strong> dentro de <strong>Nuestro producto</strong>: se crea, se aprueba y queda seleccionado. Si es compra histórica ya vendida, deja <strong>“Ingresar al inventario” apagado</strong> antes de confirmar.</p>
        </div>

        <form wire:submit.prevent="confirmar">
            {{ $this->form }}
        </form>
    @endif
</x-filament-panels::page>
