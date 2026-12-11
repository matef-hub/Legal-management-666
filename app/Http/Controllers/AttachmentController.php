<?php

namespace App\Http\Controllers;

use App\Models\CompanyDocument;
use App\Models\RentalContract;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    /**
     * Serve an attachment from the private disk, only to a user who may see the record.
     */
    public function download(string $type, int $id)
    {
        $models = [
            'document' => [CompanyDocument::class, 'company_documents'],
            'contract' => [RentalContract::class, 'rental_contracts'],
        ];

        abort_unless(isset($models[$type]), 404);

        [$class, $module] = $models[$type];

        $record = $class::findOrFail($id);

        abort_unless(
            auth()->user()?->canSeeRecord($module, $record),
            403,
            'لا تملك صلاحية لعرض هذا المرفق.'
        );

        $path = $record->document_image_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404, 'لا يوجد مرفق لهذا السجل.');

        return Storage::disk('local')->download($path);
    }
}
