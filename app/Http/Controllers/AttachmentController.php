<?php

namespace App\Http\Controllers;

use App\Models\CompanyDocument;
use App\Models\RentalContract;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    /**
     * Serve an attachment from the private disk, only to a signed-in user.
     */
    public function download(string $type, int $id)
    {
        $models = [
            'document' => CompanyDocument::class,
            'contract' => RentalContract::class,
        ];

        abort_unless(isset($models[$type]), 404);

        $record = $models[$type]::findOrFail($id);
        $path = $record->document_image_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404, 'لا يوجد مرفق لهذا السجل.');

        return Storage::disk('local')->download($path);
    }
}
