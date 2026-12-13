<x-filament-panels::page>
    <form wire:submit.prevent="guardarBorrador">
        {{ $this->form }}
    </form>

    @if (! empty($duplicados))
        <x-filament::section>
            <x-slot name="heading">Productos parecidos que ya existen</x-slot>
            <x-slot name="description">Si alguno es el mismo producto, no lo guardes de nuevo. Avísame para unificarlos.</x-slot>

            <div class="space-y-3">
                @foreach ($duplicados as $dup)
                    <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                        <div class="font-semibold text-gray-950 dark:text-white">{{ $dup['nombre'] }}</div>
                        <div class="text-sm text-gray-600 dark:text-gray-300">
                            Coincidencia: {{ implode(', ', $dup['motivos']) }} ·
                            Estado: {{ $dup['estado'] === 'aprobado' ? 'aprobado' : 'pendiente de aprobar' }}
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endif

    <x-filament::section>
        <x-slot name="heading">Pendientes de aprobar</x-slot>
        <x-slot name="description">Un producto en borrador no se vende, no está en el POS y no suma stock hasta que lo apruebes.</x-slot>

        @php($pendientes = $this->borradores())

        @if ($pendientes->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">No hay productos pendientes.</p>
        @else
            <div class="space-y-3">
                @foreach ($pendientes as $ficha)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 p-4 dark:border-white/10">
                        <div>
                            <div class="font-semibold text-gray-950 dark:text-white">{{ $ficha->producto->name }}</div>
                            <div class="text-sm text-gray-600 dark:text-gray-300">
                                Compra S/ {{ number_format((float) $ficha->producto->cost, 2) }} ·
                                Venta S/ {{ number_format((float) $ficha->producto->price, 2) }} ·
                                Origen: {{ $ficha->origen }}
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($this->parecidosA($ficha) as $parecido)
                                <x-filament::button wire:click="unirCon({{ $ficha->id }}, {{ $parecido['product_id'] }})" color="warning" outlined>
                                    Es el mismo que: {{ $parecido['nombre'] }}
                                </x-filament::button>
                            @endforeach
                            <x-filament::button wire:click="aprobar({{ $ficha->id }})" icon="heroicon-o-check-circle" color="success">
                                Aprobar
                            </x-filament::button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
