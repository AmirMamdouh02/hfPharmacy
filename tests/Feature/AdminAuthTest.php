<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('admin@hf.test|127.0.0.1');
    }

    private function admin(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin@hf.test',
            'phone' => '01011111111',
            'password' => 'secret-pass',
            'role' => 'admin',
        ], $attrs));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_login_page_renders(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSee(__('admin.auth_submit'));
    }

    public function test_admin_can_login_with_email(): void
    {
        $admin = $this->admin();

        $this->post(route('admin.login.store'), ['login' => 'admin@hf.test', 'password' => 'secret-pass'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk()->assertSee($admin->name);
    }

    public function test_admin_can_login_with_phone(): void
    {
        $admin = $this->admin();

        $this->post(route('admin.login.store'), ['login' => '01011111111', 'password' => 'secret-pass'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_pharmacist_can_login(): void
    {
        $this->admin(['role' => 'pharmacist']);

        $this->post(route('admin.login.store'), ['login' => 'admin@hf.test', 'password' => 'secret-pass'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->admin();

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), ['login' => 'admin@hf.test', 'password' => 'wrong'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_customer_cannot_login_to_dashboard(): void
    {
        $this->admin(['role' => 'customer']);

        $this->post(route('admin.login.store'), ['login' => 'admin@hf.test', 'password' => 'secret-pass'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $this->admin(['is_active' => false]);

        $this->post(route('admin.login.store'), ['login' => 'admin@hf.test', 'password' => 'secret-pass'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_logged_in_customer_is_kicked_out_of_dashboard(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin')
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_deactivated_staff_is_kicked_out_mid_session(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin')->assertOk();

        $admin->update(['is_active' => false]);

        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $this->admin();

        foreach (range(1, 5) as $_) {
            $this->post(route('admin.login.store'), ['login' => 'admin@hf.test', 'password' => 'wrong']);
        }

        // حتى بالباسورد الصح، لازم يستنى
        $this->post(route('admin.login.store'), ['login' => 'admin@hf.test', 'password' => 'secret-pass'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_admin_can_logout_and_keeps_language(): void
    {
        $this->actingAs($this->admin())
            ->withSession(['locale' => 'en'])
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('locale', 'en');

        $this->assertGuest();
    }

    public function test_logged_in_admin_visiting_login_is_sent_to_dashboard(): void
    {
        $this->actingAs($this->admin())->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
