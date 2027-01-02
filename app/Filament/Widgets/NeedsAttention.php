<?php

namespace App\Filament\Widgets;

use App\Enums\BlogPostState;
use App\Filament\Pages\SiteHealthPage;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\MediaFiles\MediaFileResource;
use App\Filament\Resources\SitePages\SitePageResource;
use App\Models\Blog\BlogPost;
use App\Models\Media\MediaFile;
use App\Models\Site\Enquiry;
use App\Models\Site\SitePage;
use App\Support\Health\HealthChecks;
use Filament\Widgets\Widget;

/** Drafts, failures and messages waiting for someone, limited to what the user can act on. */
class NeedsAttention extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.needs-attention';

    protected int|string|array $columnSpan = 1;

    /** @return list<array{label: string, detail: ?string, url: string, tone: string}> */
    public function items(): array
    {
        $user = auth()->user();
        $items = [];

        if ($user->can('pages.view')) {
            foreach (SitePage::whereNotNull('draft')->get() as $page) {
                $items[] = ['label' => "Unpublished changes: {$page->title}", 'detail' => 'Saved '.$page->draft_updated_at?->diffForHumans(), 'url' => SitePageResource::getUrl('edit', ['record' => $page]), 'tone' => 'warning'];
            }
        }

        if ($user->can('certificates.view') && ($drafts = \App\Models\Certificates\Certificate::where('status', 'draft')->count())) {
            $items[] = ['label' => "{$drafts} draft certificate(s) not yet published", 'detail' => null, 'url' => \App\Filament\Resources\Certificates\CertificateResource::getUrl(), 'tone' => 'gray'];
        }

        if ($user->can('videography.view') && ($drafts = \App\Models\Videography\VideographyItem::where('status', 'draft')->count())) {
            $items[] = ['label' => "{$drafts} draft video(s) not yet published", 'detail' => null, 'url' => \App\Filament\Resources\VideographyItems\VideographyItemResource::getUrl(), 'tone' => 'gray'];
        }

        // Deletion requests wait for someone who may really delete.
        if ($user->can('certificates.delete') && ($requested = \App\Models\Certificates\Certificate::whereNotNull('deletion_requested_at')->count())) {
            $items[] = ['label' => "{$requested} certificate(s) waiting for deletion review", 'detail' => 'Unpublished by a manager; delete or publish again', 'url' => \App\Filament\Resources\Certificates\CertificateResource::getUrl('index', ['tableFilters' => ['deletion_requested' => ['isActive' => true]]]), 'tone' => 'danger'];
        }

        if ($user->can('videography.delete') && ($requested = \App\Models\Videography\VideographyItem::whereNotNull('deletion_requested_at')->count())) {
            $items[] = ['label' => "{$requested} video(s) waiting for deletion review", 'detail' => 'Unpublished by a manager; delete or publish again', 'url' => \App\Filament\Resources\VideographyItems\VideographyItemResource::getUrl('index', ['tableFilters' => ['deletion_requested' => ['isActive' => true]]]), 'tone' => 'danger'];
        }

        if ($user->can('blog.view')) {
            $drafts = BlogPost::inState(BlogPostState::Draft)->count();
            if ($drafts) {
                $items[] = ['label' => "{$drafts} blog draft(s)", 'detail' => null, 'url' => BlogPostResource::getUrl('index', ['tableFilters' => ['state' => ['value' => 'draft']]]), 'tone' => 'gray'];
            }
            foreach (BlogPost::inState(BlogPostState::Scheduled)->orderBy('published_at')->limit(3)->get() as $post) {
                $items[] = ['label' => "Scheduled: {$post->title}", 'detail' => 'Goes live '.$post->published_at->format('d M, H:i'), 'url' => BlogPostResource::getUrl('edit', ['record' => $post]), 'tone' => 'info'];
            }
        }

        if ($user->can('media.view') && ($failed = MediaFile::where('processing_status', 'failed')->count())) {
            $items[] = ['label' => "{$failed} media file(s) failed processing", 'detail' => 'Originals are safe', 'url' => MediaFileResource::getUrl('index', ['tableFilters' => ['processing_status' => ['value' => 'failed']]]), 'tone' => 'danger'];
        }

        if ($user->can('enquiries.view') && ($new = Enquiry::where('status', 'new')->count())) {
            $items[] = ['label' => "{$new} new enquiry(ies)", 'detail' => null, 'url' => EnquiryResource::getUrl(), 'tone' => 'warning'];
        }

        if ($user->can('leads.view') && ($due = \App\Models\Crm\LeadFirmState::where('status', \App\Enums\LeadStatus::FollowUp->value)->where('follow_up_at', '<=', now())->count())) {
            $items[] = ['label' => "{$due} lead follow-up(s) due", 'detail' => null, 'url' => \App\Filament\Resources\Leads\LeadResource::getUrl('index', ['tableFilters' => ['status' => ['value' => 'follow_up']]]), 'tone' => 'warning'];
        }

        if ($user->can('system.health')) {
            $summary = HealthChecks::summary(app(HealthChecks::class)->run());
            if ($summary['problem'] || $summary['warning']) {
                $items[] = ['label' => 'Website health: '.$summary['problem'].' problem(s), '.$summary['warning'].' warning(s)', 'detail' => null, 'url' => SiteHealthPage::getUrl(), 'tone' => $summary['problem'] ? 'danger' : 'warning'];
            }
        }

        return $items;
    }
}
