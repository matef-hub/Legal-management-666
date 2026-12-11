<?php

namespace Tests\Feature;

use App\Models\CompanyDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_uploaded_file_is_stored_privately_and_downloads_through_the_route(): void
    {
        Storage::fake('local');

        $editor = User::factory()->create();
        $editor->forceFill(['role' => 'editor'])->save();

        $this->actingAs($editor->refresh())->post('/company_documents', [
            'name' => 'عقد إيجار',
            'issuance_date' => '2026-01-01',
            'issuing_authority' => 'الشهر العقاري',
            'document_image_path' => UploadedFile::fake()->create('contract.pdf', 120, 'application/pdf'),
        ])->assertSuccessful();

        $document = CompanyDocument::firstOrFail();

        $this->assertNotNull($document->document_image_path, 'the upload path was not saved');
        Storage::disk('local')->assertExists($document->document_image_path);
        $this->assertStringStartsWith('docs/', $document->document_image_path);

        $this->actingAs($editor->refresh())
            ->get('/attachments/document/' . $document->id)
            ->assertOk();
    }
}
