<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Modo de emisión SUNAT
    |--------------------------------------------------------------------------
    | 'beta'       -> ambiente de homologación (pruebas)
    | 'production' -> ambiente real (requiere certificado y OSE/PSE autorizado)
    */
    'sunat_mode' => env('PERU_SUNAT_MODE', 'beta'),

    /*
    |--------------------------------------------------------------------------
    | OSE / PSE
    |--------------------------------------------------------------------------
    */
    'ose_endpoint' => env('PERU_OSE_ENDPOINT'),

    'ose_username' => env('PERU_OSE_USERNAME'),

    'ose_password' => env('PERU_OSE_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Certificado digital (RUC del emisor)
    |--------------------------------------------------------------------------
    */
    'certificate_path' => env('PERU_CERTIFICATE_PATH'),

    'certificate_password' => env('PERU_CERTIFICATE_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Series por defecto (se pueden sobrescribir por empresa en la BD)
    |--------------------------------------------------------------------------
    */
    'default_series' => [
        'factura' => env('PERU_SERIES_FACTURA', 'F001'),
        'boleta'  => env('PERU_SERIES_BOLETA', 'B001'),
    ],

    /*
    |--------------------------------------------------------------------------
    | IGV y lectura de comprobantes
    |--------------------------------------------------------------------------
    | Tasa usada para separar el precio neto cuando la factura muestra
    | precios con IGV incluido. El lector manda el catálogo completo en una
    | llamada solo hasta este máximo de productos aprobados.
    */
    'igv_tasa' => (float) env('PERU_IGV_TASA', 0.18),

    'lector' => [
        'catalogo_completo_max' => (int) env('PERU_LECTOR_CATALOGO_COMPLETO_MAX', 100),
    ],
];
