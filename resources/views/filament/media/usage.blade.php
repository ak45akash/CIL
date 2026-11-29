@php
    /** @var \App\Models\Media\MediaFile $record */
    $usage = $getRecord()->usageReport();
@endphp
@if ($usage->isEmpty())
    <p class="text-sm text-gray-600 dark:text-gray-400">Not used anywhere yet. It can be safely replaced or moved to the trash.</p>
@else
    @if ($usage->contains('published', true))
        <div class="mb-3 rounded-md bg-warning-50 dark:bg-warning-400/10 p-3 text-sm text-warning-700 dark:text-warning-400">
            Used in published content. Replacing it changes what visitors see immediately, and it cannot be deleted while in use.
        </div>
    @endif
    <ul class="divide-y divide-gray-100 dark:divide-white/10 text-sm">
        @foreach ($usage as $item)
            <li class="flex items-center justify-between gap-3 py-2">
                <span>
                    @if ($item['url'])<a href="{{ $item['url'] }}" class="font-medium text-primary-600 dark:text-primary-400 underline">{{ $item['label'] }}</a>@else{{ $item['label'] }}@endif
                    <span class="text-gray-500 dark:text-gray-400">· {{ str($item['field'])->headline() }}</span>
                </span>
                <x-filament::badge :color="$item['published'] ? 'success' : 'gray'">{{ $item['published'] ? 'Published' : 'Not public' }}</x-filament::badge>
            </li>
        @endforeach
    </ul>
@endif
