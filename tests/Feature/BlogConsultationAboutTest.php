<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Consultation;
use App\Models\Post;
use App\Models\User;
use App\Notifications\CustomerConsultationNotification;
use App\Services\AdminAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogConsultationAboutTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pharmacist;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        Cache::forget('sitemap.xml');

        $branch = Branch::create(['name_ar' => 'فرع المعادي', 'name_en' => 'Maadi', 'slug' => 'maadi', 'city_ar' => 'القاهرة', 'city_en' => 'Cairo', 'address_ar' => 'x', 'address_en' => 'x']);
        $this->admin = User::factory()->create(['role' => 'admin', 'phone' => '01000000001']);
        $this->pharmacist = User::factory()->create(['role' => 'pharmacist', 'branch_id' => $branch->id, 'phone' => '01000000002', 'name' => 'د. منى']);
        $this->customer = User::factory()->create(['phone' => '01000000003', 'email' => 'c@test.com']);
    }

    private function makePost(array $attrs = []): Post
    {
        static $n = 0;
        $n++;

        return Post::create(array_merge([
            'title_ar' => "مقال $n", 'title_en' => "Post $n", 'slug' => "post-$n", 'category' => 'tips',
            'body_ar' => "## عنوان\n\nمحتوى **مهم** للمقال رقم $n", 'is_published' => true, 'published_at' => now()->subDay(),
        ], $attrs));
    }

    // ===================== Blog (public) =====================

    public function test_blog_lists_only_published_posts_and_filters_by_category(): void
    {
        $this->makePost(['title_ar' => 'منشور', 'category' => 'skincare']);
        $this->makePost(['title_ar' => 'مسودة', 'is_published' => false]);
        $this->makePost(['title_ar' => 'مجدول', 'published_at' => now()->addDay()]);

        $this->get('/blog')->assertOk()->assertSee('منشور')->assertDontSee('مسودة')->assertDontSee('مجدول');
        $this->get('/blog?category=skincare')->assertOk()->assertSee('منشور');
        $this->get('/blog?category=nutrition')->assertOk()->assertDontSee('منشور')->assertSee(__('blog.empty'));
        $this->get('/blog?q=xyz')->assertOk()->assertSee('content="noindex, follow"', false);
    }

    public function test_post_page_renders_markdown_safely_and_counts_views_once(): void
    {
        $post = $this->makePost(['body_ar' => "## خطوات\n\n- أولاً\n\n<script>alert(1)</script>"]);

        $html = $this->get('/blog/'.$post->slug)->assertOk()->getContent();
        $this->assertStringContainsString('<h2>خطوات</h2>', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('"@type":"BlogPosting"', $html);
        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);

        $this->get('/blog/'.$post->slug)->assertOk();
        $this->assertSame(1, $post->fresh()->views);
    }

    public function test_draft_post_is_not_reachable(): void
    {
        $draft = $this->makePost(['is_published' => false]);
        $this->get('/blog/'.$draft->slug)->assertNotFound();
    }

    // ===================== Blog (admin) =====================

    public function test_admin_creates_post_with_cover_and_it_goes_live(): void
    {
        $this->actingAs($this->admin)->post(route('admin.posts.store'), [
            'title_ar' => 'نصايح للصيف', 'title_en' => 'Summer health tips', 'category' => 'tips',
            'body_ar' => 'محتوى المقال بالعربي', 'is_published' => '1',
            'cover' => UploadedFile::fake()->image('c.jpg', 1200, 630),
        ])->assertRedirect();

        $post = Post::firstWhere('slug', 'summer-health-tips');
        $this->assertNotNull($post);
        $this->assertTrue($post->isLive());
        Storage::disk('public')->assertExists($post->cover);
        $this->get('/blog/summer-health-tips')->assertOk()->assertSee('نصايح للصيف');
        $this->get('/sitemap.xml')->assertOk()->assertSee(url('/blog/summer-health-tips'), false);
    }

    public function test_pharmacist_cannot_manage_posts(): void
    {
        $this->actingAs($this->pharmacist)->get(route('admin.posts.index'))->assertForbidden();
    }

    // ===================== Consultations =====================

    public function test_guest_sees_login_prompt_and_cannot_post(): void
    {
        $this->get('/consultations')->assertOk()->assertSee(__('consultations.login_needed'));
        $this->post('/consultations', ['message' => 'x'])->assertRedirect(route('store.login'));
    }

    public function test_customer_sends_consultation_with_private_photo(): void
    {
        $this->actingAs($this->customer)->get('/consultations')->assertOk()->assertSee(__('consultations.send'));

        $this->actingAs($this->customer)->post('/consultations', [
            'topic' => 'dosage', 'for_whom' => 'child', 'age' => 6, 'contact_method' => 'whatsapp', 'phone' => '01000000003',
            'message' => 'ابني عنده 6 سنين، جرعة الشراب الخافض للحرارة كام؟',
            'attachment' => UploadedFile::fake()->image('box.jpg'),
        ])->assertRedirect();

        $c = Consultation::first();
        $this->assertSame('new', $c->status);
        Storage::disk('local')->assertExists($c->attachment);

        $this->actingAs($this->customer)->get(route('store.account.consultations.show', $c))->assertOk()->assertSee(__('consultations.waiting_reply'));
        $this->actingAs($this->customer)->get(route('store.account.consultations.attachment', $c))->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        // عميل تاني ما يشوفهاش
        $other = User::factory()->create(['phone' => '01000000004']);
        $this->actingAs($other)->get(route('store.account.consultations.show', $c))->assertNotFound();
        $this->actingAs($other)->get(route('store.account.consultations.attachment', $c))->assertNotFound();
    }

    public function test_consultation_validation(): void
    {
        $this->actingAs($this->customer)->post('/consultations', [
            'topic' => 'nope', 'for_whom' => 'self', 'contact_method' => 'site', 'phone' => '123', 'message' => 'قصير',
        ])->assertSessionHasErrors(['topic', 'phone', 'message']);
    }

    public function test_pharmacist_replies_and_customer_is_notified_once(): void
    {
        Notification::fake();
        $c = $this->customer->consultations()->create([
            'topic' => 'side_effects', 'for_whom' => 'self', 'message' => 'الدوا عاملي صداع، طبيعي؟', 'contact_method' => 'site', 'phone' => '01000000003',
        ]);

        // بتظهر في جرس التنبيهات وصندوق الاستشارات
        $alerts = (new AdminAlerts($this->pharmacist))->all();
        $this->assertTrue($alerts->contains(fn ($a) => $a['key'] === 'consultations'));
        $this->actingAs($this->pharmacist)->get(route('admin.consultations.index'))->assertOk()->assertSee($c->code);

        $this->actingAs($this->pharmacist)->post(route('admin.consultations.take', $c))->assertRedirect();
        $this->assertSame('in_progress', $c->fresh()->status);

        $this->actingAs($this->pharmacist)->post(route('admin.consultations.reply', $c), ['reply' => 'الصداع عرض جانبي معروف، اشرب مية كتير ولو استمر كلمنا.'])->assertRedirect();
        $c->refresh();
        $this->assertSame('answered', $c->status);
        $this->assertSame($this->pharmacist->id, $c->replied_by);
        Notification::assertSentTo($this->customer, CustomerConsultationNotification::class);

        // تعديل الرد ما يبعتش إشعار تاني
        $this->actingAs($this->pharmacist)->post(route('admin.consultations.reply', $c), ['reply' => 'تعديل بسيط على الرد.'])->assertRedirect();
        Notification::assertSentToTimes($this->customer, CustomerConsultationNotification::class, 1);

        $this->actingAs($this->customer)->get(route('store.account.consultations.show', $c))->assertOk()
            ->assertSee('تعديل بسيط على الرد.')->assertSee('د. منى');
    }

    public function test_notification_email_does_not_include_the_medical_reply(): void
    {
        $c = $this->customer->consultations()->create([
            'topic' => 'medication', 'for_whom' => 'self', 'message' => 'سؤال عن دوا معين للضغط', 'contact_method' => 'site', 'phone' => '01000000003',
            'reply' => 'رد سري فيه تفاصيل صحية', 'status' => 'answered',
        ]);
        $mail = (new CustomerConsultationNotification($c))->toMail($this->customer);

        $this->assertStringNotContainsString('رد سري', implode(' ', $mail->introLines));
        $this->assertStringNotContainsString('رد سري', (new CustomerConsultationNotification($c))->toSms($this->customer));
    }

    // ===================== About =====================

    public function test_about_page_shows_real_numbers_values_and_branches(): void
    {
        $this->get('/about')->assertOk()
            ->assertSee(__('pages.about_hero_title'))
            ->assertSee(__('pages.sections.about.blocks.0.title'))
            ->assertSee('فرع المعادي')
            ->assertSee(route('store.consultations'), false);
    }
}
