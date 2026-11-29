<?php

namespace Tests\Fixtures;

use App\Contracts\UsesMedia;
use App\Models\Concerns\TracksMediaUsage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stand-in for blog posts/certificates until those modules exist. */
class TestArticle extends Model implements UsesMedia
{
    use TracksMediaUsage;

    protected $table = 'test_articles';

    protected $guarded = [];

    protected $casts = ['gallery' => 'array', 'published' => 'boolean'];

    public static function createTable(): void
    {
        Schema::create('test_articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('featured_media_id')->nullable();
            $table->json('gallery')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
    }

    public function mediaReferences(): array
    {
        return ['featured_image' => $this->featured_media_id, 'gallery' => $this->gallery ?? []];
    }

    public function isPubliclyVisible(): bool
    {
        return $this->published;
    }

    public function mediaUsageLabel(): string
    {
        return "Article: {$this->title}";
    }

    public function mediaUsageUrl(): ?string
    {
        return null;
    }
}
