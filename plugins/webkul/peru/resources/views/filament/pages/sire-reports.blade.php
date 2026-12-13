<x-filament-panels::page>
    <form wire:submit.prevent="cargarReportes">
        {{ $this->form }}
    </form>

    <x-filament::section>
        <x-slot name="heading">Nombre sugerido para archivo</x-slot>
        <x-slot name="description">Usa este nombre al guardar foto/PDF/XML del comprobante para no perderlo. Luego adjúntalo a la factura/compra en el ERP. Abajo comparas lo que SUNAT tiene contra lo que registraste.</x-slot>

        <div class="grid gap-4 md:grid-cols-4">
            <div>
                <label class="text-sm font-medium text-gray-950 dark:text-white">Tipo</label>
                <select wire:model.live="archivo_tipo" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-white/5 dark:text-white">
                    <option value="compra">Compra</option>
                    <option value="venta">Venta</option>
                </select>
            </div>
            <div>
                <label class="text-sm font-medium text-gray-950 dark:text-white">Fecha (AAAA-MM-DD)</label>
                <input type="text" wire:model.live="archivo_fecha" placeholder="2026-11-09" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-white/5 dark:text-white" />
            </div>
            <div>
                <label class="text-sm font-medium text-gray-950 dark:text-white">RUC proveedor/cliente</label>
                <input type="text" wire:model.live="archivo_doc" placeholder="20606459387" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-white/5 dark:text-white" />
            </div>
            <div>
                <label class="text-sm font-medium text-gray-950 dark:text-white">Serie-Número</label>
                <input type="text" wire:model.live="archivo_serie_numero" placeholder="F008-5526" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-white/5 dark:text-white" />
            </div>
        </div>

        <div class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-white/10 dark:bg-white/5">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Nombre sugerido (copia y pega)</div>
            <div class="mt-1 select-all font-mono text-sm text-gray-950 dark:text-white">{{ $this->nombreArchivoSugerido() }}</div>
            <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">Ejemplo final: <span class="font-mono">{{ $this->nombreArchivoSugerido() }}.pdf</span> (o .jpg / .xml)</div>
        </div>
    </x-filament::section>

    @php
        $sections = [
            [
                'titulo' => 'Ventas (RVIE - SUNAT)',
                'subtitulo' => 'Comprobantes de venta declarados en SUNAT vs facturas/boletas en el ERP. SIRE trae comprobantes (totales), no detalle por producto.',
                'data' => $this->rvie,
                'vacio' => 'No hay conciliación RVIE guardada para este periodo. Descarga y concilia desde Empresa (SUNAT).',
            ],
            [
                'titulo' => 'Compras (RCE - SUNAT)',
                'subtitulo' => 'Comprobantes de compra declarados en SUNAT vs facturas de proveedor en el ERP. SIRE trae comprobantes (totales), no detalle por producto.',
                'data' => $this->rce,
                'vacio' => 'No hay conciliación RCE guardada para este periodo. Descarga y concilia desde Empresa (SUNAT).',
            ],
        ];

        $erpSections = [
            [
                'titulo' => 'Ventas registradas en ERP (detalle)',
                'subtitulo' => 'Facturas/boletas de cliente registradas en el ERP para el periodo, con productos y cantidades.',
                'rows' => $this->ventasErp,
                'vacio' => 'No hay ventas registradas en el ERP para este periodo.',
                'partnerLabel' => 'Cliente',
            ],
            [
                'titulo' => 'Compras registradas en ERP (detalle)',
                'subtitulo' => 'Facturas de proveedor registradas en el ERP para el periodo, con productos y cantidades.',
                'rows' => $this->comprasErp,
                'vacio' => 'No hay compras registradas en el ERP para este periodo.',
                'partnerLabel' => 'Proveedor',
            ],
        ];
    @endphp

    <div class="space-y-6">
        @foreach ($sections as $section)
            @php($report = $section['data'])
            <x-filament::section>
                <x-slot name="heading">{{ $section['titulo'] }}</x-slot>
                <x-slot name="description">{{ $section['subtitulo'] }}</x-slot>

                @if (! $report)
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $section['vacio'] }}
                    </div>
                @else
                    <div class="grid gap-4 md:grid-cols-3 xl:grid-cols-6">
                        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">SUNAT</div>
                            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $report['total_sunat'] ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">ERP</div>
                            <div class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $report['total_erp'] ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Coinciden</div>
                            <div class="mt-1 text-2xl font-semibold text-success-600 dark:text-success-400">{{ $report['coinciden'] ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Faltan en ERP</div>
                            <div class="mt-1 text-2xl font-semibold text-danger-600 dark:text-danger-400">{{ count($report['faltan_en_erp'] ?? []) }}</div>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Faltan en SUNAT</div>
                            <div class="mt-1 text-2xl font-semibold text-warning-600 dark:text-warning-400">{{ count($report['faltan_en_sunat'] ?? []) }}</div>
                        </div>
                        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Montos distintos</div>
                            <div class="mt-1 text-2xl font-semibold text-warning-600 dark:text-warning-400">{{ count($report['monto_diferente'] ?? []) }}</div>
                        </div>
                    </div>

                    <div class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                        Periodo: <span class="font-medium">{{ $report['periodo'] ?? $this->periodo }}</span>
                        @if (! empty($report['_archivo']))
                            · Archivo: <span class="font-mono">{{ $report['_archivo'] }}</span>
                        @endif
                    </div>

                    <div class="mt-6 space-y-6">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Faltan en ERP (están en SUNAT)</h3>
                            @php($rows = $report['faltan_en_erp'] ?? [])
                            @if (empty($rows))
                                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Ninguno.</p>
                            @else
                                <div class="mt-2 overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
                                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                                        <thead class="bg-gray-50 dark:bg-white/5">
                                            <tr>
                                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-300">Fecha</th>
                                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-300">Comprobante</th>
                                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-300">Proveedor / Cliente</th>
                                                <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-300">Total</th>
                                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-300">Moneda</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                            @foreach ($rows as $row)
                                                <tr>
                                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $row['fecha'] ?? '' }}</td>
                                                    <td class="px-3 py-2 font-medium text-gray-950 dark:text-white">{{ $row['numero_completo'] ?? (($row['serie'] ?? '').'-'.($row['numero'] ?? '')) }}</td>
                                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">
                                                        <div class="font-medium text-gray-950 dark:text-white">{{ $row['partner_name'] ?: '—' }}</div>
                                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $row['ruc'] ?? '' }}</div>
                                                    </td>
                                                    <td class="px-3 py-2 text-right text-gray-700 dark:text-gray-200">{{ number_format((float) ($row['total'] ?? 0), 2) }}</td>
                                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $row['moneda'] ?? '' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Faltan en SUNAT (están en ERP)</h3>
                            @php($rows = $report['faltan_en_sunat'] ?? [])
                            @if (empty($rows))
                                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Ninguno.</p>
                            @else
                                <div class="mt-2 overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
                                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                                        <thead class="bg-gray-50 dark:bg-white/5">
                                            <tr>
                                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-300">Fecha</th>
                                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-300">ERP</th>
                                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-300">Referencia</th>
                                                <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-300">Total</th>
                                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-300">Estado</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                            @foreach ($rows as $row)
                                                <tr>
                                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $row['fecha'] ?? '' }}</td>
                                                    <td class="px-3 py-2 font-medium text-gray-950 dark:text-white">{{ $row['erp_name'] ?? '' }}</td>
                                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $row['erp_ref'] ?? '' }}</td>
                                                    <td class="px-3 py-2 text-right text-gray-700 dark:text-gray-200">{{ number_format((float) ($row['erp_total'] ?? 0), 2) }}</td>
                                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $row['erp_state'] ?? '' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Montos diferentes</h3>
                            @php($rows = $report['monto_diferente'] ?? [])
                            @if (empty($rows))
                                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Ninguno.</p>
                            @else
                                <div class="mt-2 overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
                                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                                        <thead class="bg-gray-50 dark:bg-white/5">
                                            <tr>
                                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-300">Comprobante</th>
                                                <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-300">SUNAT</th>
                                                <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-300">ERP</th>
                                                <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-300">Diferencia</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                            @foreach ($rows as $row)
                                                <tr>
                                                    <td class="px-3 py-2 font-medium text-gray-950 dark:text-white">{{ $row['numero_completo'] ?? (($row['serie'] ?? '').'-'.($row['numero'] ?? '')) }}</td>
                                                    <td class="px-3 py-2 text-right text-gray-700 dark:text-gray-200">{{ number_format((float) ($row['total'] ?? 0), 2) }}</td>
                                                    <td class="px-3 py-2 text-right text-gray-700 dark:text-gray-200">{{ number_format((float) ($row['erp_total'] ?? 0), 2) }}</td>
                                                    <td class="px-3 py-2 text-right font-medium text-warning-700 dark:text-warning-400">{{ number_format((float) ($row['diferencia'] ?? 0), 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </x-filament::section>
        @endforeach

        @foreach ($erpSections as $section)
            <x-filament::section>
                <x-slot name="heading">{{ $section['titulo'] }}</x-slot>
                <x-slot name="description">{{ $section['subtitulo'] }}</x-slot>

                @if (empty($section['rows']))
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $section['vacio'] }}</div>
                @else
                    <div class="space-y-4">
                        @foreach ($section['rows'] as $move)
                            <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div class="text-sm font-semibold text-gray-950 dark:text-white">
                                            {{ $move['documento'] }}
                                            <span class="ml-2 text-xs font-normal text-gray-500 dark:text-gray-400">{{ $move['fecha'] }}</span>
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $section['partnerLabel'] }}: {{ $move['partner'] }} · Estado: {{ $move['estado'] }}</div>
                                    </div>
                                    <div class="text-sm font-semibold text-gray-950 dark:text-white">Total: S/ {{ number_format((float) $move['total'], 2) }}</div>
                                </div>

                                <div class="mt-3 overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                                        <thead class="bg-gray-50 dark:bg-white/5">
                                            <tr>
                                                <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-300">Producto / descripción</th>
                                                <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-300">Cantidad</th>
                                                <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-300">P. unitario</th>
                                                <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-300">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                            @forelse ($move['lineas'] as $line)
                                                <tr>
                                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $line['producto'] }}</td>
                                                    <td class="px-3 py-2 text-right text-gray-700 dark:text-gray-200">{{ number_format((float) $line['cantidad'], 2) }}</td>
                                                    <td class="px-3 py-2 text-right text-gray-700 dark:text-gray-200">{{ number_format((float) $line['precio_unitario'], 2) }}</td>
                                                    <td class="px-3 py-2 text-right text-gray-700 dark:text-gray-200">{{ number_format((float) $line['total'], 2) }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4" class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400">Sin líneas de producto.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
