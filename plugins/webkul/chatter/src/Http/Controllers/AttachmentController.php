<?php

namespace Webkul\Chatter\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Webkul\Chatter\Models\Attachment;

class AttachmentController extends Controller
{
    public function __invoke(Request $request, Attachment $attachment): Response
    {
        abort_unless((int) $attachment->company_id === (int) $request->user()?->default_company_id, 403);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->response(
            $attachment->file_path,
            $attachment->original_file_name ?: $attachment->name,
            ['Content-Type' => $attachment->mime_type ?: 'application/octet-stream'],
            'inline',
        );
    }
}
