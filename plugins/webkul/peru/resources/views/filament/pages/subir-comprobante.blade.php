<x-filament-panels::page>
    <div style="border:2px dashed rgba(128,128,128,.45); border-radius:.75rem; padding:1rem; margin-bottom:1rem; text-align:center;">
        <p style="margin:0 0 .35rem 0; font-size:.85rem; font-weight:600;">Paso 1 de 3 · Subir comprobantes</p>
        <p style="margin:.25rem 0; font-weight:600;">Pega la imagen aquí (Ctrl+V)</p>
        <p style="margin:.25rem 0;">Copia la captura de la factura y pégala en esta página. No necesitas descargarla primero.</p>
        <x-filament::button id="pegar-imagen-btn" type="button" color="gray" icon="heroicon-o-clipboard-document">
            Pegar imagen
        </x-filament::button>
    </div>

    @if (!empty($pegados))
        <div style="display:flex; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
            @foreach ($pegados as $i => $ruta)
                <div style="text-align:center;">
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ruta) }}" alt="Comprobante pegado" style="max-width:220px; max-height:300px; border-radius:.5rem; border:1px solid rgba(128,128,128,.35);">
                    <div style="margin-top:.35rem;">
                        <x-filament::button wire:click="quitarPegado({{ $i }})" type="button" color="danger" size="xs">
                            Quitar
                        </x-filament::button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <form wire:submit.prevent="subir">
        {{ $this->form }}

        <div style="margin-top: 1rem;">
            <x-filament::button type="submit" icon="heroicon-o-sparkles">
                Guardar y leer
            </x-filament::button>
        </div>
    </form>

    <x-filament::section style="margin-top: 1.5rem;">
        <x-slot name="heading">Qué pasa después</x-slot>
        <ol style="margin:0; padding-left: 1.2rem; line-height: 1.8;">
            <li>El comprobante se guarda con su archivo original.</li>
            <li>La lectura automática intenta leer proveedor, productos, cantidades y precios.</li>
            <li>Revisas cada producto y confirmas. Nada suma stock hasta que confirmes.</li>
            <li>Si la lectura no funciona (por ejemplo, se acabó la cuota), el comprobante queda para ingresarlo a mano.</li>
        </ol>
    </x-filament::section>

    <script>
        (() => {
            if (window.__pegarComprobanteBound) return;
            window.__pegarComprobanteBound = true;

            const componente = () => {
                const raiz = document.querySelector('.fi-page[wire\\:id]');
                const id = raiz?.getAttribute('wire:id');
                return id && window.Livewire ? window.Livewire.find(id) : null;
            };

            const leerComoDataUrl = (archivo) => new Promise((resolve, reject) => {
                const lector = new FileReader();
                lector.onload = () => resolve(lector.result);
                lector.onerror = reject;
                lector.readAsDataURL(archivo);
            });

            const pegarArchivos = async (archivos) => {
                const imagenes = archivos.filter((a) => a && a.type && a.type.startsWith('image/'));
                if (!imagenes.length) return;
                const comp = componente();
                if (!comp) return;
                for (const archivo of imagenes) {
                    try {
                        await comp.call('agregarPegado', await leerComoDataUrl(archivo));
                    } catch (e) {
                        // Si Livewire aún no cargó, el usuario puede reintentar el pegado.
                    }
                }
            };

            document.addEventListener('paste', (evento) => {
                let archivos = [...(evento.clipboardData?.files || [])];
                if (!archivos.length) {
                    archivos = [...(evento.clipboardData?.items || [])]
                        .filter((i) => i.type.startsWith('image/'))
                        .map((i) => i.getAsFile())
                        .filter(Boolean);
                }
                if (archivos.some((a) => a.type.startsWith('image/'))) {
                    evento.preventDefault();
                    evento.stopPropagation();
                    pegarArchivos(archivos);
                }
            }, true);

            document.addEventListener('click', async (evento) => {
                if (!evento.target.closest('#pegar-imagen-btn')) return;
                try {
                    const items = await navigator.clipboard.read();
                    const archivos = [];
                    for (const item of items) {
                        const tipo = item.types.find((t) => t.startsWith('image/'));
                        if (tipo) archivos.push(await item.getType(tipo));
                    }
                    await pegarArchivos(archivos);
                } catch (e) {
                    // El navegador puede pedir un gesto/permiso: queda el Ctrl+V.
                }
            });
        })();
    </script>
</x-filament-panels::page>
