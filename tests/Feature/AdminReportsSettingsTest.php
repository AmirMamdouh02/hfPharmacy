<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminReportsSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Branch $nasr;
    private Branch $maadi;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $branch = fn ($slug) => Branch::create([
            'name_ar' => "فرع $slug", 'name_en' => $slug, 'slug' => $slug,
            'city_ar' => 'x', 'city_en' => 'x', 'address_ar' => 'x', 'address_en' => 'x',
        ]);
        $this->nasr = $branch('nasr');
        $this->maadi = $branch('maadi');
        $cat = Category::create(['name_ar' => 'أدوية', 'name_en' => 'Meds', 'slug' => 'meds']);
        $this->product = Product::create(['category_id' => $cat->id, 'name_ar' => 'بنادول', 'name_en' => 'Panadol', 'slug' => 'p', 'sku' => 'P1', 'price' => 50]);
    }

    private function order(Branch $branch, float $total, string $status = 'delivered', $at = null, int $qty = 2): Order
    {
        $user = User::factory()->create();
        $order = Order::create([
            'user_id' => $user->id, 'branch_id' => $branch->id, 'status' => $status, 'payment_method' => 'cash',
            'customer_name' => 'عميل', 'customer_phone' => '010', 'subtotal' => $total, 'discount' => 5, 'delivery_fee' => 20, 'total' => $total,
        ]);
        $order->forceFill(['created_at' => $at ?? now()->subHour()])->saveQuietly();
        $order->items()->create(['product_id' => $this->product->id, 'product_name' => 'بنادول', 'unit_price' => $total / $qty, 'quantity' => $qty, 'total' => $total]);

        return $order;
    }

    // ===================== Reports =====================

    public function test_reports_are_admin_only(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $this->nasr->id]);
        $this->actingAs($pharmacist)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($pharmacist)->get(route('admin.settings.edit'))->assertForbidden();
    }

    public function test_kpis_exclude_cancelled_and_respect_branch(): void
    {
        $this->order($this->nasr, 300);
        $this->order($this->nasr, 100, 'pending');
        $this->order($this->maadi, 600);
        $this->order($this->nasr, 999, 'cancelled');
        $this->order($this->nasr, 777, 'delivered', now()->subDays(60)); // برّه الفترة

        $all = ReportService::forPreset('30d')->kpis();
        $this->assertSame(1000.0, $all['revenue']);
        $this->assertSame(3, $all['orders']);
        $this->assertEqualsWithDelta(333.33, $all['avg_order'], 0.01);
        $this->assertSame(6, $all['items']);
        $this->assertSame(25.0, $all['cancel_rate']); // 1 من 4

        $nasr = ReportService::forPreset('30d', branchId: $this->nasr->id)->kpis();
        $this->assertSame(400.0, $nasr['revenue']);
        $this->assertSame(2, $nasr['orders']);
    }

    public function test_previous_period_comparison(): void
    {
        $this->order($this->nasr, 200, 'delivered', now()->subDays(2));
        $this->order($this->nasr, 100, 'delivered', now()->subDays(10)); // الفترة اللي فاتت

        $report = ReportService::forPreset('7d');
        $this->assertSame(7, (int) $report->previous()->from->diffInDays($report->previous()->to->copy()->addSecond()));
        $this->assertSame(100, $report->changes($report->kpis())['revenue']); // 200 مقابل 100 = +100%
    }

    public function test_presets_and_custom_range(): void
    {
        $r = ReportService::forPreset('last_month');
        $this->assertTrue($r->from->isSameDay(now()->subMonthNoOverflow()->startOfMonth()));
        $this->assertTrue($r->to->isSameDay(now()->subMonthNoOverflow()->endOfMonth()));

        // تواريخ مقلوبة بتتعدل
        $r = ReportService::forPreset('custom', '2026-11-20', '2026-11-01');
        $this->assertSame('2026-11-01', $r->from->toDateString());
        $this->assertSame('2026-11-20', $r->to->toDateString());

        // أكتر من شهرين = شهري
        $this->assertTrue(ReportService::forPreset('custom', '2026-01-01', '2026-11-01')->timeline()['monthly']);
        $this->assertFalse(ReportService::forPreset('30d')->timeline()['monthly']);
    }

    public function test_report_page_renders(): void
    {
        $this->order($this->nasr, 300);

        $this->actingAs($this->admin)->get(route('admin.reports.index', ['preset' => 'this_month']))
            ->assertOk()
            ->assertSee('بنادول')
            ->assertSee('فرع nasr')
            ->assertViewHas('kpis', fn ($k) => $k['revenue'] === 300.0);

        $this->actingAs($this->admin)->get(route('admin.reports.index', ['preset' => 'nonsense']))
            ->assertSessionHasErrors('preset');
    }

    public function test_export_csv(): void
    {
        $order = $this->order($this->nasr, 300);
        $this->order($this->maadi, 600);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.export', ['preset' => '30d', 'branch_id' => $this->nasr->id]));
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString($order->fresh()->number, $csv);
        $this->assertSame(2, substr_count(trim($csv), "\n") + 1); // header + 1 order (فرع مدينة نصر بس)
    }

    // ===================== Settings =====================

    private function settingsPayload(array $overrides = []): array
    {
        return array_merge([
            'store_name_ar' => 'صيدليات H&F', 'store_name_en' => 'H&F Pharmacies',
            'hotline' => '19999', 'whatsapp' => '01000000000', 'email' => 'info@hf.test',
            'min_order_total' => 100, 'free_delivery_over' => 400, 'low_stock_threshold' => 15, 'expiry_alert_days' => 45,
            'allow_pickup' => '1', 'payment_cash' => '1', 'payment_card' => '0', 'payment_wallet' => '1',
            'facebook' => 'https://facebook.com/hf', 'instagram' => '', 'tiktok' => '',
        ], $overrides);
    }

    public function test_save_settings_and_cache_is_refreshed(): void
    {
        Setting::get('free_delivery_over'); // يتخزن في الكاش

        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->settingsPayload())
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('400', Setting::get('free_delivery_over'));
        $this->assertSame('15', Setting::get('low_stock_threshold'));
        $this->assertSame('0', Setting::get('payment_card'));
        $this->assertSame('1', Setting::get('payment_wallet'));
        $this->assertSame('https://facebook.com/hf', Setting::get('facebook'));
    }

    public function test_unchecked_switches_are_saved_as_off(): void
    {
        $payload = $this->settingsPayload();
        unset($payload['allow_pickup'], $payload['payment_wallet']);

        $this->actingAs($this->admin)->put(route('admin.settings.update'), $payload)->assertSessionHasNoErrors();

        $this->assertSame('0', Setting::get('allow_pickup'));
        $this->assertSame('0', Setting::get('payment_wallet'));
    }

    public function test_settings_validation(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->settingsPayload([
            'store_name_ar' => '', 'email' => 'nope', 'facebook' => 'facebook.com', 'whatsapp' => 'abc', 'min_order_total' => -5,
        ]))->assertSessionHasErrors(['store_name_ar', 'email', 'facebook', 'whatsapp', 'min_order_total']);

        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->settingsPayload([
            'payment_cash' => '0', 'payment_card' => '0', 'payment_wallet' => '0',
        ]))->assertSessionHasErrors('payment_cash');
    }

    public function test_logo_upload_shows_in_header_and_can_be_removed(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->settingsPayload([
            'store_logo' => UploadedFile::fake()->image('logo.png', 200, 80),
        ]))->assertSessionHasNoErrors();

        $path = Setting::get('store_logo');
        Storage::disk('public')->assertExists($path);
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('class="logo-img"', false);

        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->settingsPayload(['remove_store_logo' => '1']));
        Storage::disk('public')->assertMissing($path);
        $this->assertNull(Setting::get('store_logo'));
    }

    public function test_settings_page_renders(): void
    {
        $this->actingAs($this->admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee(__('settings.group_orders'))
            ->assertSee('name="free_delivery_over"', false);
    }
}
