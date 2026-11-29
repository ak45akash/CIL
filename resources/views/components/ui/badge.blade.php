@props(['tone' => 'neutral']) {{-- neutral | gold | success | warning | danger | dark --}}
<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium',
    match ($tone) {
        'gold' => 'border-gold-highlight/60 bg-ivory text-gold-deep',
        'success' => 'border-success/20 bg-success-soft text-success',
        'warning' => 'border-warning/20 bg-warning-soft text-warning',
        'danger' => 'border-danger/20 bg-danger-soft text-danger',
        'dark' => 'border-charcoal bg-charcoal text-paper',
        default => 'border-line bg-paper text-charcoal',
    },
]) }}>{{ $slot }}</span>
