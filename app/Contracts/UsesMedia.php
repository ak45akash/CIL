<?php

namespace App\Contracts;

/**
 * Implemented by any model that references media (blog posts, certificates,
 * videography items, pages). Paired with the TracksMediaUsage trait, which
 * keeps the media_usages table in sync so the library can warn before
 * replacing or deleting a file that is in use.
 */
interface UsesMedia
{
    /** @return array<string, list<int>|int|null> field name => media file id(s) */
    public function mediaReferences(): array;

    /** Is this record currently visible to the public (published)? */
    public function isPubliclyVisible(): bool;

    /** Human label for usage lists, e.g. "Blog post: Choosing a diamond". */
    public function mediaUsageLabel(): string;

    /** Admin URL to the referencing record, if any. */
    public function mediaUsageUrl(): ?string;
}
