<?php

namespace App\Filament\Widgets;

use App\Enums\BlogPostState;
use App\Models\Blog\BlogPost;
use App\Models\Media\MediaFile;
use App\Models\Site\Enquiry;
use App\Models\Site\SitePage;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

/** Real counts only, each shown to staff allowed to see that area. */
class ContentStats extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && collect(['certificates.view', 'videography.view', 'blog.view', 'media.view', 'pages.view', 'enquiries.view', 'staff.view', 'leads.view'])->contains(fn ($p) => $user->can($p));
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $stats = [];

        if ($user->can('certificates.view')) {
            $published = \App\Models\Certificates\Certificate::published()->count();
            $drafts = \App\Models\Certificates\Certificate::where('status', 'draft')->count();
            $stats[] = Stat::make('Published certificates', number_format($published))
                ->description(number_format($drafts).' draft(s)')
                ->url(\App\Filament\Resources\Certificates\CertificateResource::getUrl());
        }

        if ($user->can('videography.view')) {
            $published = \App\Models\Videography\VideographyItem::published()->count();
            $drafts = \App\Models\Videography\VideographyItem::where('status', 'draft')->count();
            $stats[] = Stat::make('Published videos', number_format($published))
                ->description(number_format($drafts).' draft(s)')
                ->url(\App\Filament\Resources\VideographyItems\VideographyItemResource::getUrl());
        }

        if ($user->can('blog.view')) {
            $published = BlogPost::inState(BlogPostState::Published)->count();
            $drafts = BlogPost::inState(BlogPostState::Draft)->count();
            $scheduled = BlogPost::inState(BlogPostState::Scheduled)->count();
            $stats[] = Stat::make('Published blog posts', $published)
                ->description("{$drafts} draft(s), {$scheduled} scheduled")
                ->url(\App\Filament\Resources\BlogPosts\BlogPostResource::getUrl());
        }

        if ($user->can('media.view')) {
            $stats[] = Stat::make('Media files', MediaFile::count())
                ->description(Number::fileSize((int) MediaFile::sum('size_bytes'), precision: 1).' of originals')
                ->url(\App\Filament\Resources\MediaFiles\MediaFileResource::getUrl());
        }

        if ($user->can('pages.view')) {
            $drafts = SitePage::whereNotNull('draft')->count();
            $stats[] = Stat::make('Website pages', SitePage::count())
                ->description($drafts ? "{$drafts} with unpublished changes" : 'All published')
                ->color($drafts ? 'warning' : 'success')
                ->url(\App\Filament\Resources\SitePages\SitePageResource::getUrl());
        }

        if ($user->can('enquiries.view')) {
            $new = Enquiry::where('status', 'new')->count();
            $stats[] = Stat::make('New enquiries', $new)
                ->description(Enquiry::where('created_at', '>=', now()->subDays(30))->count().' in the last 30 days')
                ->color($new ? 'warning' : 'gray')
                ->url(\App\Filament\Resources\Enquiries\EnquiryResource::getUrl());
        }

        if ($user->can('leads.view')) {
            $due = \App\Models\Crm\LeadFirmState::where('status', \App\Enums\LeadStatus::FollowUp->value)
                ->where('follow_up_at', '<=', now())->count();
            $stats[] = Stat::make('Leads', \App\Models\Crm\Lead::count())
                ->description($due ? "{$due} follow-up(s) due" : 'No follow-ups due')
                ->color($due ? 'warning' : 'gray')
                ->url(\App\Filament\Resources\Leads\LeadResource::getUrl());
        }

        if ($user->can('staff.view')) {
            $stats[] = Stat::make('Active staff', User::where('is_active', true)->count())
                ->description(User::where('is_active', false)->count().' deactivated')
                ->url(\App\Filament\Resources\Users\UserResource::getUrl());
        }

        return $stats;
    }
}
