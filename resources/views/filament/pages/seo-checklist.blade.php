<x-filament-panels::page>
    @php $site = $this->siteChecks(); $rows = $this->rows(); @endphp

    <x-filament::section heading="Whole site">
        <ul class="space-y-2 text-sm text-gray-700">
            <li>
                <span class="font-medium text-gray-950">robots.txt:</span>
                @if ($site['indexing'])
                    search engines are allowed (admin, previews and staff files are excluded).
                @else
                    <span class="text-warning-700">all search engines are blocked in this environment.</span> This is intended for local/staging; the live site allows them.
                @endif
                <a href="{{ $site['robots_url'] }}" target="_blank" class="text-primary-600 underline">View</a>
            </li>
            <li>
                <span class="font-medium text-gray-950">sitemap.xml:</span> lists {{ $site['sitemap_count'] }} public address(es).
                <a href="{{ $site['sitemap_url'] }}" target="_blank" class="text-primary-600 underline">View</a>
            </li>
        </ul>
    </x-filament::section>

    <div class="flex gap-2">
        <x-filament::button size="sm" :color="$filter === 'all' ? 'primary' : 'gray'" wire:click="$set('filter', 'all')">Everything</x-filament::button>
        <x-filament::button size="sm" :color="$filter === 'attention' ? 'primary' : 'gray'" wire:click="$set('filter', 'attention')">Needs attention</x-filament::button>
    </div>

    <div class="space-y-3">
        @forelse ($rows as $row)
            <details class="rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5" @if ($row['summary']['problems']) open @endif>
                <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-5 py-4 [&::-webkit-details-marker]:hidden">
                    <span>
                        <span class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $row['type'] }}</span>
                        <span class="block font-semibold text-gray-950">{{ $row['title'] }}</span>
                    </span>
                    <span class="flex items-center gap-2 text-sm">
                        <span class="font-semibold text-gray-950">{{ $row['summary']['passed'] }}/{{ $row['summary']['total'] }} passed</span>
                        @if ($row['summary']['problems'])<x-filament::badge color="danger">{{ $row['summary']['problems'] }} problem{{ $row['summary']['problems'] > 1 ? 's' : '' }}</x-filament::badge>@endif
                        @if ($row['summary']['warnings'])<x-filament::badge color="warning">{{ $row['summary']['warnings'] }} to improve</x-filament::badge>@endif
                    </span>
                </summary>
                <div class="border-t border-gray-100 px-5 pb-4 pt-2">
                    @include('filament.seo.checks', ['checks' => $row['checks']])
                    <div class="mt-3 flex gap-4 text-sm">
                        <a href="{{ $row['edit'] }}" class="font-medium text-primary-600 underline">Edit</a>
                        @if ($row['url'])<a href="{{ $row['url'] }}" target="_blank" class="text-primary-600 underline">View on site</a>@endif
                    </div>
                </div>
            </details>
        @empty
            <p class="text-sm text-gray-600">Nothing needs attention.</p>
        @endforelse
    </div>
</x-filament-panels::page>
