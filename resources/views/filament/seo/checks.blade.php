{{-- @var list<\App\Support\Seo\SeoCheck> $checks --}}
@php
    $icon = ['pass' => '✓', 'warn' => '!', 'fail' => '✕', 'info' => 'i'];
    $tone = [
        'pass' => 'bg-success-50 dark:bg-success-400/10 text-success-700 dark:text-success-400 ring-success-600/20 dark:ring-success-400/30',
        'warn' => 'bg-warning-50 dark:bg-warning-400/10 text-warning-700 dark:text-warning-400 ring-warning-600/20 dark:ring-warning-400/30',
        'fail' => 'bg-danger-50 dark:bg-danger-400/10 text-danger-700 dark:text-danger-400 ring-danger-600/20 dark:ring-danger-400/30',
        'info' => 'bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-gray-400 ring-gray-500/20 dark:ring-white/10',
    ];
@endphp
<ul class="divide-y divide-gray-100 dark:divide-white/10">
    @foreach ($checks as $check)
        <li class="flex gap-3 py-2.5 text-sm">
            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full text-xs font-bold ring-1 {{ $tone[$check->status] }}"
                  aria-label="{{ ['pass' => 'Passed', 'warn' => 'Warning', 'fail' => 'Problem', 'info' => 'Note'][$check->status] }}">{{ $icon[$check->status] }}</span>
            <span>
                <span class="font-medium text-gray-950 dark:text-white">{{ $check->label }}</span>
                <span class="block text-gray-600 dark:text-gray-400">{{ $check->message }}</span>
            </span>
        </li>
    @endforeach
</ul>
