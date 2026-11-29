<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLookTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'phone' => '01000000077']);
    }

    public function test_login_page_has_brand_panel(): void
    {
        $this->get(route('admin.login'))->assertOk()
            ->assertSee('login-split', false)
            ->assertSee(__('admin.login_perks_title'));
    }

    public function test_layout_has_working_search_and_store_link(): void
    {
        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()
            ->assertSee('action="'.route('admin.products.index').'"', false)
            ->assertSee('data-orders-url="'.route('admin.orders.index').'"', false)
            ->assertSee(__('admin.visit_store'))
            ->assertDontSee('<div class="filter">', false);
    }

    public function test_header_search_keeps_term_on_products_page(): void
    {
        $this->actingAs($this->admin())->get(route('admin.products.index', ['q' => 'panadol']))->assertOk()
            ->assertSee('value="panadol"', false);
    }
}
