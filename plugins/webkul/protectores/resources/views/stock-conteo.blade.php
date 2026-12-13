<x-filament-panels::page>
    <div class="tienda">
        <section aria-labelledby="conteo-ayuda" style="border:1px solid rgba(128,128,128,.35); border-radius:.75rem; padding:1rem;">
            <h2 id="conteo-ayuda" style="margin-top:0;">Cómo contar</h2>
            <p style="margin:0; line-height:1.7;">
                Esta es la lista de todo lo que vendes, aunque el sistema diga que hay cero.
                Cuenta lo que hay físicamente en la tienda y pulsa <strong>Contar</strong>.
                Si el número no coincide, el ERP corrige el stock y deja un registro del ajuste.
            </p>
        </section>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
