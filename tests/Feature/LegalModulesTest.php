<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalModulesTest extends TestCase
{
    use RefreshDatabase;

    private function userWhoMaySeeEverything(): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'permissions' => [
                'company_documents' => ['view' => true],
                'rental_contracts' => ['view' => true],
            ],
            'records_scope' => 'all',
        ])->save();

        return $user->refresh();
    }

    public function test_guests_are_redirected_to_the_login_screen(): void
    {
        $this->get('/company_documents')->assertRedirect(route('login'));
        $this->get('/rental_contracts')->assertRedirect(route('login'));
    }

    public function test_dashboard_loads_for_a_verified_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertOk();
    }

    public function test_company_documents_page_loads_for_a_user_with_the_view_permission(): void
    {
        $this->actingAs($this->userWhoMaySeeEverything())->get('/company_documents')->assertOk();
    }

    public function test_rental_contracts_page_loads_for_a_user_with_the_view_permission(): void
    {
        $this->actingAs($this->userWhoMaySeeEverything())->get('/rental_contracts')->assertOk();
    }

    public function test_a_user_without_permissions_does_not_see_the_modules(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/company_documents')->assertForbidden();
        $this->actingAs($user)->get('/rental_contracts')->assertForbidden();
    }
}
