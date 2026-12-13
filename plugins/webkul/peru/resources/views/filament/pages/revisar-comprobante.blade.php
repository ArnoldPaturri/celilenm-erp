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
        <style>
            .revision-grid { display: grid; gap: 1.25rem; grid-template-columns: minmax(300px, 420px) minmax(0, 1fr); align-items: start; }
            @media (max-width: 1100px) { .revision-grid { grid-template-columns: 1fr; } }
            .revision-foto { position: sticky; top: 1rem; border: 1px solid rgba(128,128,128,.35); border-radius: .75rem; padding: 1rem; }
            .revision-foto img { width: 100%; height: auto; max-height: calc(100vh - 180px); object-fit: contain; background: #fff; border-radius: .5rem; }
            @media (max-width: 1100px) { .revision-foto { position: static; } .revision-foto img { max-height: 60vh; } }
        </style>
        @php($actual = $this->comprobanteActual())
        <div class="revision-grid">
            @if ($actual && \Illuminate\Support\Facades\Storage::disk('public')->exists($actual->file_path))
                <div class="revision-foto">
                    <p style="margin:0 0 .5rem 0; font-weight:600;">Foto/PDF subido</p>
                    @if (str_starts_with((string) $actual->mime_type, 'image/'))
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($actual->file_path) }}" alt="Comprobante subido">
                    @elseif ($actual->mime_type === 'application/pdf' || str_ends_with(strtolower($actual->file_path), '.pdf'))
                        <iframe src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($actual->file_path) }}" title="Comprobante PDF" style="width:100%; height:520px; border:1px solid rgba(128,128,128,.35); border-radius:.5rem;"></iframe>
                        <p style="margin:.5rem 0 0 0;"><a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($actual->file_path) }}" target="_blank" rel="noopener">Abrir PDF en otra pestaña</a></p>
                    @else
                        <p style="margin:0;"><a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($actual->file_path) }}" target="_blank" rel="noopener">Abrir archivo subido</a></p>
                    @endif
                    <p style="margin:.5rem 0 0 0; font-size:.9rem;">{{ $actual->original_name }}</p>
                    <p style="margin:.25rem 0 0 0;">Compara la foto contra cada línea del formulario antes de confirmar.</p>
                </div>
            @endif

            <div>
                <div style="border:1px solid rgba(128,128,128,.35); border-radius:.75rem; padding:1rem; margin-bottom:1rem;">
                    <p style="margin:0 0 .35rem 0; font-weight:600;">Paso 2 de 3 · Revisar y confirmar</p>
                    <p style="margin:0;">Revisa proveedor, fecha, subtotal e IGV y cada producto contra la foto. Si falta un producto, usa <strong>“Crear opción”</strong> dentro de <strong>Nuestro producto</strong>: se crea, se aprueba y queda seleccionado. Si es compra histórica ya vendida, deja <strong>“Ingresar al inventario” apagado</strong> antes de confirmar.</p>
                </div>

                <form wire:submit.prevent="confirmar">
                    {{ $this->form }}
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>
