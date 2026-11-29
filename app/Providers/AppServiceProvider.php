<?php

namespace App\Providers;

use App\Enums\MediaKind;
use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\Blog\BlogTag;
use App\Models\Media\MediaFile;
use App\Policies\ActivityPolicy;
use App\Policies\BlogPostPolicy;
use App\Policies\BlogTaxonomyPolicy;
use App\Policies\MediaFilePolicy;
use App\Policies\RolePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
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
