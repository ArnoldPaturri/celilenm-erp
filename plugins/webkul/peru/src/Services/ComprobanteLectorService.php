<?php

namespace Webkul\Peru\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Webkul\Account\Models\Partner;
use Webkul\Peru\Models\CompanyProfile;
use Webkul\Peru\Models\ComprobanteCompra;
use Webkul\Protectores\Models\Ficha;
use Webkul\Protectores\Services\AliasService;
use Webkul\Protectores\Services\DuplicadosService;

class ComprobanteLectorService
{
    private const MODELO = 'gemini-3.1-flash-lite';

    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    private const CANDIDATOS_POR_LINEA = 15;

    private const CONTEXTO = <<<'TXT'
Eres el asistente de compras de una tienda peruana (RUC de régimen RER) que vende accesorios para celulares,
tablets, computadoras y periféricos: protectores de pantalla (mica, vidrio templado, TG, film), fundas/cases,
cargadores, cables USB/HDMI, audífonos y parlantes (audio), mouse y teclados (periféricos), tintas de impresora
(Epson 664/T504/T544, HP GT52/GT53, Brother BT5000/BTD60), memorias USB, hubs/adaptadores USB-C, power banks
y accesorios de cómputo.
En los comprobantes, las abreviaturas comunes son: TG o TEMP = templado, SAM = Samsung, MAG = MagSafe,
CARG = cargador, PAR = parlante, PULG = pulgadas, AL = botella de tinta, KNT = código del proveedor.
El proveedor puede llamar al mismo producto de forma distinta a la nuestra. No confundas Epson 664 con T544120-AL ni T504420-AL.
Ojo: el proveedor es el EMISOR (encabezado). El CLIENTE de la tienda aparece como cliente con su propio RUC: NUNCA uses el RUC del cliente como proveedor_ruc. Si el RUC del emisor no se ve, déjalo vacío.
Las descripciones pueden venir partidas en varias líneas; únelas. Ignora textos como "UNI X 1" y los números de serie (S/N: ...), que no son el producto.
TXT;

    private const FORMATO_EXTRACCION = <<<'TXT'
Responde SOLO con JSON válido con esta forma:
{"proveedor_ruc":"","proveedor_nombre":"","tipo_comprobante":"01|03|otro","serie_numero":"","fecha":"AAAA-MM-DD","moneda":"PEN|USD|otra","subtotal":0,"igv":0,"total":0,"lineas":[{"codigo_proveedor":"","descripcion":"","cantidad":0,"precio_unitario":0,"importe":0,"producto_id":null,"confianza":"baja"}]}
Reglas: no inventes datos. Si un campo no se ve, déjalo vacío o en 0. Montos con punto decimal. La serie se copia EXACTAMENTE como aparece (F008) y solo se quitan los ceros a la izquierda del número después del guion: F008-5526 (no F008-00005526, no F8-5526). precio_unitario e importe son los valores mostrados en la factura (normalmente con IGV incluido); subtotal e igv son los totales impresos al pie. proveedor_ruc es solo el RUC del emisor; si no aparece, déjalo vacío (no uses el RUC del cliente).
TXT;

    private const FORMATO_ELECCION = <<<'TXT'
Te doy las líneas de una factura y, para cada una, una lista de productos candidatos de nuestro catálogo.
Responde SOLO con JSON válido: {"lineas":[{"indice":0,"producto_id":null,"confianza":"alta|media|baja"}]}
Reglas: elige producto_id SOLO de los candidatos de esa línea, o null si ninguno es el mismo producto.
Confianza alta solo si producto y modelo coinciden claramente. Nunca elijas un producto de otra categoría.
TXT;

