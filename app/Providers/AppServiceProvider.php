<?php

namespace App\Providers;

use App\Enums\MediaKind;
use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\Blog\BlogTag;
use App\Models\Certificates\Certificate;
use App\Models\Certificates\CertificateField;
use App\Models\Crm\CrmCallMeeting;
use App\Models\Crm\CrmTask;
use App\Models\Crm\Lead;
use App\Models\Crm\LeadComment;
use App\Models\Crm\LeadFirmState;
use App\Models\Crm\MessageTemplate;
use App\Models\Media\MediaFile;
use App\Models\Videography\VideographyField;
use App\Models\Videography\VideographyItem;
use App\Models\Site\Enquiry;
use App\Models\Site\SitePage;
use App\Policies\ActivityPolicy;
use App\Policies\BlogPostPolicy;
use App\Policies\BlogTaxonomyPolicy;
use App\Policies\CertificateFieldPolicy;
use App\Policies\CertificatePolicy;
use App\Policies\EnquiryPolicy;
use App\Policies\CrmCallMeetingPolicy;
use App\Policies\CrmTaskPolicy;
use App\Policies\LeadCommentPolicy;
use App\Policies\LeadFirmStatePolicy;
use App\Policies\LeadPolicy;
use App\Policies\MessageTemplatePolicy;
use App\Policies\MediaFilePolicy;
use App\Policies\SitePagePolicy;
use App\Policies\VideographyFieldPolicy;
use App\Policies\VideographyItemPolicy;
use App\Policies\RolePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Test-only fixture tables (e.g. a stand-in model that references media).
        if ($this->app->runningUnitTests()) {
            $this->loadMigrationsFrom(base_path('tests/Fixtures/migrations'));
        }

        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(MediaFile::class, MediaFilePolicy::class);
        Gate::policy(BlogPost::class, BlogPostPolicy::class);
        Gate::policy(BlogCategory::class, BlogTaxonomyPolicy::class);
        Gate::policy(BlogTag::class, BlogTaxonomyPolicy::class);
        Gate::policy(SitePage::class, SitePagePolicy::class);
        Gate::policy(Enquiry::class, EnquiryPolicy::class);
        Gate::policy(Certificate::class, CertificatePolicy::class);
        Gate::policy(CertificateField::class, CertificateFieldPolicy::class);
        Gate::policy(VideographyItem::class, VideographyItemPolicy::class);
        Gate::policy(VideographyField::class, VideographyFieldPolicy::class);
        Gate::policy(Lead::class, LeadPolicy::class);
        Gate::policy(LeadComment::class, LeadCommentPolicy::class);
        Gate::policy(CrmTask::class, CrmTaskPolicy::class);
        Gate::policy(CrmCallMeeting::class, CrmCallMeetingPolicy::class);
        Gate::policy(MessageTemplate::class, MessageTemplatePolicy::class);
        Gate::policy(LeadFirmState::class, LeadFirmStatePolicy::class);

        // Contact form: a few messages per visitor, plus a global ceiling against floods.
        // Public search/result pages: generous for people, slows down code guessing.
        RateLimiter::for('records', fn (Request $request) => [
            Limit::perMinute(30)->by('records:'.$request->ip()),
        ]);
        RateLimiter::for('record-files', fn (Request $request) => Limit::perMinute(600)->by('record-files:'.$request->ip()));

        // Public API: same record limit as the website search, more room for blog reads.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by('api:'.$request->ip()));
        RateLimiter::for('api-records', fn (Request $request) => Limit::perMinute(30)->by('api-records:'.$request->ip()));

        RateLimiter::for('contact', fn (Request $request) => [
            Limit::perMinutes(10, 5)->by('contact:'.$request->ip()),
            Limit::perHour(200)->by('contact:global'),
        ]);

        // Catch lazy-loading and silently discarded attributes during development.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        // Livewire's temporary upload limit must allow the largest permitted media file.
        config(['livewire.temporary_file_upload.rules' => [
            'required', 'file', 'max:'.(int) floor(max(array_map(fn (MediaKind $k) => $k->maxBytes(), MediaKind::cases())) / 1024),
        ]]);

        Password::defaults(fn () => Password::min(12)->letters()->numbers()
            ->when($this->app->isProduction(), fn (Password $rule) => $rule->uncompromised()));
    }
}
