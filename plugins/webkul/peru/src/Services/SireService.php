<?php

namespace Webkul\Peru\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Webkul\Account\Models\Move;
use Webkul\Peru\Models\CompanyProfile;

class SireService
{
    public function testConnection(CompanyProfile $profile): array
    {
        $token = $this->getAccessToken($profile);

        return [
            'ok'         => true,
            'message'    => 'Conexión correcta. SUNAT devolvió un token de acceso.',
            'expires_in' => $token['expires_in'] ?? null,
        ];
    }

    /**
     * @return array{access_token:string,expires_in:mixed,token_type:mixed}
     */
    public function getAccessToken(CompanyProfile $profile): array
    {
        $this->ensureCredentials($profile);

        $response = Http::asForm()
            ->acceptJson()
            ->timeout(20)
            ->post($this->tokenUrl($profile), [
                'grant_type'    => 'password',
                'scope'         => 'https://api-sire.sunat.gob.pe',
                'client_id'     => $profile->sire_client_id,
                'client_secret' => $profile->sire_client_secret,
                'username'      => $profile->ruc.$profile->sol_user,
                'password'      => $profile->sol_password,
            ]);

        if ($response->successful() && $response->json('access_token')) {
            return [
                'access_token' => (string) $response->json('access_token'),
                'expires_in'   => $response->json('expires_in'),
                'token_type'   => $response->json('token_type'),
            ];
        }

        throw new RuntimeException($this->errorMessage($response, 'SUNAT rechazó la solicitud de token.'));
    }

