<x-filament-panels::page>
    @php
        $stats = $this->stats();
        $statusCounts = $stats->statusCountsByFirm();
        $converted = $stats->convertedThisWeekByFirm();
        $overdue = $stats->overdueFollowUps();
        $today = $stats->todaysFollowUps();
        $upcoming = $stats->upcomingFollowUps();
    @endphp

    {{-- Headline numbers --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Total leads', $stats->totalLeads(), 'gray'],
            ['Overdue follow-ups', $overdue->count(), $overdue->isNotEmpty() ? 'danger' : 'gray'],
            ['Follow-ups today', $today->count(), $today->isNotEmpty() ? 'warning' : 'gray'],
            ['Converted this week', array_sum($converted), 'success'],
        ] as [$label, $value, $color])
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $label }}</p>
                <p class="mt-1 text-3xl font-bold text-gray-950 dark:text-white">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    {{-- Both sub-firms side by side --}}
    <div class="grid gap-6 lg:grid-cols-2">
        @foreach (\App\Enums\SubFirm::cases() as $firm)
            <x-filament::section :heading="$firm->label()">
                <ul class="divide-y divide-gray-100 dark:divide-white/10">
                    @foreach (\App\Enums\LeadStatus::cases() as $status)
                        <li class="flex items-center justify-between gap-4 py-2.5 text-sm">
                            <x-filament::badge :color="$status->color()">{{ $status->label() }}</x-filament::badge>
                            <span class="font-bold text-gray-950 dark:text-white">{{ $statusCounts[$firm->value][$status->value] }}</span>
                        </li>
                    @endforeach
                    <li class="flex items-center justify-between gap-4 py-2.5 text-sm">
                        <span class="text-gray-600 dark:text-gray-400">Converted this week</span>
                        <span class="font-bold text-gray-950 dark:text-white">{{ $converted[$firm->value] }}</span>
                    </li>
                </ul>
            </x-filament::section>
        @endforeach
    </div>

    {{-- Follow-up list: overdue, today, coming up --}}
    <x-filament::section heading="Follow-ups" description="Overdue first, then today, then the next 7 days. Nothing should be missed.">
        @if ($overdue->isEmpty() && $today->isEmpty() && $upcoming->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">No follow-ups due. Set a follow-up date on a lead and it will appear here.</p>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-white/10">
                @foreach ([['Overdue', $overdue, 'danger'], ['Today', $today, 'warning'], ['Coming up', $upcoming, 'gray']] as [$label, $items, $color])
                    @foreach ($items as $item)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <span>
                                <a href="{{ $this->leadEditUrl($item->lead_id, $item->firm->value) }}" class="font-bold text-gray-950 underline decoration-amber-500 decoration-2 underline-offset-2 dark:text-white">
                                    {{ $item->lead->firm_name }}
                                </a>
                                <span class="block text-gray-600 dark:text-gray-400">
                                    {{ $item->lead->phone }}@if ($item->lead->city) · {{ $item->lead->city }}@endif
                                    @if ($item->lead->assignee) · Assigned to {{ $item->lead->assignee->name }}@endif
                                </span>
                            </span>
                            <span class="flex items-center gap-2">
                                <x-filament::badge color="primary">{{ $item->firm->label() }}</x-filament::badge>
                                <x-filament::badge :color="$color">{{ $label }} · {{ $item->follow_up_at->format('d M, h:i A') }}</x-filament::badge>
                                <a href="{{ $item->lead->whatsappUrl() }}" target="_blank" rel="noopener" class="font-semibold text-green-700 underline underline-offset-2 dark:text-green-400">WhatsApp</a>
                            </span>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        @endif
    </x-filament::section>

    {{-- Upcoming calls & meetings and due tasks --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <x-filament::section heading="Upcoming calls & meetings">
            @if ($stats->upcomingCallsMeetings()->isEmpty())
                <p class="text-sm text-gray-600 dark:text-gray-400">Nothing scheduled. Add a call or meeting from Calls &amp; Meetings.</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-white/10">
                    @foreach ($stats->upcomingCallsMeetings() as $item)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <span>
                                <a href="{{ $this->leadEditUrl($item->lead_id, $item->firm->value) }}" class="font-bold text-gray-950 underline decoration-amber-500 decoration-2 underline-offset-2 dark:text-white">{{ $item->lead?->firm_name }}</a>
                                <span class="block text-gray-600 dark:text-gray-400">{{ ucfirst($item->type) }} · {{ $item->scheduled_at->format('d M, h:i A') }}@if ($item->assignee) · {{ $item->assignee->name }}@endif</span>
                            </span>
                            <x-filament::badge color="primary">{{ $item->firm->label() }}</x-filament::badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>

        <x-filament::section heading="Tasks due today / overdue">
            @if ($stats->dueTasks()->isEmpty())
                <p class="text-sm text-gray-600 dark:text-gray-400">No tasks due. Add one from Tasks.</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-white/10">
                    @foreach ($stats->dueTasks() as $task)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <span>
                                <span class="font-bold text-gray-950 dark:text-white">{{ $task->title }}</span>
                                <span class="block text-gray-600 dark:text-gray-400">{{ $task->due_at->format('d M, h:i A') }}@if ($task->lead) · {{ $task->lead->firm_name }}@endif@if ($task->assignee) · {{ $task->assignee->name }}@endif</span>
                            </span>
                            @if ($task->firm)
                                <x-filament::badge color="primary">{{ $task->firm->label() }}</x-filament::badge>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Top cities --}}
        <x-filament::section heading="Top cities">
            @if ($stats->topCities()->isEmpty())
                <p class="text-sm text-gray-600 dark:text-gray-400">No city data yet.</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-white/10">
                    @foreach ($stats->topCities() as $row)
                        <li class="flex items-center justify-between gap-4 py-2.5 text-sm">
                            <span class="font-medium text-gray-950 dark:text-white">{{ $row->city }}</span>
                            <span class="font-bold text-gray-950 dark:text-white">{{ $row->total }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>

        {{-- Report: firm + status + city --}}
        <x-filament::section heading="Report — firm, status, city" description="Use Download report (Excel) above to save this as a file.">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-gray-600 dark:text-gray-400">
                            <th class="py-2 pr-3 font-medium">Sub-firm</th>
                            <th class="py-2 pr-3 font-medium">Status</th>
                            <th class="py-2 pr-3 font-medium">City</th>
                            <th class="py-2 text-right font-medium">Leads</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                        @foreach ($stats->reportRows() as $row)
                            <tr>
                                <td class="py-2 pr-3 font-medium text-gray-950 dark:text-white">{{ $row['firm'] }}</td>
                                <td class="py-2 pr-3 text-gray-700 dark:text-gray-300">{{ $row['status'] }}</td>
                                <td class="py-2 pr-3 text-gray-700 dark:text-gray-300">{{ $row['city'] }}</td>
                                <td class="py-2 text-right font-bold text-gray-950 dark:text-white">{{ $row['total'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