    public function leer(ComprobanteCompra $comprobante, ?CompanyProfile $profile): ComprobanteCompra
    {
        $clave = $profile?->gemini_api_key;

        if (blank($clave)) {
            return $this->marcarManual($comprobante, 'No hay clave de Gemini configurada. Ingresa los datos manualmente.');
        }

        try {
            $catalogo = $this->catalogoAprobado();
            $maximo = (int) config('peru.lector.catalogo_completo_max', 100);

            if ($catalogo->count() <= $maximo) {
                $datos = $this->llamar($clave, $this->promptCompleto($catalogo), $this->partesArchivo($comprobante));
            } else {
                $datos = $this->llamar($clave, self::CONTEXTO."\n\n".self::FORMATO_EXTRACCION, $this->partesArchivo($comprobante));
                $datos = $this->elegirPorCandidatos($clave, $datos);
            }

            $datos['serie_numero'] = $this->normalizarReferencia($datos['serie_numero'] ?? null);
            $datos = $this->aplicarMemoria($datos);

            $comprobante->update([
                'status'   => ComprobanteCompra::LEIDO,
                'extraido' => $datos,
                'error'    => null,
            ]);
        } catch (CuotaAgotada $e) {
            return $this->marcarManual($comprobante, 'Se acabó la cuota gratuita de lectura por ahora. Archivo guardado; ingresa los datos manualmente o intenta más tarde.');
        } catch (\Throwable $e) {
            return $this->marcarManual($comprobante, 'No se pudo leer el archivo ('.$e->getMessage().'). Archivo guardado; ingresa los datos manualmente.');
        }

        return $comprobante;
    }

    /**
     * Segunda llamada: para cada línea, la IA solo elige entre sus candidatos.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function elegirPorCandidatos(string $clave, array $datos): array
    {
        $lineas = $datos['lineas'] ?? [];
        if (! $lineas) {
            return $datos;
        }

        $duplicados = app(DuplicadosService::class);
        $bloques = [];
        foreach ($lineas as $i => $linea) {
            $candidatos = $duplicados->candidatosPorTexto(
                trim(($linea['codigo_proveedor'] ?? '').' '.($linea['descripcion'] ?? '')),
                self::CANDIDATOS_POR_LINEA,
            );
            $bloques[] = ['indice' => $i, 'linea' => $linea['descripcion'] ?? '', 'candidatos' => $candidatos];
        }

        $eleccion = $this->llamar(
            $clave,
            self::CONTEXTO."\n\n".self::FORMATO_ELECCION."\n\nlineas: ".json_encode($bloques, JSON_UNESCAPED_UNICODE),
            [],
        );

        foreach ($eleccion['lineas'] ?? [] as $propuesta) {
            $i = $propuesta['indice'] ?? null;
            if ($i === null || ! isset($lineas[$i])) {
                continue;
            }

            $permitidos = collect($bloques[$i]['candidatos'])->pluck('product_id')->all();
            $elegido = $propuesta['producto_id'] ?? null;

            $datos['lineas'][$i]['producto_id'] = in_array($elegido, $permitidos, true) ? $elegido : null;
            $datos['lineas'][$i]['confianza'] = $propuesta['confianza'] ?? 'baja';
        }

        return $datos;
    }

    /**
     * @return array<string, mixed>
     */
    private function llamar(string $clave, string $instruccion, array $partes): array
    {
        $respuesta = Http::withHeaders(['x-goog-api-key' => $clave])
            ->timeout(90)
            ->post(sprintf(self::URL, self::MODELO), [
                'contents'         => [['parts' => array_merge([['text' => $instruccion]], $partes)]],
                'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0],
            ]);

        if ($respuesta->status() === 429) {
            throw new CuotaAgotada;
        }

        if (! $respuesta->successful()) {
            throw new RuntimeException('HTTP '.$respuesta->status());
        }

        $datos = json_decode((string) $respuesta->json('candidates.0.content.parts.0.text'), true);

        if (! is_array($datos)) {
            throw new RuntimeException('respuesta no válida');
        }

        return $datos;
    }

    private function promptCompleto(Collection $catalogo): string
    {
        return self::CONTEXTO."\n\n".self::FORMATO_EXTRACCION
            ."\n\nAdemás, elige producto_id de esta lista \"catalogo\" solo si estás seguro: "
            .json_encode($catalogo->all(), JSON_UNESCAPED_UNICODE)
            .' Si no es el mismo producto, pon null. Nunca propongas un producto de otra categoría.';
    }

    private function catalogoAprobado(): Collection
    {
        return Ficha::query()
            ->with('producto')
            ->where('estado', Ficha::APROBADO)
            ->get()
            ->map(fn (Ficha $f): array => ['id' => $f->product_id, 'nombre' => $f->producto->name, 'categoria' => $f->categoria]);
    }

    private function buscarProveedorPorNombre(string $nombre): ?Partner
    {
        $texto = $this->normalizarTexto($nombre);
        if ($texto === '') {
            return null;
        }

        $tokens = collect(explode(' ', $texto))
            ->filter(fn (string $t): bool => mb_strlen($t) >= 4)
            ->values();

        if ($tokens->isEmpty()) {
            return null;
        }

        return Partner::query()
            ->get(['id', 'name'])
            ->map(fn (Partner $p): array => [
                'partner' => $p,
                'score'   => $tokens->filter(fn (string $t): bool => str_contains($this->normalizarTexto($p->name), $t))->count(),
            ])
            ->sortByDesc('score')
            ->first(fn (array $r): bool => $r['score'] > 0)['partner'] ?? null;
    }

