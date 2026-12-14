<?php

namespace Webkul\Peru\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Webkul\Peru\Models\ComprobanteCompra;
use Webkul\Peru\Support\AccesoAdministrador;

class ComprobanteCompraController extends Controller
{
    public function __invoke(Request $request, ComprobanteCompra $comprobante): Response
    {
        abort_unless(AccesoAdministrador::permitido(), 403);
        abort_unless((int) $comprobante->company_id === (int) $request->user()?->default_company_id, 403);
        abort_unless(Storage::disk('local')->exists($comprobante->file_path), 404);

        return Storage::disk('local')->response(
            $comprobante->file_path,
            $comprobante->original_name,
            ['Content-Type' => $comprobante->mime_type ?: 'application/octet-stream'],
            'inline',
        );
    }
}
