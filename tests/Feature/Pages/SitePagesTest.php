<?php

namespace Tests\Feature\Pages;

use App\Actions\Pages\SitePageEditor;
use App\Enums\StaffRole;
use App\Filament\Resources\SitePages\Pages\EditSitePage;
use App\Models\Site\SitePage;
use App\Support\Pages\PageSections;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\Feature\Media\MediaTestCase;

class SitePagesTest extends MediaTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SitePagesSeeder::class);
    }

    public function test_all_pages_render_with_metadata(): void
    {
        foreach (['/' => 'Core to Your Diamond, Gemstones', '/about' => 'About CIL India', '/reports-and-certifications' => 'Diamond, Gemstone & Jewellery Certification', '/videography' => 'GemView & JewelView', '/contact' => 'Quick Service Request'] as $path => $heading) {
            $this->get($path)->assertOk()->assertSee($heading)->assertSee('<link rel="canonical" href="'.url($path === '/' ? '' : $path), false);
        }

        $this->get('/')->assertSee('"@type":"Organization"', false)->assertSee('"@context":"https://schema.org"', false);
        $this->get('/about')->assertSee('North India&#039;s First CVD Identification Lab', false);
    }

    public function test_seeder_never_overwrites_staff_edits(): void
    {
        SitePage::findByKey('about')->forceFill(['hero_title' => 'Edited by CIL'])->save();
        $this->seed(SitePagesSeeder::class);

        $this->assertSame('Edited by CIL', SitePage::findByKey('about')->hero_title);
        $this->assertSame(5, SitePage::count());
    }

    public function test_drafts_stay_hidden_until_published(): void
    {
        $page = SitePage::findByKey('about');
        $editor = app(SitePageEditor::class);
        $contentEditor = $this->staff(StaffRole::ContentEditor);

        $editor->saveDraft($contentEditor, $page, [...$page->editableContent(), 'hero_title' => 'New about heading']);
        $this->assertTrue($page->fresh()->hasDraft());
        $this->get('/about')->assertDontSee('New about heading');

        $preview = URL::temporarySignedRoute('pages.preview', now()->addHour(), ['page' => 'about']);
        $this->actingAs($contentEditor)->get($preview)->assertOk()->assertSee('New about heading')->assertSee('Preview of unpublished changes');

        $editor->publish($contentEditor, $page->fresh());
        auth()->logout();
        $this->get('/about')->assertSee('New about heading');
        $this->assertFalse($page->fresh()->hasDraft());
        $this->assertDatabaseHas('activity_log', ['log_name' => 'pages', 'event' => 'published']);
    }

    public function test_saving_unchanged_content_creates_no_draft_and_discard_restores(): void
    {
        $page = SitePage::findByKey('videography');
        $editor = app(SitePageEditor::class);

        $editor->saveDraft($this->admin, $page, $page->editableContent());
        $this->assertFalse($page->fresh()->hasDraft());

        $editor->saveDraft($this->admin, $page, [...$page->editableContent(), 'title' => 'Changed']);
        $editor->discardDraft($this->admin, $page->fresh());
        $this->assertFalse($page->fresh()->hasDraft());
        $this->assertSame('Videography', $page->fresh()->title);
    }

    public function test_permissions(): void
    {
        $page = SitePage::findByKey('home');

        $this->actingAs($this->staff(StaffRole::ContentEditor))->get("/admin/pages/{$page->id}/edit")->assertOk();
        $this->actingAs($this->staff(StaffRole::Auditor))->get("/admin/pages/{$page->id}/edit")->assertOk()->assertDontSee('Save draft');
        $this->actingAs($this->staff(StaffRole::BlogEditor))->get('/admin/pages')->assertForbidden();

        $preview = URL::temporarySignedRoute('pages.preview', now()->addHour(), ['page' => 'home']);
        $this->actingAs($this->staff(StaffRole::BlogEditor))->get($preview)->assertForbidden();

        $writer = $this->staff(StaffRole::Auditor);
        $writer->givePermissionTo('pages.update');
        app(SitePageEditor::class)->saveDraft($writer, $page, [...$page->editableContent(), 'title' => 'Draft by writer']);

        $this->expectException(AuthorizationException::class);
        app(SitePageEditor::class)->publish($writer, $page->fresh());
    }

    public function test_admin_edit_saves_a_draft_and_publish_action_makes_it_live(): void
    {
        $page = SitePage::findByKey('contact');
        $this->actingAs($this->staff(StaffRole::ContentEditor));

        Livewire::test(EditSitePage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['hero_title' => 'Talk to CIL'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Quick Service Request', $page->fresh()->hero_title, 'live page unchanged');
        $this->assertSame('Talk to CIL', $page->fresh()->draft['hero_title']);

        Livewire::test(EditSitePage::class, ['record' => $page->getRouteKey()])
            ->callAction('publish')
            ->assertNotified('Page published');

        $this->assertSame('Talk to CIL', $page->fresh()->hero_title);
    }

    public function test_media_in_sections_and_drafts_is_tracked(): void
    {
        $video = $this->upload($this->png(800, 600));
        $page = SitePage::findByKey('videography');
        $sections = $page->sections;
        $mediaIndex = collect($sections)->search(fn ($section) => ($section['type'] ?? null) === 'media_text');
        $this->assertNotFalse($mediaIndex, 'videography page has a media section');
        $sections[$mediaIndex]['data']['media_id'] = $video->id;

        app(SitePageEditor::class)->saveDraft($this->admin, $page, [...$page->editableContent(), 'sections' => $sections]);

        $this->assertTrue($video->isInUse(), 'media referenced only by a draft is still protected');
        $this->assertSame('Website page: Videography', $video->usageReport()->first()['label']);
    }

    public function test_sample_documents_are_labelled_and_only_public_files_show(): void
    {
        $public = $this->upload($this->pdf('one'), 'sample-report.pdf', attributes: ['is_public' => true]);
        $private = $this->upload($this->pdf('two'), 'real-report.pdf');
        $page = SitePage::findByKey('reports');

        $page->forceFill(['sections' => [['type' => 'sample_documents', 'data' => [
            'heading' => 'Sample reports',
            'items' => [
                ['title' => 'Diamond report sample', 'media_id' => $public->id],
                ['title' => 'Private one', 'media_id' => $private->id],
            ],
        ]]]])->save();

        $this->get('/reports-and-certifications')
            ->assertSee('Diamond report sample')
            ->assertSee('>Sample<', false)
            ->assertSee($public->uuid)
            ->assertDontSee('Private one')
            ->assertDontSee($private->uuid);
    }

    public function test_unsafe_links_are_rejected_and_never_rendered(): void
    {
        $this->assertTrue(PageSections::isSafeLink('/contact'));
        $this->assertTrue(PageSections::isSafeLink('https://example.org'));
        $this->assertTrue(PageSections::isSafeLink('mailto:a@b.co'));
        $this->assertFalse(PageSections::isSafeLink('javascript:alert(1)'));
        $this->assertFalse(PageSections::isSafeLink('//evil.example'));
        $this->assertFalse(PageSections::isSafeLink('data:text/html,hi'));

        SitePage::findByKey('about')->forceFill(['sections' => [['type' => 'cta', 'data' => [
            'heading' => 'Click', 'button_label' => 'Go', 'button_url' => 'javascript:alert(1)',
        ]]]])->save();

        $this->get('/about')->assertOk()->assertDontSee('javascript:', false);
    }

    public function test_search_box_is_hidden_in_production_until_enabled(): void
    {
        $this->get('/')->assertSee('id="hero-search-code"', false);

        $this->app['env'] = 'production';
        $this->get('/')->assertDontSee('id="hero-search-code"', false)->assertDontSee('Report Verification')->assertDontSee('Certificate Verification');
    }
}
