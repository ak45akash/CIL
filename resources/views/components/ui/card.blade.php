@props(['tone' => 'light']) {{-- light | ivory | dark --}}
<div {{ $attributes->class([
    'rounded-sm border p-6 sm:p-8',
    match ($tone) {
        'ivory' => 'border-line bg-ivory',
        'dark' => 'surface-dark border-paper/10 bg-charcoal text-muted-on-dark',
        default => 'border-line bg-paper',
    },
]) }}>{{ $slot }}</div>
