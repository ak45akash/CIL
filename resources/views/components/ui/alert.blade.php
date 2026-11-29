@props(['tone' => 'info', 'title' => null]) {{-- info | success | warning | danger --}}
<div role="{{ in_array($tone, ['danger', 'warning']) ? 'alert' : 'status' }}" {{ $attributes->class([
    'rounded-sm border-l-2 px-4 py-3 text-sm',
    match ($tone) {
        'success' => 'border-success bg-success-soft text-success',
        'warning' => 'border-warning bg-warning-soft text-warning',
        'danger' => 'border-danger bg-danger-soft text-danger',
        default => 'border-gold bg-ivory text-charcoal',
    },
]) }}>
    @if ($title)<p class="font-semibold">{{ $title }}</p>@endif
    <div @class(['mt-1' => $title])>{{ $slot }}</div>
</div>
