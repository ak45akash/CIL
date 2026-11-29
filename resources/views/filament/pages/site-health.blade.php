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
</x-filament-panels::page>
