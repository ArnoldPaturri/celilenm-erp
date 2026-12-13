<style>
    :root {
        --celilen-indigo: #4547a8;
        --celilen-celeste: #29abe2;
        --celilen-menta: #74b9a6;
        --tienda-acento: #4547a8;
        --tienda-suave: #eef0ff;
    }
    .dark {
        --tienda-acento: #7dd3fc;
        --tienda-suave: #262b4d;
    }
    .fi-simple-main, .fi-main {
        --tienda-acento: #4547a8;
        --tienda-texto: #262845;
        --tienda-secundario: #5a5e7a;
        --tienda-borde: #d8dbf2;
        --tienda-fondo: #fff;
        --tienda-suave: #eef0ff;
    }
    .dark :is(.fi-simple-main, .fi-main) {
        --tienda-acento: #7dd3fc;
        --tienda-texto: #f2f4ff;
        --tienda-secundario: #b9bedd;
        --tienda-borde: #3a4066;
        --tienda-fondo: #1b1e35;
        --tienda-suave: #262b4d;
    }
    :is(.fi-simple-main, .fi-main) :is(.fi-btn, .fi-input, .fi-select-input, .fi-fo-field-label-content) { font-size: 1.125rem; }
    :is(.fi-simple-main, .fi-main) :is(.fi-btn, .fi-input, .fi-select-input) { min-height: 3rem; }
    :is(.fi-main, .fi-simple-main) :focus-visible { outline: 3px solid var(--tienda-acento); outline-offset: 3px; }
    .tienda { display: grid; gap: 2.5rem; font-size: 1.125rem; color: var(--tienda-texto); }
    .tienda h2 { font-size: 1.25rem; font-weight: 650; margin-block-end: 1rem; }
    .tienda-operaciones, .tienda-catalogo {
        display: grid; gap: 1rem;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 15rem), 1fr));
    }
    .tienda-operacion, .tienda-enlace {
        display: grid; align-content: start; position: relative; padding: 1.25rem;
        border: 1px solid var(--tienda-borde); border-radius: .875rem; background: var(--tienda-fondo);
    }
    .tienda-operacion { gap: .5rem; border-top: 4px solid var(--tienda-acento); }
    @media (min-width: 42rem) and (max-width: 74rem) {
        .tienda-operaciones { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .tienda-icono { display: grid; place-items: center; width: 3rem; height: 3rem;
        color: var(--tienda-acento); background: var(--tienda-suave); border-radius: .75rem; }
    .tienda-icono svg { width: 1.65rem; height: 1.65rem; }
    .tienda-etiqueta { font-size: 1.35rem; font-weight: 680; margin-top: .625rem; }
    .tienda-detalle { display: block; color: var(--tienda-secundario); line-height: 1.5; }
    .tienda-flecha { color: var(--tienda-acento); }
    .tienda-flecha svg { width: 1.25rem; height: 1.25rem; }
    .tienda-operacion .tienda-flecha { position: absolute; top: 1.75rem; right: 1.25rem; }
    .tienda-catalogo { grid-template-columns: repeat(auto-fit, minmax(min(100%, 21rem), 1fr)); }
    .tienda-enlace { grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 1rem; }
    .tienda-enlace strong { font-weight: 650; }
    .tienda-enlace:hover, .tienda-operacion:hover { border-color: var(--tienda-acento); background: var(--tienda-suave); }

    /* Lectura cómoda en todo el panel: nada importante por debajo de ~16px */
    :is(.fi-main, .fi-simple-main) .fi-header-heading { line-height: 1.25; }
    :is(.fi-main, .fi-simple-main) .fi-sidebar-item-label { font-size: 1.05rem !important; line-height: 1.45; white-space: normal !important; overflow: visible !important; text-overflow: clip !important; }
    :is(.fi-main, .fi-simple-main) .fi-sidebar-item > a,
    :is(.fi-main, .fi-simple-main) .fi-sidebar-item > button { min-height: 2.75rem; }
    :is(.fi-main, .fi-simple-main) .fi-sc-text { font-size: 1rem !important; line-height: 1.6; }
    :is(.fi-main, .fi-simple-main) .fi-fo-field-wrp-helper-text { font-size: 1rem !important; line-height: 1.6; }
    :is(.fi-main, .fi-simple-main) .fi-section-header-heading { font-size: 1.15rem; line-height: 1.4; }
    :is(.fi-main, .fi-simple-main) .fi-section-header-description { font-size: 1rem; line-height: 1.6; }
    :is(.fi-main, .fi-simple-main) .fi-ta-header-cell,
    :is(.fi-main, .fi-simple-main) .fi-ta-cell { font-size: 1rem !important; line-height: 1.55; }
    :is(.fi-main, .fi-simple-main) .fi-ta-text { font-size: 1rem !important; line-height: 1.55; }
    :is(.fi-main, .fi-simple-main) .fi-pagination { font-size: 1rem; }
    :is(.fi-main, .fi-simple-main) .text-sm { font-size: 1rem !important; line-height: 1.6 !important; }
    :is(.fi-main, .fi-simple-main) .text-xs { font-size: .9rem !important; line-height: 1.55 !important; }
    .tienda { font-size: 1.2rem; }
    .tienda h2 { font-size: 1.4rem; }
    :is(.fi-main, .fi-simple-main) :is(.fi-input, textarea.fi-input, .fi-select-input) { min-width: 0; }
    :is(.fi-main, .fi-simple-main) .fi-sc-text { overflow-wrap: anywhere; }
    /* CELILEN'M Comercial: geometria triangular de la marca en todo el panel */
    .fi-sidebar-header { border-bottom: 3px solid transparent; border-image: linear-gradient(90deg, var(--celilen-indigo), var(--celilen-celeste), var(--celilen-menta)) 1; }
    .fi-sidebar-item-active > :is(a, button), .fi-sidebar-item.fi-active > :is(a, button) { background: var(--tienda-suave); color: var(--tienda-acento); font-weight: 700; }
    .fi-simple-main { background-image: linear-gradient(160deg, rgb(69 71 168 / .10), rgb(41 171 226 / .06) 55%, rgb(116 185 166 / .10)); }
    .tienda h2::before { content: ""; display: inline-block; width: .85em; height: .85em; margin-right: .5rem; vertical-align: -.08em; clip-path: polygon(0 100%, 50% 0, 100% 100%); background: linear-gradient(135deg, var(--celilen-indigo) 0 50%, var(--celilen-celeste) 50% 75%, var(--celilen-menta) 75% 100%); }
    .tienda-etiqueta { font-size: 1.45rem; }
    .tienda-detalle { font-size: 1.05rem; }

    /* Frontend diario: modales legibles, busqueda comoda y tablas claras */
    .fi-modal-content { max-height: 88vh; overflow-y: auto; }
    .fi-topbar .fi-input { min-height: 2.75rem; }
    .fi-sidebar-item-active > :is(a, button) { box-shadow: inset 4px 0 0 var(--celilen-celeste); }
    .fi-ta-row:hover { background: var(--tienda-suave); }
    .fi-ta-row:hover .fi-ta-text { color: inherit; }
</style>
