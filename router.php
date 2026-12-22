<?php

// Router para el servidor interno de PHP (`php -S`), usado por iniciar_app.bat.
// Igual que el server.php de Laravel, pero con caché larga para los assets
// compilados por Vite: sus nombres llevan hash del contenido, así que nunca
// quedan obsoletos y el navegador no los vuelve a pedir en cada visita.

$publicPath = getcwd();

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''
);

if ($uri !== '/' && file_exists($publicPath.$uri)) {
    if (str_starts_with($uri, '/build/')) {
        // Se sirve aqui mismo: con `return false` el servidor interno
        // descarta las cabeceras definidas por el router. La ruta real
        // debe quedar dentro de public/build (bloquea `..` y enlaces).
        $carpetaBuild = realpath($publicPath.'/build');
        $archivoReal = realpath($publicPath.$uri);

        if ($carpetaBuild === false || $archivoReal === false
            || ! str_starts_with($archivoReal, $carpetaBuild.DIRECTORY_SEPARATOR)
            || ! is_file($archivoReal)) {
            http_response_code(404);

            return true;
        }

        header('Cache-Control: public, max-age=31536000, immutable');

        $tipos = [
            'js'    => 'text/javascript; charset=utf-8',
            'css'   => 'text/css; charset=utf-8',
            'json'  => 'application/json; charset=utf-8',
            'map'   => 'application/json; charset=utf-8',
            'svg'   => 'image/svg+xml',
            'png'   => 'image/png',
            'jpg'   => 'image/jpeg',
            'woff2' => 'font/woff2',
            'woff'  => 'font/woff',
        ];
        $extension = strtolower(pathinfo($uri, PATHINFO_EXTENSION));
        header('Content-Type: '.($tipos[$extension] ?? (mime_content_type($publicPath.$uri) ?: 'application/octet-stream')));
        header('Content-Length: '.filesize($archivoReal));
        readfile($archivoReal);

        return true;
    }

    return false;
}

$formattedDateTime = date('D M j H:i:s Y');

$requestMethod = $_SERVER['REQUEST_METHOD'];
$remoteAddress = $_SERVER['REMOTE_ADDR'].':'.$_SERVER['REMOTE_PORT'];

file_put_contents('php://stdout', "[$formattedDateTime] $remoteAddress [$requestMethod] URI: $uri\n");

require_once $publicPath.'/index.php';
