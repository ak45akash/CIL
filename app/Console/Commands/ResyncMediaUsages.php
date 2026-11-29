<?php

namespace App\Console\Commands;

use App\Models\Blog\BlogPost;
use App\Models\Certificates\Certificate;
use App\Models\Site\SitePage;
use App\Models\Videography\VideographyItem;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('media:resync-usages')]
#[Description('Rebuild the "where is this file used" records for all content (safe to run any time)')]
class ResyncMediaUsages extends Command
{
    public function handle(): int
    {
        foreach ([SitePage::class, BlogPost::class, Certificate::class, VideographyItem::class] as $model) {
            $count = 0;
            $query = in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($model), true) ? $model::withTrashed() : $model::query();

            $query->chunkById(200, function ($records) use (&$count) {
                foreach ($records as $record) {
                    $record->syncMediaUsages();
                    $count++;
                }
            });

            $this->line(class_basename($model).": {$count} checked");
        }

        $this->info('Media usage records rebuilt.');

        return self::SUCCESS;
    }
}
