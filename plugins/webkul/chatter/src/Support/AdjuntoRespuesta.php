<?php

namespace Webkul\Chatter\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AdjuntoRespuesta
{
    /**
     * Tipos que el navegador puede mostrar sin riesgo. Cualquier otro se descarga:
     * un SVG o HTML servido en línea podría ejecutar scripts en el panel.
     */
    private const MOSTRAR_EN_LINEA = [
        'image/png',
        'image/jpeg',
        'image/webp',
        'image/gif',
        'application/pdf',
    ];

    public static function desdeDisco(string $ruta, string $nombre, ?string $mime): Response
    {
        $mimeSeguro = $mime ?: 'application/octet-stream';
        $disposicion = in_array($mimeSeguro, self::MOSTRAR_EN_LINEA, true) ? 'inline' : 'attachment';

        return Storage::disk('local')->response(
            $ruta,
            $nombre,
            [
                'Content-Type'           => $mimeSeguro,
                'X-Content-Type-Options' => 'nosniff',
            ],
            $disposicion,
        );
    }
}
