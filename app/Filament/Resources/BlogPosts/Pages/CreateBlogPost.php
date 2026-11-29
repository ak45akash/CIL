<?php

namespace App\Filament\Resources\BlogPosts\Pages;

use App\Enums\BlogPostStatus;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use Filament\Resources\Pages\CreateRecord;

/** New posts always start as drafts; publishing is a separate, permissioned step. */
class CreateBlogPost extends CreateRecord
{
    protected static string $resource = BlogPostResource::class;


    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $post = new (static::getModel())($data);
        $post->status = BlogPostStatus::Draft;
        $post->created_by = $post->updated_by = auth()->id();
        $post->author_id ??= auth()->id();
        $post->save();

        return $post;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Draft saved';
    }
}
