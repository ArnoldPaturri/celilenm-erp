<x-filament-panels::page>
    <div class="tienda">
        <section aria-labelledby="tienda-ruta" style="border:1px solid rgba(128,128,128,.35); border-radius:.75rem; padding:1rem; margin-bottom:1.25rem;">
            <h2 id="tienda-ruta" style="margin:0 0 .5rem 0;">Tu ruta de hoy</h2>
            <ol style="margin:0; padding-left:1.35rem; line-height:1.8;">
                <li><strong>¿Qué hay en la tienda?</strong> Mira <strong>Consultar stock</strong> y los pendientes de abajo.</li>
                <li><strong>¿Llegó mercadería?</strong> Toca <strong>Registrar compra</strong>, pega o sube la factura y luego revísala en <strong>Revisar compras subidas</strong>.</li>
                <li><strong>¿Vas a vender?</strong> Toca <strong>Vender</strong> (punto de venta) y cobra. El stock baja solo.</li>
                <li><strong>¿Falta un producto nuevo?</strong> Toca <strong>Alta de producto</strong>, créalo como borrador y apruébalo cuando estés seguro.</li>
                <li><strong>Al cerrar:</strong> revisa <strong>Caja</strong>. Una vez al mes, controla en <strong>Compras y ventas SIRE</strong>.</li>
            </ol>
            <p style="margin:.6rem 0 0 0;">Si no sabes qué tocar, vuelve siempre a esta página: <strong>Mostrador</strong> es tu inicio.</p>
        </section>

        <section aria-labelledby="tienda-operaciones">
            <h2 id="tienda-operaciones">Operaciones de tienda</h2>
            <div class="tienda-operaciones">
                @forelse ($operations as $item)
                    <a class="tienda-operacion" href="{{ $item['url'] }}">
                        <span class="tienda-icono" aria-hidden="true">@svg($item['icon'])</span>
                        <span class="tienda-etiqueta">{{ $item['label'] }}@if (($item['label'] ?? '') === 'Revisar compras subidas' && ($pendientes ?? 0) > 0)<span style="background:#dc2626; color:#fff; border-radius:999px; padding:.05rem .55rem; font-size:.85rem; font-weight:700; margin-left:.5rem; vertical-align:.2rem;">{{ $pendientes }} pendiente{{ $pendientes === 1 ? '' : 's' }}</span>@endif</span>
                        <span class="tienda-detalle">{{ $item['description'] }}</span>
                        <span class="tienda-flecha" aria-hidden="true">@svg('heroicon-m-arrow-right')</span>
                    </a>
                @empty
                    <p>Tu usuario no tiene operaciones de tienda habilitadas.</p>
                @endforelse
            </div>
        </section>

        <section aria-labelledby="tienda-guia" style="margin-top: 1.5rem;">
            <h2 id="tienda-guia">Guía rápida</h2>
            <div style="display:grid; gap:1rem; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
                <div style="border:1px solid rgba(128,128,128,.25); border-radius: .75rem; padding: 1rem;">
                    <h3 style="margin:0 0 .5rem 0; font-size:1rem; font-weight:600;">Guardar comprobante de compra</h3>
                    <ol style="margin:0; padding-left:1.2rem; line-height:1.7;">
                        <li>En <strong>Registrar compra</strong>, pega la imagen con <strong>Ctrl+V</strong> o sube el PDF/foto.</li>
                        <li>Pulsa <strong>Guardar y leer</strong>.</li>
                        <li>En <strong>Revisar compras subidas</strong>, revisa proveedor, productos, subtotal e IGV.</li>
                        <li>Si es una compra de antes que ya se vendió, deja <strong>“Ingresar al inventario” apagado</strong>.</li>
                        <li>Pulsa <strong>Confirmar</strong>. El comprobante queda guardado en la factura.</li>
                    </ol>
                </div>
                <div style="border:1px solid rgba(128,128,128,.25); border-radius: .75rem; padding: 1rem;">
                    <h3 style="margin:0 0 .5rem 0; font-size:1rem; font-weight:600;">Venta / emitir comprobante</h3>
                    <ol style="margin:0; padding-left:1.2rem; line-height:1.7;">
                        <li>Registra la venta en <strong>Vender</strong> (POS) o en <strong>Registrar venta / factura</strong>.</li>
                        <li>Emite la boleta/factura en el portal SUNAT (fase actual).</li>
                        <li>Anota el número SUNAT en la referencia (ej. <code>B001-000012</code>).</li>
                        <li>Guarda la constancia PDF/XML y adjúntala al registro.</li>
                    </ol>
                </div>
            </div>
        </section>

        @if ($catalog)
            <section aria-labelledby="tienda-catalogo" style="margin-top: 1.5rem;">
                <h2 id="tienda-catalogo">Catálogo y configuración</h2>
                <div class="tienda-catalogo">
                    @foreach ($catalog as $item)
                        <a class="tienda-enlace" href="{{ $item['url'] }}">
                            <span class="tienda-icono" aria-hidden="true">@svg($item['icon'])</span>
                            <span><strong>{{ $item['label'] }}</strong><span class="tienda-detalle">{{ $item['description'] }}</span></span>
                            <span class="tienda-flecha" aria-hidden="true">@svg('heroicon-m-chevron-right')</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
