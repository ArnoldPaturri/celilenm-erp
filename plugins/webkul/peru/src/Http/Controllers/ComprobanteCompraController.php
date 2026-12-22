<?php

namespace Webkul\Peru\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Webkul\Chatter\Support\AdjuntoRespuesta;
use Webkul\Peru\Models\ComprobanteCompra;
use Webkul\Support\Support\AccesoAdministrador;

class ComprobanteCompraController extends Controller
{
    public function __invoke(Request $request, ComprobanteCompra $comprobante): Response
    {
        $empresaUsuario = $request->user()?->default_company_id;

        abort_unless(AccesoAdministrador::permitido(), 403);
        abort_unless(filled($empresaUsuario) && (int) $comprobante->company_id === (int) $empresaUsuario, 403);
        abort_if(blank($comprobante->file_path), 404);
        abort_unless(Storage::disk('local')->exists($comprobante->file_path), 404);

        return AdjuntoRespuesta::desdeDisco(
            $comprobante->file_path,
            $comprobante->original_name,
            $comprobante->mime_type,
        );
    }
}
