<?php

namespace App\Actions\Pages;

use App\Models\Site\SitePage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/** Draft → publish workflow for website pages. */
class SitePageEditor
{
    public function saveDraft(User $actor, SitePage $page, array $content): SitePage
    {
        if ($actor->cannot('update', $page)) {
            throw new AuthorizationException;
        }

        $content = array_intersect_key($content, array_flip(SitePage::EDITABLE));

        // A draft identical to the live page is no draft at all.
        $isUnchanged = $this->normalise($content) === $this->normalise(array_intersect_key($page->liveContent(), $content));

        $page->forceFill([
            'draft' => $isUnchanged ? null : $content,
            'draft_updated_at' => $isUnchanged ? null : now(),
            'draft_updated_by' => $isUnchanged ? null : $actor->id,
        ])->save();

        if (! $isUnchanged) {
            activity('pages')->performedOn($page)->causedBy($actor)->event('draft_saved')->log("Draft saved: {$page->title}");
        }

        return $page;
    }

    public function publish(User $actor, SitePage $page): SitePage
    {
        if ($actor->cannot('publish', $page)) {
            throw new AuthorizationException('You do not have permission to publish page changes.');
        }

        if (! $page->hasDraft()) {
            return $page;
        }

        return DB::transaction(function () use ($actor, $page) {
            $page->forceFill([
                ...array_intersect_key($page->draft, array_flip(SitePage::EDITABLE)),
                'draft' => null,
                'draft_updated_at' => null,
                'draft_updated_by' => null,
                'published_at' => now(),
                'published_by' => $actor->id,
            ])->save();

            activity('pages')->performedOn($page)->causedBy($actor)->event('published')->log("Changes published: {$page->title}");

            return $page;
        });
    }

    public function discardDraft(User $actor, SitePage $page): SitePage
    {
        if ($actor->cannot('update', $page)) {
            throw new AuthorizationException;
        }

        $page->forceFill(['draft' => null, 'draft_updated_at' => null, 'draft_updated_by' => null])->save();
        activity('pages')->performedOn($page)->causedBy($actor)->event('draft_discarded')->log("Draft discarded: {$page->title}");

        return $page;
    }

    private function normalise(array $content): string
    {
        ksort($content);

        return json_encode(array_map(fn ($v) => is_numeric($v) ? (string) $v : $v, $content));
    }
}
