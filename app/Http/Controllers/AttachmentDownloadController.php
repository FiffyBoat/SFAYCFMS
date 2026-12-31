<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class AttachmentDownloadController extends Controller
{
    public function __invoke(Attachment $attachment): Response
    {
        abort_unless(auth()->user()?->can('expenses.view') || auth()->user()?->can('audit.view'), 403);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->file_path), 404);

        return response($disk->get($attachment->file_path), 200, [
            'Content-Type' => $attachment->mime_type ?? 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.addslashes($attachment->file_name).'"',
        ]);
    }
}