    private function normalizarTexto(?string $texto): string
    {
        $texto = mb_strtolower((string) $texto, 'UTF-8');
        $texto = strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u']);
        $texto = preg_replace('/[^a-z0-9]+/', ' ', $texto) ?? '';

        return trim(preg_replace('/\s+/', ' ', $texto) ?? '');
    }

    private function normalizarReferencia(mixed $valor): ?string
    {
        $texto = strtoupper(trim((string) ($valor ?? '')));
        if ($texto === '') {
            return null;
        }

        if (preg_match('/^([A-Z]+)(\d+)-0*(\d+)$/', $texto, $m)) {
            $serie = $m[1].str_pad($m[2], max(0, 4 - strlen($m[1])), '0', STR_PAD_LEFT);

            return $serie.'-'.(int) $m[3];
        }

        if (preg_match('/^([A-Z0-9]+)-0*(\d+)$/', $texto, $m)) {
            return $m[1].'-'.(int) $m[2];
        }

        return $texto;
    }

    /**
     * La memoria por proveedor (alias confirmados antes) tiene prioridad sobre la sugerencia de la IA.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function aplicarMemoria(array $datos): array
    {
        $partner = filled($datos['proveedor_ruc'] ?? null)
            ? Partner::query()->where('tax_id', $datos['proveedor_ruc'])->first()
            : null;

        // En muchas fotos no se ve el RUC del emisor: se busca al proveedor por nombre.
        $partner ??= $this->buscarProveedorPorNombre((string) ($datos['proveedor_nombre'] ?? ''));

        $alias = app(AliasService::class);

        foreach ($datos['lineas'] ?? [] as $i => $linea) {
            $producto = $alias->buscar($partner?->id, $linea['codigo_proveedor'] ?? null, $linea['descripcion'] ?? null);

            if ($producto) {
                $datos['lineas'][$i]['producto_id'] = $producto->id;
                $datos['lineas'][$i]['confianza'] = 'alta';
                $datos['lineas'][$i]['fuente'] = 'memoria';
            } else {
                $datos['lineas'][$i]['fuente'] = ($linea['producto_id'] ?? null) ? 'ia' : 'sin_coincidencia';
            }
        }

        return $datos;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function partesArchivo(ComprobanteCompra $comprobante): array
    {
        $contenido = Storage::disk('public')->get($comprobante->file_path);
        $mime = $comprobante->mime_type ?: 'application/octet-stream';

        if (str_contains($mime, 'xml') || str_ends_with(strtolower($comprobante->file_path), '.xml')) {
            return [['text' => "XML del comprobante:\n".$contenido]];
        }

        // Comprimir fotos/capturas antes de enviar: lee igual y gasta menos cuota/red.
        if (str_starts_with($mime, 'image/')) {
            $comprimido = $this->comprimirImagen($contenido);
            if ($comprimido !== null) {
                return [['inline_data' => ['mime_type' => 'image/jpeg', 'data' => base64_encode($comprimido)]]];
            }
        }

        return [['inline_data' => ['mime_type' => $mime, 'data' => base64_encode($contenido)]]];
    }

    private function comprimirImagen(string $contenido): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $imagen = @imagecreatefromstring($contenido);
        if ($imagen === false) {
            return null;
        }

        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $maximo = 1600;
        $escala = max($ancho, $alto) > $maximo ? $maximo / max($ancho, $alto) : 1.0;
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        $blanco = imagecolorallocate($lienzo, 255, 255, 255);
        imagefill($lienzo, 0, 0, $blanco);
        imagecopyresampled($lienzo, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        ob_start();
        $ok = imagejpeg($lienzo, null, 82);
        $salida = ob_get_clean();

        imagedestroy($imagen);
        imagedestroy($lienzo);

        return $ok && $salida ? $salida : null;
    }

    private function marcarManual(ComprobanteCompra $comprobante, string $motivo): ComprobanteCompra
    {
        $comprobante->update([
            'status' => ComprobanteCompra::MANUAL,
            'error'  => $motivo,
        ]);

        return $comprobante;
    }
}
