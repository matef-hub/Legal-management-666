<?php

namespace Tests\Feature;

use App\Models\CompanyDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RolesAndAttachmentsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attributes = []): User
    {
        $user = User::factory()->create();
        $user->forceFill($attributes)->save();

        return $user->refresh();
    }

    private function document(int $createdBy): CompanyDocument
    {
        Storage::fake('local');
        Storage::disk('local')->put('docs/scan.pdf', 'hello');

        return CompanyDocument::create([
            'name' => 'سجل تجاري',
            'issuance_date' => '2026-01-01',
            'issuing_authority' => 'جهة الإصدار',
            'document_image_path' => 'docs/scan.pdf',
            'created_by' => $createdBy,
        ]);
    }

    public function test_an_attachment_needs_a_signed_in_user(): void
    {
        $record = $this->document($this->makeUser()->id);

        $this->get('/attachments/document/' . $record->id)->assertRedirect(route('login'));
    }

    public function test_a_user_without_the_view_permission_cannot_download(): void
    {
        $record = $this->document($this->makeUser()->id);
        $stranger = $this->makeUser();

        $this->actingAs($stranger)
            ->get('/attachments/document/' . $record->id)
            ->assertForbidden();
    }

    public function test_own_scope_blocks_someone_elses_attachment(): void
    {
        $owner = $this->makeUser();
        $record = $this->document($owner->id);

        $other = $this->makeUser([
            'permissions' => ['company_documents' => ['view' => true]],
            'records_scope' => 'own',
        ]);

        $this->actingAs($other)
            ->get('/attachments/document/' . $record->id)
            ->assertForbidden();

        $ownerWithPermission = $this->makeUser([
            'permissions' => ['company_documents' => ['view' => true]],
            'records_scope' => 'own',
        ]);

        $this->actingAs($ownerWithPermission)
            ->get('/attachments/document/' . $record->id)
            ->assertForbidden();
    }

    public function test_scope_all_allows_the_attachment(): void
    {
        $record = $this->document($this->makeUser()->id);

        $viewer = $this->makeUser([
            'permissions' => ['company_documents' => ['view' => true]],
            'records_scope' => 'all',
        ]);

        $this->actingAs($viewer)
            ->get('/attachments/document/' . $record->id)
            ->assertOk();
    }

    public function test_an_admin_can_download_any_attachment(): void
    {
        $record = $this->document($this->makeUser()->id);
        $admin = $this->makeUser(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/attachments/document/' . $record->id)
            ->assertOk();
    }
}
