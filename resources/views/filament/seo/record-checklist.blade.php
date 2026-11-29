@php
    $record = $getRecord();
    $checklist = app(\App\Support\Seo\SeoChecklist::class);
    $checks = $record instanceof \App\Models\Blog\BlogPost ? $checklist->forPost($record) : $checklist->forPage($record->hasDraft() ? $record->withDraftApplied() : $record);
    $summary = \App\Support\Seo\SeoChecklist::summary($checks);
@endphp
<p class="mb-2 text-sm text-gray-600 dark:text-gray-400">
    <span class="font-semibold text-gray-950 dark:text-white">{{ $summary['passed'] }} of {{ $summary['total'] }}</span> checks passed.
    Based on the last saved version{{ $record instanceof \App\Models\Site\SitePage && $record->hasDraft() ? ' (including the unpublished draft)' : '' }}. A checklist of good practice, not a prediction of Google rankings.
</p>
@include('filament.seo.checks', ['checks' => $checks])
