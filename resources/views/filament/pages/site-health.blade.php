<x-filament-panels::page>
    @php
        $groups = $this->results();
        $style = [
            'ok' => ['OK', 'success'],
            'warning' => ['Warning', 'warning'],
            'problem' => ['Problem', 'danger'],
            'unknown' => ['Not configured', 'gray'],
        ];
    @endphp
    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($groups as $group => $results)
            <x-filament::section :heading="$group">
                <ul class="divide-y divide-gray-100 dark:divide-white/10">
                    @foreach ($results as $result)
                        <li class="flex items-start justify-between gap-4 py-2.5 text-sm">
                            <span>
                                <span class="font-medium text-gray-950 dark:text-white">{{ $result->label }}</span>
                                <span class="block text-gray-600 dark:text-gray-400">{{ $result->message }}</span>
                            </span>
                            <x-filament::badge :color="$style[$result->status][1]" class="shrink-0">{{ $style[$result->status][0] }}</x-filament::badge>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endforeach
    </div>

    @php $report = $this->packageReport(); @endphp
    <x-filament::section
        heading="Package updates & security"
        :description="$report
            ? 'Last checked '.$report->checked_at->format('d M Y, g:i A').' IST. Checks run at 8:00 AM and 8:00 PM. Nothing is updated automatically; an email is sent only if a security issue affects an installed version.'
            : 'No check has run yet. Checks run at 8:00 AM and 8:00 PM IST.'"
    >
        @if ($report?->status === 'failed')
            <p class="mb-4 text-sm text-amber-600 dark:text-amber-400">
                The last check could not reach Packagist, so the list below is from the previous successful check.
            </p>
        @endif
        @if ($report && $report->packages)
            @php
                $issueCount = collect($report->packages)->sum(fn ($p) => count($p['advisories'] ?? []));
                $updateCount = collect($report->packages)->where('update_available', true)->count();
            @endphp
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                {{ count($report->packages) }} packages ·
                {{ $updateCount }} {{ $updateCount === 1 ? 'update' : 'updates' }} available ·
                @if ($issueCount > 0)
                    <span class="font-semibold text-red-600 dark:text-red-400">{{ $issueCount }} security {{ $issueCount === 1 ? 'issue' : 'issues' }}</span>
                @else
                    no security issues
                @endif
            </p>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 text-gray-500 dark:border-white/10 dark:text-gray-400">
                            <th class="py-2 pr-4 font-medium">Package</th>
                            <th class="py-2 pr-4 font-medium">Installed</th>
                            <th class="py-2 pr-4 font-medium">Latest</th>
                            <th class="py-2 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                        @foreach ($report->packages as $package)
                            <tr>
                                <td class="py-2 pr-4 font-medium text-gray-950 dark:text-white">
                                    {{ $package['name'] }}
                                    @if ($package['direct'] ?? false)
                                        <span class="text-xs text-gray-500 dark:text-gray-400">(direct)</span>
                                    @endif
                                    @foreach ($package['advisories'] ?? [] as $advisory)
                                        <span class="block text-xs font-normal text-red-600 dark:text-red-400">
                                            Security{{ !empty($advisory['severity']) ? ' ('.ucfirst($advisory['severity']).')' : '' }}: {{ $advisory['title'] }}
                                            @if (!empty($advisory['link']))
                                                <a href="{{ $advisory['link'] }}" target="_blank" rel="noopener" class="underline">Details</a>
                                            @endif
                                        </span>
                                    @endforeach
                                </td>
                                <td class="py-2 pr-4 text-gray-600 dark:text-gray-400">{{ $package['current'] }}</td>
                                <td class="py-2 pr-4 text-gray-600 dark:text-gray-400">{{ $package['latest'] ?? '—' }}</td>
                                <td class="py-2">
                                    @if (!empty($package['advisories']))
                                        <x-filament::badge color="danger">Security issue</x-filament::badge>
                                    @elseif ($package['update_available'] ?? false)
                                        <x-filament::badge color="warning">Update available</x-filament::badge>
                                    @else
                                        <x-filament::badge color="success">Up to date</x-filament::badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
