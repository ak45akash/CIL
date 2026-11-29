@props(['eyebrow' => null, 'title', 'level' => 2, 'align' => 'left'])
<div {{ $attributes->class(['max-w-2xl', 'mx-auto text-center' => $align === 'center']) }}>
    @if ($eyebrow)
        <p class="eyebrow">{{ $eyebrow }}</p>
        <div @class(['hairline mt-3', 'mx-auto' => $align === 'center'])></div>
    @endif
    <h{{ $level }} @class([
        'mt-4' => $eyebrow,
        'text-4xl leading-tight sm:text-5xl' => $level === 1,
        'text-3xl leading-tight sm:text-4xl' => $level === 2,
        'text-2xl' => $level >= 3,
    ])>{{ $title }}</h{{ $level }}>
    @if ($slot->isNotEmpty())
        <div class="mt-4 text-lg leading-relaxed text-muted">{{ $slot }}</div>
    @endif
</div>
