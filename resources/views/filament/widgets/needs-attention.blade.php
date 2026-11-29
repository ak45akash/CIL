<x-filament-widgets::widget>
    <x-filament::section heading="Needs attention">
        @php $items = $this->items(); @endphp
        @if ($items === [])
            <p class="text-sm text-gray-600 dark:text-gray-400">Nothing waiting. All caught up.</p>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-white/10">
                @foreach ($items as $item)
                    <li class="py-2.5">
                        <a href="{{ $item['url'] }}" class="flex items-center justify-between gap-3 text-sm hover:text-primary-600 dark:hover:text-primary-400">
                            <span>
                                <span class="font-medium text-gray-950 dark:text-white">{{ $item['label'] }}</span>
                                @if ($item['detail'])<span class="block text-xs text-gray-500 dark:text-gray-400">{{ $item['detail'] }}</span>@endif
                            </span>
                            <x-filament::badge :color="$item['tone']">{{ ['danger' => 'Act', 'warning' => 'Review', 'info' => 'Upcoming', 'gray' => 'Open'][$item['tone']] }}</x-filament::badge>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