    public function consultarPeriodosRvie(CompanyProfile $profile): array
    {
        $token = $this->getAccessToken($profile);

        $response = $this->sireRequest($token['access_token'])
            ->get('https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvierce/padron/web/omisos/140000/periodos');

        $json = $response->json();
        $path = $this->storeFile($profile, now()->format('Ym'), 'rvie-periodos', 'json', json_encode([
            'status' => $response->status(),
            'json'   => $json,
            'body'   => $response->successful() ? null : $response->body(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return [
            'ok'      => $response->successful(),
            'message' => $response->successful()
                ? 'Periodos RVIE consultados correctamente.'
                : $this->errorMessage($response, 'No se pudieron consultar los periodos RVIE.'),
            'path'     => $path,
            'status'   => $response->status(),
            'response' => $json,
        ];
    }

    public function exportRvieProposal(CompanyProfile $profile, string $period, string $fileType = '0'): array
    {
        $this->ensurePeriod($period);
        $token = $this->getAccessToken($profile);

        $url = 'https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvie/propuesta/web/propuesta/'
            .$period.'/exportapropuesta';

        $response = $this->sireRequest($token['access_token'])
            ->get($url, [
                'codTipoArchivo' => $fileType,
            ]);

        $result = $this->handleExportResponse($profile, $period, 'rvie-propuesta', $response);

        return $this->resolveTicketIfNeeded($profile, $period, $result, $token['access_token'], 'rvie');
    }

    public function exportRviePeriod(CompanyProfile $profile, string $period, string $fileType = '0'): array
    {
        $this->ensurePeriod($period);
        $token = $this->getAccessToken($profile);

        $url = 'https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvierce/gestionlibro/web/registroslibros/descarga';

        $response = $this->sireRequest($token['access_token'])
            ->get($url, [
                'perTributario'  => $period,
                'codOrigenEnvio' => '2',
                'codTipoArchivo' => $fileType,
                'codProceso'     => '3',
                'codLibro'       => '140000',
            ]);

        $result = $this->handleExportResponse($profile, $period, 'rvie-periodo', $response);

        return $this->resolveTicketIfNeeded($profile, $period, $result, $token['access_token'], 'rvie');
    }

    private function resolveTicketIfNeeded(CompanyProfile $profile, string $period, array $result, string $accessToken, string $kind = 'rvie'): array
    {
        if (empty($result['ticket']) || ! $result['ok']) {
            return $result;
        }

        $ticket = (string) $result['ticket'];
        $lastStatus = null;

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            sleep(2);
            $status = $this->consultarEstadoTicket($profile, $period, $ticket, $accessToken);
            $lastStatus = $status;
            $this->storeFile($profile, $period, $kind.'-ticket-estado-'.$attempt, 'json', json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $state = $this->extractTicketState($status);
            if ($state['code'] === '06') {
                $download = $this->descargarArchivoTicket($profile, $period, $ticket, $status, $accessToken, $kind);
                $download['ticket'] = $ticket;
                $download['ticket_status'] = $state;

                return $download;
            }

            if (in_array($state['code'], ['03', '04', '99'], true)) {
                return [
                    'ok'            => false,
                    'message'       => 'SUNAT terminó el ticket con error: '.($state['description'] ?? $state['code']),
                    'ticket'        => $ticket,
                    'ticket_status' => $state,
                    'path'          => $result['path'] ?? null,
                    'status'        => $status['status'] ?? null,
                ];
            }
        }

        return [
            'ok'            => false,
            'message'       => 'El ticket fue creado, pero SUNAT aún no lo terminó. Vuelve a intentar en unos segundos.',
            'ticket'        => $ticket,
            'ticket_status' => $lastStatus ? $this->extractTicketState($lastStatus) : null,
            'path'          => $result['path'] ?? null,
            'status'        => $lastStatus['status'] ?? null,
        ];
    }

    private function consultarEstadoTicket(CompanyProfile $profile, string $period, string $ticket, string $accessToken): array
    {
        $response = $this->sireRequest($accessToken)
            ->get('https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvierce/gestionprocesosmasivos/web/masivo/consultaestadotickets', [
                'perIni'    => $period,
                'perFin'    => $period,
                'page'      => 1,
                'perPage'   => 20,
                'numTicket' => $ticket,
            ]);

        return [
            'ok'     => $response->successful(),
            'status' => $response->status(),
            'json'   => $response->json(),
            'body'   => $response->successful() ? null : $response->body(),
        ];
    }

    private function descargarArchivoTicket(CompanyProfile $profile, string $period, string $ticket, array $statusResult, string $accessToken, string $kind = 'rvie'): array
    {
        $json = $statusResult['json'] ?? [];
        $registro = data_get($json, 'registros.0', []);
        $archivo = data_get($registro, 'detalleTicket.archivoReporte.0', []);
        $nombre = $archivo['nomArchivoReporte'] ?? data_get($registro, 'archivoReporte.0.nomArchivoReporte');
        $codTipoArchivoReporte = $archivo['codTipoArchivoReporte'] ?? data_get($registro, 'archivoReporte.0.codTipoArchivoReporte');
        $codProceso = $registro['codProceso'] ?? data_get($registro, 'detalleTicket.codProceso') ?? '3';

        if (! is_string($nombre) || $nombre === '') {
            return [
                'ok'      => false,
                'message' => 'El ticket terminó, pero SUNAT no devolvió el nombre del archivo para descargar.',
                'status'  => $statusResult['status'] ?? null,
            ];
        }

        $params = [
            'nomArchivoReporte'     => $nombre,
            'codTipoArchivoReporte' => $codTipoArchivoReporte,
            'codLibro'              => $kind === 'rce' ? '080000' : '140000',
            'perTributario'         => $period,
            'codProceso'            => $codProceso,
            'numTicket'             => $ticket,
        ];

        $response = $this->sireRequest($accessToken)
            ->get('https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvierce/gestionprocesosmasivos/web/masivo/archivoreporte', $params);

        $contentType = strtolower((string) $response->header('Content-Type'));
        $body = $response->body();

        if ($response->successful() && $body !== '' && ! str_contains($contentType, 'application/json')) {
            $extension = pathinfo($nombre, PATHINFO_EXTENSION) ?: $this->extensionFromContentType($contentType);
            $path = $this->storeFile($profile, $period, $kind.'-archivo', $extension, $body);

            return [
                'ok'      => true,
                'message' => 'Archivo '.strtoupper($kind).' descargado y guardado.',
                'path'    => $path,
                'status'  => $response->status(),
            ];
        }

        $path = $this->storeFile($profile, $period, $kind.'-archivo-error', 'json', json_encode([
            'status'       => $response->status(),
            'content_type' => $contentType,
            'json'         => $response->json(),
            'body'         => $response->json() ? null : $body,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return [
            'ok'      => false,
            'message' => $this->errorMessage($response, 'No se pudo descargar el archivo del ticket.'),
            'path'    => $path,
            'status'  => $response->status(),
        ];
    }

    private function extractTicketState(array $statusResult): array
    {
        $registro = data_get($statusResult, 'json.registros.0', []);
        $code = data_get($registro, 'codEstadoProceso')
            ?? data_get($registro, 'detalleTicket.codEstadoProceso')
            ?? data_get($registro, 'codEstado')
            ?? null;
        $description = data_get($registro, 'desEstadoProceso')
            ?? data_get($registro, 'detalleTicket.desEstadoProceso')
            ?? data_get($registro, 'desEstado')
            ?? null;

        return [
            'code'        => is_scalar($code) ? (string) $code : null,
            'description' => is_scalar($description) ? (string) $description : null,
        ];
    }

    private function sireRequest(string $accessToken): PendingRequest
    {
        return Http::acceptJson()
            ->withToken($accessToken)
            ->timeout(60);
    }

    private function handleExportResponse(CompanyProfile $profile, string $period, string $kind, Response $response): array
    {
        $contentType = strtolower((string) $response->header('Content-Type'));
        $body = $response->body();

        if ($response->successful() && $body !== '' && ! str_contains($contentType, 'application/json')) {
            $extension = $this->extensionFromContentType($contentType);
            $path = $this->storeFile($profile, $period, $kind, $extension, $body);

            return [
                'ok'           => true,
                'message'      => 'Archivo descargado y guardado.',
                'path'         => $path,
                'content_type' => $contentType,
                'status'       => $response->status(),
            ];
        }

        $json = $response->json();
        $path = $this->storeFile($profile, $period, $kind, 'json', json_encode([
            'status'       => $response->status(),
            'content_type' => $contentType,
            'json'         => $json,
            'body'         => is_array($json) ? null : $body,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $ticket = is_array($json) ? ($json['numTicket'] ?? $json['ticket'] ?? data_get($json, 'data.numTicket')) : null;
        $message = is_array($json)
            ? ($json['mensaje'] ?? $json['msg'] ?? $json['message'] ?? null)
            : null;

        return [
            'ok'      => $response->successful(),
            'message' => is_string($message) && $message !== ''
                ? $message
                : ($response->successful() ? 'Respuesta guardada para revisión.' : $this->errorMessage($response, 'SUNAT devolvió un error.')),
            'ticket'   => is_string($ticket) ? $ticket : null,
            'path'     => $path,
            'status'   => $response->status(),
            'response' => $json,
        ];
    }

    private function storeFile(CompanyProfile $profile, string $period, string $kind, string $extension, string $contents): string
    {
        $name = sprintf(
            'peru/sire/%s/%s-%s-%s.%s',
            $profile->ruc ?? 'sin-ruc',
            now()->format('Ymd_His'),
            $period,
            $kind,
            $extension
        );

        Storage::disk('local')->put($name, $contents);

        return $name;
    }

    private function extensionFromContentType(string $contentType): string
    {
        return match (true) {
            str_contains($contentType, 'spreadsheetml') => 'xlsx',
            str_contains($contentType, 'ms-excel')      => 'xls',
            str_contains($contentType, 'zip')           => 'zip',
            str_contains($contentType, 'text/plain')    => 'txt',
            str_contains($contentType, 'csv')           => 'csv',
            str_contains($contentType, 'pdf')           => 'pdf',
            default                                     => 'bin',
        };
    }

    private function ensureCredentials(CompanyProfile $profile): void
    {
        $missing = [];

        foreach ([
            'ruc'                => 'RUC',
            'sol_user'           => 'Usuario SOL secundario',
            'sol_password'       => 'Clave SOL del usuario secundario',
            'sire_client_id'     => 'Client ID (API SUNAT)',
            'sire_client_secret' => 'Client Secret (API SUNAT)',
        ] as $field => $label) {
            if (blank($profile->{$field})) {
                $missing[] = $label;
            }
        }

        if ($missing !== []) {
            throw new RuntimeException('Faltan datos: '.implode(', ', $missing).'.');
        }
    }

    private function ensurePeriod(string $period): void
    {
        if (! preg_match('/^\d{6}$/', $period)) {
            throw new RuntimeException('El periodo debe tener formato AAAAMM, por ejemplo 202611.');
        }
    }

    private function errorMessage(Response $response, string $fallback): string
    {
        $detail = $response->json('error_description')
            ?? $response->json('error')
            ?? $response->json('msg')
            ?? $response->json('message')
            ?? $fallback;

        if (is_array($detail)) {
            $detail = json_encode($detail, JSON_UNESCAPED_UNICODE);
        }

        $status = $response->status();

        return is_string($detail) && $detail !== ''
            ? $detail.' (HTTP '.$status.')'
            : $fallback.' (HTTP '.$status.')';
    }

    public function consultarPeriodosRce(CompanyProfile $profile): array
    {
        $token = $this->getAccessToken($profile);

        $response = $this->sireRequest($token['access_token'])
            ->get('https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvierce/padron/web/omisos/080000/periodos');

        $json = $response->json();
        $path = $this->storeFile($profile, now()->format('Ym'), 'rce-periodos', 'json', json_encode([
            'status' => $response->status(),
            'json'   => $json,
            'body'   => $response->successful() ? null : $response->body(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return [
            'ok'      => $response->successful(),
            'message' => $response->successful()
                ? 'Periodos RCE consultados correctamente.'
                : $this->errorMessage($response, 'No se pudieron consultar los periodos RCE.'),
            'path'     => $path,
            'status'   => $response->status(),
            'response' => $json,
        ];
    }

    public function exportRceProposal(CompanyProfile $profile, string $period, string $fileType = '0'): array
    {
        $this->ensurePeriod($period);
        $token = $this->getAccessToken($profile);

        $url = 'https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rce/propuesta/web/propuesta/'
            .$period.'/exportacioncomprobantepropuesta';

        $response = $this->sireRequest($token['access_token'])
            ->get($url, [
                'codTipoArchivo' => $fileType,
                'codOrigenEnvio' => '2',
            ]);

        $result = $this->handleExportResponse($profile, $period, 'rce-propuesta', $response);

        return $this->resolveTicketIfNeeded($profile, $period, $result, $token['access_token'], 'rce');
    }

    public function exportRcePeriod(CompanyProfile $profile, string $period, string $fileType = '0'): array
    {
        $this->ensurePeriod($period);
        $token = $this->getAccessToken($profile);

        $url = 'https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvierce/gestionlibro/web/registroslibros/descarga';

        $response = $this->sireRequest($token['access_token'])
            ->get($url, [
                'perTributario'  => $period,
                'codOrigenEnvio' => '2',
                'codTipoArchivo' => $fileType,
                'codProceso'     => '3',
                'codLibro'       => '080000',
            ]);

        $result = $this->handleExportResponse($profile, $period, 'rce-periodo', $response);

        return $this->resolveTicketIfNeeded($profile, $period, $result, $token['access_token'], 'rce');
    }

    public function reconciliarRvie(CompanyProfile $profile, string $period): array
    {
        $this->ensurePeriod($period);
        $rows = $this->leerRviePeriodo($profile, $period);
        $moves = Move::query()
            ->where('company_id', $profile->company_id)
            ->whereIn('move_type', ['out_invoice', 'out_refund'])
            ->whereMonth('invoice_date', (int) substr($period, 4, 2))
            ->whereYear('invoice_date', (int) substr($period, 0, 4))
            ->get(['id', 'name', 'reference', 'invoice_date', 'amount_total', 'move_type', 'state']);

        $matches = [];
        $faltanEnErp = [];
        $montoDiferente = [];

        foreach ($rows as $row) {
            $numero = $row['serie'].'-'.str_pad((string) $row['numero'], 1, '0', STR_PAD_LEFT);
            $numeroSinCeros = $row['serie'].'-'.((int) $row['numero']);
            $total = (float) $row['total'];
            $move = $moves->first(function ($move) use ($numero, $numeroSinCeros): bool {
                $haystack = strtoupper(($move->name ?? '').' '.($move->reference ?? ''));

                return $this->contieneNumero($haystack, $numero) || $this->contieneNumero($haystack, $numeroSinCeros);
            });

            if (! $move) {
                $faltanEnErp[] = $row + ['numero_completo' => $numeroSinCeros];

                continue;
            }

            $diff = abs(((float) $move->amount_total) - $total);
            $item = $row + [
                'numero_completo' => $numeroSinCeros,
                'erp_name'        => $move->name,
                'erp_total'       => (float) $move->amount_total,
                'erp_state'       => $move->state->value ?? (string) $move->state,
            ];

            if ($diff > 0.05) {
                $montoDiferente[] = $item + ['diferencia' => round($diff, 2)];
            } else {
                $matches[] = $item;
            }
        }

        $sunatNumeros = collect($rows)->map(fn ($r) => strtoupper($r['serie'].'-'.((int) $r['numero'])))->all();
        $faltanEnSunat = $moves->filter(function ($move) use ($sunatNumeros): bool {
            $haystack = strtoupper(($move->name ?? '').' '.($move->reference ?? ''));
            foreach ($sunatNumeros as $numero) {
                if ($this->contieneNumero($haystack, $numero)) {
                    return false;
                }
            }

            return true;
        })->map(fn ($move) => [
            'erp_name'  => $move->name,
            'erp_ref'   => $move->reference,
            'fecha'     => optional($move->invoice_date)->format('d/m/Y'),
            'erp_total' => (float) $move->amount_total,
            'erp_state' => $move->state->value ?? (string) $move->state,
        ])->values()->all();

        $report = [
            'periodo'         => $period,
            'total_sunat'     => count($rows),
            'total_erp'       => $moves->count(),
            'coinciden'       => count($matches),
            'faltan_en_erp'   => $faltanEnErp,
            'faltan_en_sunat' => $faltanEnSunat,
            'monto_diferente' => $montoDiferente,
        ];

        $path = $this->storeFile($profile, $period, 'rvie-conciliacion', 'json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return [
            'ok'      => true,
            'message' => 'Conciliación generada.',
            'path'    => $path,
            'report'  => $report,
        ];
    }

    public function reconciliarRce(CompanyProfile $profile, string $period): array
    {
        $this->ensurePeriod($period);
        $rows = $this->leerRviePeriodo($profile, $period, 'rce-archivo');
        $moves = Move::query()
            ->where('company_id', $profile->company_id)
            ->whereIn('move_type', ['in_invoice', 'in_refund'])
            ->whereMonth('invoice_date', (int) substr($period, 4, 2))
            ->whereYear('invoice_date', (int) substr($period, 0, 4))
            ->get(['id', 'name', 'reference', 'invoice_date', 'amount_total', 'move_type', 'state']);

        $matches = [];
        $faltanEnErp = [];
        $montoDiferente = [];

        foreach ($rows as $row) {
            $numero = $row['serie'].'-'.((int) $row['numero']);
            $total = (float) $row['total'];
            $move = $moves->first(function ($move) use ($numero): bool {
                $haystack = strtoupper(($move->name ?? '').' '.($move->reference ?? ''));

                return $this->contieneNumero($haystack, $numero);
            });

            if (! $move) {
                $faltanEnErp[] = $row + ['numero_completo' => $numero];

                continue;
            }

            $diff = abs(((float) $move->amount_total) - $total);
            $item = $row + [
                'numero_completo' => $numero,
                'erp_name'        => $move->name,
                'erp_total'       => (float) $move->amount_total,
                'erp_state'       => $move->state->value ?? (string) $move->state,
            ];

            if ($diff > 0.05) {
                $montoDiferente[] = $item + ['diferencia' => round($diff, 2)];
            } else {
                $matches[] = $item;
            }
        }

        $sunatNumeros = collect($rows)->map(fn ($r) => strtoupper($r['serie'].'-'.((int) $r['numero'])))->all();
        $faltanEnSunat = $moves->filter(function ($move) use ($sunatNumeros): bool {
            $haystack = strtoupper(($move->name ?? '').' '.($move->reference ?? ''));
            foreach ($sunatNumeros as $numero) {
                if ($this->contieneNumero($haystack, $numero)) {
                    return false;
                }
            }

            return true;
        })->map(fn ($move) => [
            'erp_name'  => $move->name,
            'erp_ref'   => $move->reference,
            'fecha'     => optional($move->invoice_date)->format('d/m/Y'),
            'erp_total' => (float) $move->amount_total,
            'erp_state' => $move->state->value ?? (string) $move->state,
        ])->values()->all();

        $report = [
            'periodo'         => $period,
            'tipo'            => 'RCE',
            'total_sunat'     => count($rows),
            'total_erp'       => $moves->count(),
            'coinciden'       => count($matches),
            'faltan_en_erp'   => $faltanEnErp,
            'faltan_en_sunat' => $faltanEnSunat,
            'monto_diferente' => $montoDiferente,
        ];

        $path = $this->storeFile($profile, $period, 'rce-conciliacion', 'json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return [
            'ok'      => true,
            'message' => 'Conciliaci?n RCE generada.',
            'path'    => $path,
            'report'  => $report,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function leerRviePeriodo(CompanyProfile $profile, string $period, string $kind = 'rvie-archivo'): array
    {
        $this->ensurePeriod($period);
        $etiqueta = str_contains($kind, 'rce') ? 'RCE' : 'RVIE';
        $zipPath = $this->findLatestFile($profile, $period, $kind, 'zip');
        if (! $zipPath) {
            throw new RuntimeException('No encontré un archivo '.$etiqueta.' descargado para el periodo '.$period.'. Descárgalo primero.');
        }

        $fullZip = Storage::disk('local')->path($zipPath);
        $zip = new \ZipArchive;
        if ($zip->open($fullZip) !== true) {
            throw new RuntimeException('No se pudo abrir el ZIP del '.$etiqueta.'.');
        }

        $content = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && str_ends_with(strtolower($name), '.txt')) {
                $content = $zip->getFromIndex($i);
                break;
            }
        }
        $zip->close();

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('El ZIP del '.$etiqueta.' no contiene un TXT legible.');
        }

        $lines = preg_split('/\R/', trim($content)) ?: [];
        if (count($lines) < 2) {
            return [];
        }

        $header = str_getcsv((string) array_shift($lines), '|');
        $claves = array_map(fn ($key): string => $this->claveColumna((string) $key), $header);
        $rows = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cols = str_getcsv($line, '|');
            $row = [];
            foreach ($claves as $index => $clave) {
                $row[$clave] = $cols[$index] ?? null;
            }

            $documento = $this->datoColumna($row, 'nro doc identidad');
            $nombre = $this->datoColumna($row, 'apellidos nombres razon social');

            $rows[] = [
                'fecha'            => $this->datoColumna($row, 'fecha de emision'),
                'tipo'             => $this->datoColumna($row, 'tipo cp doc'),
                'serie'            => $this->datoColumna($row, 'serie del cdp'),
                'numero'           => $this->datoColumna($row, 'nro cp o doc nro inicial rango'),
                'cliente_doc'      => $documento,
                'ruc'              => $documento,
                'cliente_nombre'   => $nombre,
                'proveedor_nombre' => $nombre,
                'total'            => (float) str_replace(',', '', (string) ($this->datoColumna($row, 'total cp') ?? '0')),
                'moneda'           => $this->datoColumna($row, 'moneda'),
                'estado'           => $this->datoColumna($row, 'est comp'),
                'car_sunat'        => $this->datoColumna($row, 'car sunat'),
            ];
        }

        return $rows;
    }

    /**
     * Normaliza el nombre de una columna del TXT de SUNAT: sin tildes, sin signos y
     * con un solo espacio. Así "Razón  Social" y "Razon Social" son la misma columna.
     */
    private function claveColumna(string $clave): string
    {
        $texto = Str::ascii(mb_strtolower(trim($clave), 'UTF-8'));
        $texto = preg_replace('/[^a-z0-9]+/', ' ', $texto) ?? $texto;

        return trim(preg_replace('/\s+/', ' ', $texto) ?? $texto);
    }

    /**
     * @param  array<string, string|null>  $row
     */
    private function datoColumna(array $row, string $clave): ?string
    {
        $valor = $row[$this->claveColumna($clave)] ?? null;

        return filled($valor) ? trim((string) $valor) : null;
    }

    private function findLatestFile(CompanyProfile $profile, string $period, string $kind, string $extension): ?string
    {
        $dir = 'peru/sire/'.($profile->ruc ?? 'sin-ruc');
        $files = collect(Storage::disk('local')->files($dir))
            ->filter(fn (string $file): bool => str_contains($file, '-'.$period.'-'.$kind.'.'.$extension))
            ->sortDesc()
            ->values();

        return $files->first();
    }

    private function tokenUrl(CompanyProfile $profile): string
    {
        return 'https://api-seguridad.sunat.gob.pe/v1/clientessol/'.$profile->sire_client_id.'/oauth2/token/';
    }

    /**
     * Coincide el numero completo: F001-1 no debe encontrar F001-12.
     */
    private function contieneNumero(string $texto, string $numero): bool
    {
        return (bool) preg_match('/(?<![A-Z0-9])'.preg_quote(strtoupper($numero), '/').'(?![0-9])/', strtoupper($texto));
    }
}
