{{-- @var list<\App\Support\Seo\SeoCheck> $checks --}}
@php
    $icon = ['pass' => '✓', 'warn' => '!', 'fail' => '✕', 'info' => 'i'];
    $tone = [
        'pass' => 'bg-success-50 text-success-700 ring-success-600/20',
        'warn' => 'bg-warning-50 text-warning-700 ring-warning-600/20',
        'fail' => 'bg-danger-50 text-danger-700 ring-danger-600/20',
        'info' => 'bg-gray-50 text-gray-600 ring-gray-500/20',
    ];
@endphp
<ul class="divide-y divide-gray-100">
    @foreach ($checks as $check)
        <li class="flex gap-3 py-2.5 text-sm">
            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full text-xs font-bold ring-1 {{ $tone[$check->status] }}"
                  aria-label="{{ ['pass' => 'Passed', 'warn' => 'Warning', 'fail' => 'Problem', 'info' => 'Note'][$check->status] }}">{{ $icon[$check->status] }}</span>
            <span>
                <span class="font-medium text-gray-950">{{ $check->label }}</span>
                <span class="block text-gray-600">{{ $check->message }}</span>
            </span>
        </li>
    @endforeach
</ul>
