@props([
    'variant' => 'primary',  // primary | secondary | ghost | inverse
    'size' => 'md',          // sm | md | lg
    'href' => null,
    'type' => 'button',
    'disabled' => false,
])
@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-sm font-medium tracking-wide transition-colors duration-200 select-none',
        'disabled:cursor-not-allowed disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50',
        match ($size) {
            'sm' => 'h-9 px-4 text-sm',
            'lg' => 'h-13 px-8 text-base',
            default => 'h-11 px-6 text-sm',
        },
        match ($variant) {
            'secondary' => 'border border-charcoal text-charcoal hover:bg-ivory hover:border-ink active:bg-line',
            'ghost' => 'text-gold-deep hover:bg-ivory hover:text-ink',
            'inverse' => 'border border-gold-highlight text-paper hover:bg-gold-highlight hover:text-ink',
            default => 'bg-gold text-paper hover:bg-gold-deep active:bg-ink',
        },
    ];
@endphp
@if ($href && ! $disabled)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@elseif ($href)
    <a role="link" aria-disabled="true" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
