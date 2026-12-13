<x-filament-panels::page>
    <div class="tienda">
        @if (! $sesion)
            <section aria-labelledby="caja-sin-sesion" style="border:1px solid rgba(128,128,128,.35); border-radius:.75rem; padding:1.25rem;">
                <h2 id="caja-sin-sesion" style="margin-top:0;">No hay caja abierta</h2>
                <p style="margin:0 0 1rem 0; line-height:1.7;">
                    Para vender y llevar la caja del día, abre el punto de venta.
                    Al terminar, vuelve aquí para cerrar la caja y cuadrar el efectivo.
                </p>
                <a class="fi-btn fi-btn-color-primary fi-btn-size-md" href="{{ $urlAbrirCaja }}" style="display:inline-flex; align-items:center; gap:.5rem; padding:.75rem 1.25rem; border-radius:.6rem; background:#4547a8; color:#fff; font-weight:650; text-decoration:none;">
                    Abrir punto de venta
                </a>
            </section>
        @else
            <section aria-labelledby="caja-resumen">
                <h2 id="caja-resumen">Resumen de la caja</h2>
                <div style="display:grid; gap:1rem; grid-template-columns:repeat(auto-fit, minmax(15rem, 1fr));">
                    <div style="border:1px solid rgba(128,128,128,.3); border-top:4px solid #4547a8; border-radius:.75rem; padding:1rem;">
                        <div style="font-size:.95rem; color:#5a5e7a;">Caja</div>
                        <div style="font-size:1.35rem; font-weight:700;">{{ $sesion->name }}</div>
                        <div style="color:#5a5e7a;">Abierta {{ $sesion->started_at?->format('d/m/Y H:i') }}</div>
                    </div>
                    <div style="border:1px solid rgba(128,128,128,.3); border-top:4px solid #29abe2; border-radius:.75rem; padding:1rem;">
                        <div style="font-size:.95rem; color:#5a5e7a;">Ventas cobradas</div>
                        <div style="font-size:1.75rem; font-weight:700;">S/ {{ number_format($totalCobrado, 2) }}</div>
                        <div style="color:#5a5e7a;">{{ $ordenes->count() }} {{ $ordenes->count() === 1 ? 'venta' : 'ventas' }}</div>
                    </div>
                    <div style="border:1px solid rgba(128,128,128,.3); border-top:4px solid #74b9a6; border-radius:.75rem; padding:1rem;">
                        <div style="font-size:.95rem; color:#5a5e7a;">Efectivo esperado</div>
                        <div style="font-size:1.75rem; font-weight:700;">S/ {{ number_format($esperado, 2) }}</div>
                        <div style="color:#5a5e7a;">Inicio S/ {{ number_format((float) $sesion->cash_balance_start, 2) }}</div>
                    </div>
                </div>
            </section>

            <section aria-labelledby="caja-pagos">
                <h2 id="caja-pagos">Cómo pagaron</h2>
                @if (count($pagos))
                    <div style="display:grid; gap:1rem; grid-template-columns:repeat(auto-fit, minmax(14rem, 1fr));">
                        @foreach ($pagos as $pago)
                            <div style="border:1px solid rgba(128,128,128,.3); border-radius:.75rem; padding:1rem;">
                                <div style="font-size:.95rem; color:#5a5e7a;">{{ $pago['metodo'] }}</div>
                                <div style="font-size:1.5rem; font-weight:700;">S/ {{ number_format($pago['total'], 2) }}</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p style="margin:0;">Todavía no hay cobros en esta caja.</p>
                @endif
            </section>

            <section aria-labelledby="caja-ventas">
                <h2 id="caja-ventas">Ventas del día</h2>
                <div style="overflow-x:auto; border:1px solid rgba(128,128,128,.3); border-radius:.75rem;">
                    <table style="width:100%; border-collapse:collapse; min-width:40rem;">
                        <thead>
                            <tr style="background:#eef0ff; text-align:left;">
                                <th style="padding:.75rem;">Comprobante</th>
                                <th style="padding:.75rem;">Hora</th>
                                <th style="padding:.75rem;">Cliente</th>
                                <th style="padding:.75rem;">Estado</th>
                                <th style="padding:.75rem; text-align:right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ordenes as $orden)
                                @php($estado = $orden->state instanceof \BackedEnum ? $orden->state->value : $orden->state)
                                <tr style="border-top:1px solid rgba(128,128,128,.25);">
                                    <td style="padding:.75rem; font-weight:650;">{{ $orden->name }}</td>
                                    <td style="padding:.75rem;">{{ $orden->ordered_at?->format('H:i') }}</td>
                                    <td style="padding:.75rem;">{{ $orden->partner?->name ?? 'Cliente varios' }}</td>
                                    <td style="padding:.75rem;">{{ match ($estado) {
                                        'paid' => 'Pagada',
                                        'done' => 'Completada',
                                        'invoiced' => 'Facturada',
                                        'cancel' => 'Anulada',
                                        default => 'Borrador',
                                    } }}</td>
                                    <td style="padding:.75rem; text-align:right;">S/ {{ number_format((float) $orden->amount_total, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="padding:1rem;">Aún no hay ventas en esta caja.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
