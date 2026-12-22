<?php

namespace Webkul\Chatter\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Webkul\Chatter\Models\Attachment;
use Webkul\Chatter\Support\AdjuntoRespuesta;

class AttachmentController extends Controller
{
    public function __invoke(Request $request, Attachment $attachment): Response
    {
        $empresaUsuario = $request->user()?->default_company_id;

        abort_unless(filled($empresaUsuario) && (int) $attachment->company_id === (int) $empresaUsuario, 403);
        abort_if(blank($attachment->file_path), 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return AdjuntoRespuesta::desdeDisco(
            $attachment->file_path,
            $attachment->original_file_name ?: $attachment->name,
            $attachment->mime_type,
        );
    }
}
