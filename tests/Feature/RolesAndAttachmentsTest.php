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

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    private function documentPayload(): array
    {
        return [
            'name' => 'سجل تجاري',
            'issuance_date' => '2026-01-01',
            'issuing_authority' => 'جهة الإصدار',
        ];
    }

    public function test_viewer_cannot_create_a_document(): void
    {
        $this->actingAs($this->userWithRole('viewer'))
            ->post('/company_documents', $this->documentPayload())
            ->assertForbidden();

        $this->assertSame(0, CompanyDocument::count());
    }

    public function test_editor_can_create_but_cannot_delete(): void
    {
        $editor = $this->userWithRole('editor');

        $this->actingAs($editor)->post('/company_documents', $this->documentPayload())->assertSuccessful();

        $document = CompanyDocument::firstOrFail();

        $this->actingAs($editor)->delete('/company_documents/' . $document->id)->assertForbidden();
        $this->assertSame(1, CompanyDocument::count());
    }

    public function test_admin_can_delete(): void
    {
        $admin = $this->userWithRole('admin');
        $document = CompanyDocument::create($this->documentPayload());

        $this->actingAs($admin)->delete('/company_documents/' . $document->id)->assertSuccessful();
        $this->assertSame(0, CompanyDocument::count());
    }

    public function test_attachment_downloads_for_a_signed_in_user(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('docs/test.pdf', 'hello');

        $document = CompanyDocument::create($this->documentPayload() + ['document_image_path' => 'docs/test.pdf']);

        $this->actingAs($this->userWithRole('viewer'))
            ->get('/attachments/document/' . $document->id)
            ->assertOk();
    }

    public function test_attachment_needs_a_signed_in_user(): void
    {
        $document = CompanyDocument::create($this->documentPayload() + ['document_image_path' => 'docs/test.pdf']);

        $this->get('/attachments/document/' . $document->id)->assertRedirect(route('login'));
    }

    public function test_only_an_admin_can_open_the_users_screen(): void
    {
        $this->actingAs($this->userWithRole('editor'))->get('/users')->assertForbidden();
        $this->actingAs($this->userWithRole('admin'))->get('/users')->assertOk();
    }

    public function test_an_admin_can_create_a_user_with_a_role(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->post('/users', [
            'name' => 'موظف',
            'email' => 'staff@office.local',
            'role' => 'editor',
            'password' => 'secret-password',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'staff@office.local', 'role' => 'editor']);
    }
}
