<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalModulesTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_company_documents_page_loads(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/company_documents')->assertOk();
    }

    public function test_rental_contracts_page_loads(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/rental_contracts')->assertOk();
    }
}
