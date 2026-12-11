<?php

namespace Tests\Feature;

use App\Models\CompanyDocument;
use App\Models\RentalContract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attributes = []): User
    {
        $user = User::factory()->create();
        $user->forceFill($attributes)->save();

        return $user->refresh();
    }

    private function admin(): User
    {
        return $this->makeUser(['is_admin' => true]);
    }

    private function document(array $overrides = []): CompanyDocument
    {
        return CompanyDocument::create(array_merge([
            'name' => 'سجل تجاري',
            'issuance_date' => '2026-01-01',
            'issuing_authority' => 'جهة الإصدار',
        ], $overrides));
    }

    public function test_a_new_user_sees_nothing_until_the_admin_grants_permissions(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get('/company_documents')->assertForbidden();
        $this->actingAs($user)->get('/rental_contracts')->assertForbidden();
        $this->actingAs($user)->get('/company-documents-list')->assertForbidden();
    }

    public function test_view_permission_with_own_scope_hides_other_peoples_records(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser([
            'permissions' => ['company_documents' => ['view' => true]],
            'records_scope' => 'own',
        ]);

        $mine = $this->document(['created_by' => $other->id]);
        $theirs = $this->document(['created_by' => $owner->id]);

        $this->actingAs($other)->get('/company_documents')->assertOk();
        $this->actingAs($other)->get('/company_documents/' . $mine->id)->assertOk();
        $this->actingAs($other)->get('/company_documents/' . $theirs->id)->assertForbidden();
    }

    public function test_scope_all_lets_a_user_open_records_created_by_others(): void
    {
        $owner = $this->makeUser();
        $viewer = $this->makeUser([
            'permissions' => ['company_documents' => ['view' => true]],
            'records_scope' => 'all',
        ]);

        $record = $this->document(['created_by' => $owner->id]);

        $this->actingAs($viewer)->get('/company_documents/' . $record->id)->assertOk();
    }

    public function test_creating_a_document_needs_the_create_permission(): void
    {
        $payload = [
            'name' => 'عقد',
            'issuance_date' => '2026-02-01',
            'issuing_authority' => 'جهة',
        ];

        $viewer = $this->makeUser([
            'permissions' => ['company_documents' => ['view' => true]],
            'records_scope' => 'all',
        ]);

        $this->actingAs($viewer)->post('/company_documents', $payload)->assertForbidden();
        $this->assertSame(0, CompanyDocument::count());

        $creator = $this->makeUser([
            'permissions' => ['company_documents' => ['view' => true, 'create' => true]],
            'records_scope' => 'own',
        ]);

        $this->actingAs($creator)->post('/company_documents', $payload)->assertSuccessful();
        $this->assertSame(1, CompanyDocument::count());
        $this->assertSame($creator->id, (int) CompanyDocument::first()->created_by);
    }

    public function test_deleting_needs_the_delete_permission_and_own_scope_is_enforced(): void
    {
        $owner = $this->makeUser([
            'permissions' => ['company_documents' => ['view' => true, 'delete' => true]],
            'records_scope' => 'own',
        ]);

        $mine = $this->document(['created_by' => $owner->id]);
        $theirs = $this->document(['created_by' => $this->makeUser()->id]);

        $this->actingAs($owner)->delete('/company_documents/' . $mine->id)->assertSuccessful();
        $this->actingAs($owner)->delete('/company_documents/' . $theirs->id)->assertForbidden();
        $this->assertSame(1, CompanyDocument::count());
    }

    public function test_rental_contracts_permissions_are_separate_from_documents(): void
    {
        $user = $this->makeUser([
            'permissions' => ['company_documents' => ['view' => true]],
            'records_scope' => 'all',
        ]);

        $this->actingAs($user)->get('/company_documents')->assertOk();
        $this->actingAs($user)->get('/rental_contracts')->assertForbidden();
        $this->assertSame(0, RentalContract::count());
    }

    public function test_only_an_admin_can_open_the_users_screen(): void
    {
        $this->actingAs($this->makeUser([
            'permissions' => ['company_documents' => ['view' => true]],
            'records_scope' => 'all',
        ]))->get('/users')->assertForbidden();

        $this->actingAs($this->admin())->get('/users')->assertOk();
    }

    public function test_an_admin_sets_the_permissions_of_another_user(): void
    {
        $admin = $this->admin();
        $user = $this->makeUser();

        $this->actingAs($admin)->patch('/users/' . $user->id . '/permissions', [
            'records_scope' => 'own',
            'permissions' => [
                'company_documents' => ['view' => '1', 'create' => '1'],
                'rental_contracts' => ['view' => '1'],
            ],
        ])->assertRedirect();

        $user->refresh();

        $this->assertTrue($user->allowed('company_documents', 'view'));
        $this->assertTrue($user->allowed('company_documents', 'create'));
        $this->assertFalse($user->allowed('company_documents', 'delete'));
        $this->assertTrue($user->allowed('rental_contracts', 'view'));
        $this->assertFalse($user->allowed('rental_contracts', 'create'));
        $this->assertSame('own', $user->recordsScope());
        $this->assertFalse($user->isAdmin());
    }

    public function test_an_admin_cannot_remove_their_own_admin_rights(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->patch('/users/' . $admin->id . '/permissions', [
            'records_scope' => 'all',
        ])->assertRedirect();

        $this->assertTrue($admin->refresh()->isAdmin());
    }

    public function test_an_admin_sees_every_record_whatever_the_scope_says(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['records_scope' => 'none'])->save();

        $record = $this->document(['created_by' => $this->makeUser()->id]);

        $this->actingAs($admin->refresh())->get('/company_documents/' . $record->id)->assertOk();
    }
}
