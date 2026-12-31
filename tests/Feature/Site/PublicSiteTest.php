<?php

namespace Tests\Feature\Site;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_with_brand_and_accessibility_basics(): void
    {
        $this->seed(\Database\Seeders\SitePagesSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('alt="CIL India"', false)
            ->assertSee('Skip to content')
            ->assertSee('<link rel="canonical"', false);
    }

    public function test_home_shows_real_cil_content_and_actions(): void
    {
        $this->seed(\Database\Seeders\SitePagesSeeder::class);
        config(['cil.search_enabled' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Core to Your Diamond, Gemstones &amp; Jewellery.', false)
            ->assertSee('Quick Service Request')
            ->assertSee('Search Certificate/Video')
            ->assertSee('Jewellery Certification')
            ->assertSee('Gemstone Identification')
            ->assertSee('Videography')
            ->assertSee('Diamond Certification')
            ->assertSee('GemView')
            ->assertSee('JewelView')
            ->assertSee('How we work?')
            ->assertSee('Certificate Issuance')
            ->assertSee('Why jewellers choose CIL')
            ->assertSee('Qualified Graders')
            ->assertSee('Mobile Lab Facilities')
            ->assertSee('ISO Certified')
            // The old site's dead "#" Learn More links must not come back.
            ->assertDontSee('href="#"', false)
            // Search card carries the real form.
            ->assertSee('id="hero-search-code"', false)
            ->assertSee('placeholder="Certificate / Video code"', false)
            ->assertDontSee('YYYYMMDDNN or', false);
    }

    public function test_homepage_numbers_are_hidden_until_approved_figures_are_entered(): void
    {
        $this->seed(\Database\Seeders\SitePagesSeeder::class);

        // No figures entered: no counters, no invented numbers.
        $this->get('/')->assertOk()
            ->assertDontSee('data-count', false)
            ->assertDontSee('Reports produced');

        app(\App\Support\SiteSettings::class)->save([
            'stat_years' => '12',
            'stat_reports' => '45000',
            'stat_certificates' => '',
            'stat_customers' => '0',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('data-count="12"', false)
            ->assertSee('data-count="45000"', false)
            ->assertSee('Years and still going')
            ->assertSee('Reports produced')
            // Blank/zero counters stay hidden.
            ->assertDontSee('Certificates produced')
            ->assertDontSee('Happy customers');
    }

    public function test_v3_content_seeder_refreshes_existing_pages(): void
    {
        $this->seed(\Database\Seeders\SitePagesSeeder::class);

        // Simulate the old staging starter copy still sitting in the DB.
        \App\Models\Site\SitePage::findByKey('home')
            ->forceFill(['hero_title' => 'Old starter heading', 'sections' => []])->save();

        $this->seed(\Database\Seeders\SiteContentV3Seeder::class);

        $home = \App\Models\Site\SitePage::findByKey('home');
        $this->assertSame('Core to Your Diamond, Gemstones & Jewellery.', $home->hero_title);
        $this->assertNotEmpty($home->sections);
        $this->assertSame('GemView & JewelView', \App\Models\Site\SitePage::findByKey('videography')->hero_title);

        $this->get('/videography')->assertOk()->assertSee('GemView')->assertSee('JewelView');
        $this->get('/reports-and-certifications')->assertOk()->assertSee('Jewellery Certification')
            ->assertSee('Gemstone Identification')
            ->assertSee('Videography');
    }

    public function test_archived_contact_details_are_seeded_and_linked(): void
    {
        $this->seed(\Database\Seeders\SitePagesSeeder::class);

        // Real details from the archived site, in footer + contact page.
        $this->get('/')->assertOk()
            ->assertSee('SCO 54, Second Floor, Sector 23C, Chandigarh, 160022, India')
            ->assertSee('href="mailto:admin@cilindia.in"', false)
            ->assertSee('href="tel:+919878788318"', false)
            ->assertSee('https://wa.me/919878788318', false)
            ->assertSee('+91 98787 88318')
            ->assertDontSee('99152 31318')
            ->assertDontSee('910000000000', false);

        $this->get('/contact')->assertOk()
            ->assertSee('admin@cilindia.in')
            ->assertSee('+91 98787 88318')
            ->assertSee('Sector 23C, Chandigarh');
    }

    public function test_home_shows_archived_slides_about_and_fee_band(): void
    {
        $this->seed(\Database\Seeders\SitePagesSeeder::class);
        config(['cil.search_enabled' => true]);

        $this->get('/')->assertOk()
            // Hero slider: all three archived headlines + dots.
            ->assertSee('data-hero-slider', false)
            ->assertSee('A Trusted Partner for Diamonds &amp; Jewellery Certification', false)
            ->assertSee('Precision &amp; Accuracy in Diamond &amp; Jewellery Certification', false)
            ->assertSee('data-hero-dot="2"', false)
            // Header has one short Search button, not two long verification buttons.
            ->assertSee('>Search</a>', false)
            ->assertDontSee('Report Verification')
            ->assertDontSee('Certificate Verification')
            // Theme is a dropdown with the three options marked as menu items.
            ->assertSee('aria-haspopup="menu"', false)
            ->assertSee('role="menuitemradio"', false)
            ->assertSee('data-theme-option="light"', false)
            ->assertSee('data-theme-option="system"', false)
            ->assertDontSee('data-theme-cycle', false)
            // Search forms submit in the printed-QR format: /?s=CODE.
            ->assertSee('method="get" action="'.url('/').'"', false)
            ->assertSee('name="s"', false)
            // About strip from the archive.
            ->assertSee('We Are Professional Diamond, Gemstone &amp; Jewellery Certifiers', false)
            ->assertSee('leading gemological laboratories in India')
            ->assertSee('gold standard in the industry')
            // Fee band with WhatsApp + call actions.
            ->assertSee('Our fee varies according to the services.')
            ->assertSee('Chat with us on WhatsApp')
            ->assertSee('Call Us Now')
            // V4: floating WhatsApp (dummy number), theme selector, mouse parallax, images, 4Cs, FAQ.
            ->assertSee('whatsapp-float', false)
            ->assertSee('https://wa.me/919878788318', false)
            ->assertSee('data-theme-option="dark"', false)
            ->assertSee('js/theme-init.js', false)
            ->assertSee('data-mouse-parallax', false)
            ->assertSee('images/v4/hero-diamond.webp', false)
            ->assertSee('images/v4/lab-grading.webp', false)
            ->assertSee('Cut, Colour, Clarity, Carat')
            ->assertSee('North India’s first CVD identification lab')
            ->assertSee('Common questions')
            ->assertDontSee('href="#"', false);

        $this->get('/about')->assertOk()
            ->assertSee('leading gemological laboratories in India')
            ->assertSee('internationally recognized diamond grading standards');

        // Slider JS: reduced-motion stays put, pauses on hover/focus.
        $js = file_get_contents(resource_path('js/hero-slider.js'));
        $this->assertStringContainsString('prefers-reduced-motion', $js);
        $this->assertStringContainsString('mouseenter', $js);
        $this->assertStringContainsString('focusin', $js);
    }

    public function test_v31_seeder_fills_blank_contact_but_preserves_staff_values(): void
    {
        $this->seed(\Database\Seeders\SitePagesSeeder::class);

        // Staff changed the phone and cleared the email in the admin.
        app(\App\Support\SiteSettings::class)->save([
            'contact_phone' => '+91 11111 22222',
            'contact_email' => '',
            'contact_whatsapp' => '',
            'contact_address' => '',
        ]);

        $this->seed(\Database\Seeders\SiteContentV31Seeder::class);
        // Re-running is safe and changes nothing further.
        $this->seed(\Database\Seeders\SiteContentV31Seeder::class);

        $settings = app(\App\Support\SiteSettings::class);
        $this->assertSame('+91 11111 22222', $settings->get('contact_phone'));
        $this->assertSame('admin@cilindia.in', $settings->get('contact_email'));
        $this->assertSame('+91 98787 88318', $settings->get('contact_whatsapp'));
        $this->assertSame('https://wa.me/919878788318', $settings->whatsappUrl());
        $this->assertStringContainsString('Sector 23C', $settings->get('contact_address'));
    }

    public function test_styleguide_is_not_exposed_when_disabled(): void
    {
        $this->get('/styleguide')->assertNotFound();
    }

    public function test_public_pages_carry_copy_protection_but_admin_login_does_not(): void
    {
        $this->seed(\Database\Seeders\SitePagesSeeder::class);
        config(['cil.search_enabled' => true]);

        foreach (['/', '/verify', '/contact'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('class="copy-protected', false)
                ->assertSee('data-copy-protection', false);
        }

        // The Filament admin must stay fully usable: no protection marker.
        $this->get('/admin/login')->assertOk()
            ->assertDontSee('data-copy-protection', false)
            ->assertDontSee('copy-protected', false);
    }

    public function test_copy_protection_keeps_form_fields_usable(): void
    {
        config(['cil.search_enabled' => true]);

        // Verify search input is a normal editable field.
        $this->get('/verify')->assertOk()
            ->assertSee('name="s"', false)
            ->assertDontSee('name="s" readonly', false);

        // CSS exception: inputs/textarea/select/contenteditable stay selectable.
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.copy-protected input', $css);
        $this->assertStringContainsString('user-select: text', $css);
        $this->assertStringContainsString('-webkit-touch-callout: none', $css);

        // JS guards skip editable targets and block the copy/save shortcuts.
        $js = file_get_contents(resource_path('js/copy-protection.js'));
        $this->assertStringContainsString('isEditableTarget', $js);
        $this->assertStringContainsString("'contextmenu'", $js);
        $this->assertStringContainsString("'copy'", $js);
        $this->assertStringContainsString("'dragstart'", $js);
    }

    public function test_security_headers_on_public_admin_and_api(): void
    {
        $this->seed(\Database\Seeders\SitePagesSeeder::class);

        foreach (['/', '/admin/login'] as $path) {
            $this->get($path)->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Content-Security-Policy')
                ->assertHeader('Permissions-Policy');
        }

        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
    }

    public function test_v4_seeder_blog_drafts_and_contact_corrections(): void
    {
        $this->seed(\Database\Seeders\SitePagesSeeder::class);
        \App\Models\User::factory()->create();

        // Simulate superseded numbers already sitting in settings: both
        // phone and WhatsApp must be forced to the old site's number by V5.
        app(\App\Support\SiteSettings::class)->save([
            'contact_email' => 'info@cilindia.in',
            'contact_phone' => '+91 99152 31318',
            'contact_whatsapp' => '+91 99152 31318',
        ]);

        $this->seed(\Database\Seeders\SiteContentV5Seeder::class);
        $this->seed(\Database\Seeders\SiteContentV5Seeder::class);

        $settings = app(\App\Support\SiteSettings::class);
        $this->assertSame('admin@cilindia.in', $settings->get('contact_email'));
        $this->assertSame('+91 98787 88318', $settings->get('contact_phone'));
        $this->assertSame('+91 98787 88318', $settings->get('contact_whatsapp'));
        $this->assertSame('https://wa.me/919878788318', $settings->whatsappUrl());

        $drafts = \App\Models\Blog\BlogPost::where('status', \App\Enums\BlogPostStatus::Draft)->get();
        $this->assertCount(3, $drafts);
        $this->assertTrue($drafts->every(fn ($post) => $post->published_at === null && filled($post->seo_title)));
        // Drafts are not public.
        $this->get('/blog')->assertOk()->assertDontSee('Natural vs CVD Lab-Grown Diamonds');
    }
}
