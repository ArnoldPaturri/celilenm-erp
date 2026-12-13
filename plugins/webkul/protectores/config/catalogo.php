<?php

// Catálogo de la tienda. Para agregar una categoría o un campo, se edita este archivo.
//
// Estructura (práctica estándar de retail):
//   Categoria (grupo) -> Producto (tipo, lista controlada) -> Marca + Modelo/Código + atributos -> SKU interno
//
// Tipos de campo:
//   relacion  -> usa las tablas de equipos, materiales o adicionales (ModeloEquipo, Material, Adicional)
//   lista     -> valores fijos en "opciones"
//   texto     -> texto libre
//
// Campos fijos para todos los productos (marca, producto, precios) se validan en FichaService.

return [
    'categorias' => [
        'protector_pantalla' => [
            'nombre'    => 'Protector de pantalla',
            'productos' => ['Protector de pantalla'],
            'campos'    => [
                'equipos'     => ['nombre' => 'Equipo compatible', 'tipo' => 'relacion', 'requerido' => true],
                'material'    => ['nombre' => 'Material', 'tipo' => 'relacion', 'requerido' => true],
                'cobertura'   => ['nombre' => 'Tipo de cobertura', 'tipo' => 'lista', 'requerido' => true, 'opciones' => ['Completa', 'Normal', 'Privacidad', 'Mate']],
                'adicionales' => ['nombre' => 'Adicional', 'tipo' => 'relacion', 'requerido' => false],
            ],
        ],
        'protector_laptop' => [
            'nombre'    => 'Protector para laptop',
            'productos' => ['Protector de pantalla para laptop', 'Protector de teclado para laptop'],
            'campos'    => [
                'tamano_pantalla' => ['nombre' => 'Tamaño de pantalla', 'tipo' => 'texto', 'requerido' => true],
                'material'        => ['nombre' => 'Material', 'tipo' => 'relacion', 'requerido' => true],
                'cobertura'       => ['nombre' => 'Tipo de cobertura', 'tipo' => 'lista', 'requerido' => true, 'opciones' => ['Completa', 'Normal', 'Privacidad', 'Mate']],
                'adicionales'     => ['nombre' => 'Adicional', 'tipo' => 'relacion', 'requerido' => false],
            ],
        ],
        'funda' => [
            'nombre'    => 'Funda / case',
            'productos' => ['Funda', 'Case para disco duro'],
            'campos'    => [
                'equipos'  => ['nombre' => 'Equipo compatible', 'tipo' => 'relacion', 'requerido' => true],
                'material' => ['nombre' => 'Material', 'tipo' => 'relacion', 'requerido' => true],
                'color'    => ['nombre' => 'Color', 'tipo' => 'texto', 'requerido' => false],
            ],
        ],
        'tinta_impresion' => [
            'nombre'    => 'Tinta / recarga de impresora',
            'productos' => ['Tinta para impresora', 'Pack de tinta'],
            'campos'    => [
                'codigo_modelo'  => ['nombre' => 'Código / modelo', 'tipo' => 'texto', 'requerido' => true],
                'color_tinta'    => ['nombre' => 'Color de tinta', 'tipo' => 'lista', 'requerido' => true, 'opciones' => ['Negro', 'Cian', 'Magenta', 'Amarillo', 'Tricolor', 'Otro']],
                'compatibilidad' => ['nombre' => 'Compatibilidad (impresora)', 'tipo' => 'texto', 'requerido' => false],
            ],
        ],
        'cargador' => [
            'nombre'    => 'Cargador',
            'productos' => ['Cargador', 'Cargador con cable'],
            'campos'    => [
                'conector' => ['nombre' => 'Tipo de conector', 'tipo' => 'lista', 'requerido' => true, 'opciones' => ['USB-C', 'Lightning', 'Micro USB', 'Otro']],
                'potencia' => ['nombre' => 'Potencia (W)', 'tipo' => 'texto', 'requerido' => false],
                'color'    => ['nombre' => 'Color', 'tipo' => 'texto', 'requerido' => false],
            ],
        ],
        'cable' => [
            'nombre'    => 'Cable',
            'productos' => ['Cable USB', 'Cable HDMI', 'Cable de poder'],
            'campos'    => [
                'conector_a' => ['nombre' => 'Conector A', 'tipo' => 'lista', 'requerido' => true, 'opciones' => ['USB-A', 'USB-B', 'USB-C', 'HDMI', 'Lightning', 'Micro USB', 'Otro']],
                'conector_b' => ['nombre' => 'Conector B', 'tipo' => 'lista', 'requerido' => true, 'opciones' => ['USB-A', 'USB-B', 'USB-C', 'HDMI', 'Lightning', 'Micro USB', 'Otro']],
                'longitud'   => ['nombre' => 'Longitud', 'tipo' => 'texto', 'requerido' => false],
            ],
        ],
        'memoria_usb' => [
            'nombre'    => 'Memoria USB',
            'productos' => ['Memoria USB'],
            'campos'    => [
                'capacidad' => ['nombre' => 'Capacidad', 'tipo' => 'texto', 'requerido' => true],
                'interfaz'  => ['nombre' => 'Interfaz', 'tipo' => 'lista', 'requerido' => false, 'opciones' => ['USB 2.0', 'USB 3.0', 'USB 3.1', 'USB 3.2', 'USB-C', 'Otro']],
                'color'     => ['nombre' => 'Color', 'tipo' => 'texto', 'requerido' => false],
            ],
        ],
        'hub_adaptador' => [
            'nombre'    => 'Hub / adaptador',
            'productos' => ['Hub USB', 'Adaptador', 'Adaptador OTG'],
            'campos'    => [
                'conector' => ['nombre' => 'Conector principal', 'tipo' => 'lista', 'requerido' => true, 'opciones' => ['USB-C', 'USB-A', 'HDMI', 'Ethernet', 'Otro']],
                'puertos'  => ['nombre' => 'Puertos incluidos', 'tipo' => 'texto', 'requerido' => false],
            ],
        ],
        'power_bank' => [
            'nombre'    => 'Batería externa (power bank)',
            'productos' => ['Power bank'],
            'campos'    => [
                'capacidad' => ['nombre' => 'Capacidad', 'tipo' => 'texto', 'requerido' => true],
                'potencia'  => ['nombre' => 'Potencia (W)', 'tipo' => 'texto', 'requerido' => false],
                'color'     => ['nombre' => 'Color', 'tipo' => 'texto', 'requerido' => false],
            ],
        ],
        'audio' => [
            'nombre'    => 'Audífonos / parlantes',
            'productos' => ['Audífonos', 'Parlante'],
            'campos'    => [
                'modelo'   => ['nombre' => 'Modelo', 'tipo' => 'texto', 'requerido' => false],
                'conexion' => ['nombre' => 'Conexión', 'tipo' => 'lista', 'requerido' => true, 'opciones' => ['Bluetooth', 'Cable', 'USB']],
                'color'    => ['nombre' => 'Color', 'tipo' => 'texto', 'requerido' => false],
            ],
        ],
        'periferico' => [
            'nombre'    => 'Periférico (mouse, teclado, etc.)',
            'productos' => ['Mouse', 'Teclado', 'Kit teclado y mouse', 'Presentador láser', 'Pad mouse'],
            'campos'    => [
                'modelo'   => ['nombre' => 'Modelo', 'tipo' => 'texto', 'requerido' => false],
                'conexion' => ['nombre' => 'Conexión', 'tipo' => 'lista', 'requerido' => true, 'opciones' => ['USB', 'Inalámbrico', 'Bluetooth']],
                'color'    => ['nombre' => 'Color', 'tipo' => 'texto', 'requerido' => false],
            ],
        ],
        'insumo' => [
            'nombre'    => 'Insumo / mantenimiento',
            'productos' => ['Pasta térmica', 'Kit de limpieza'],
            'campos'    => [
                'codigo_modelo' => ['nombre' => 'Código / modelo', 'tipo' => 'texto', 'requerido' => true],
                'presentacion'  => ['nombre' => 'Presentación', 'tipo' => 'texto', 'requerido' => false],
            ],
        ],
        'otro' => [
            'nombre'    => 'Otro',
            'productos' => [],
            'campos'    => [],
        ],
    ],

    // Palabras que significan lo mismo en el nombre de un producto (se usan para detectar duplicados).
    'sinonimos' => [
        'mica'      => 'protector',
        'vidrio'    => 'protector',
        'templado'  => 'protector',
        'tg'        => 'protector',
        'film'      => 'protector',
        'estuche'   => 'funda',
        'case'      => 'funda',
        'carcasa'   => 'funda',
        'audifonos' => 'audio',
        'audífonos' => 'audio',
        'parlante'  => 'audio',
        'parlantes' => 'audio',
        'bocina'    => 'audio',
        'mouse'     => 'periferico',
        'teclado'   => 'periferico',
        'cargador'  => 'cargador',
        'cable'     => 'cable',
        'hdmi'      => 'cable',
        'tinta'     => 'tinta',
        'botella'   => 'tinta',
        'ecotank'   => 'tinta',
        'memoria'   => 'memoria',
        'hub'       => 'hub',
        'adaptador' => 'hub',
        'otg'       => 'hub',
        'sam'       => 'samsung',
    ],

    // Palabras que no aportan para comparar nombres.
    'ignorar' => ['de', 'del', 'la', 'el', 'para', 'con', 'y', 'pulgadas', 'pulg', 'pulgada', 'x', 'nuevo', 'original'],
];
