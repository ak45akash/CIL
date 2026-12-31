@props(['data', 'align' => 'left', 'dark' => false])
@if (filled($data['eyebrow'] ?? null) || filled($data['heading'] ?? null) || filled($data['intro'] ?? null))
    <div @class(['max-w-2xl', 'mx-auto text-center' => $align === 'center']) data-reveal>
        @if (filled($data['eyebrow'] ?? null))
            <p class="eyebrow">{{ $data['eyebrow'] }}</p>
            <div @class(['hairline gold-shimmer mt-3 origin-left', 'mx-auto origin-center' => $align === 'center']) data-hairline></div>
        @endif
        @if (filled($data['heading'] ?? null))
            <h2 @class(['mt-4' => filled($data['eyebrow'] ?? null), 'text-3xl leading-tight sm:text-4xl', 'text-paper' => $dark])>{{ $data['heading'] }}</h2>
        @endif
        @if (filled($data['intro'] ?? null))
            <p @class(['mt-4 text-lg leading-relaxed', 'text-muted' => ! $dark, 'text-muted-on-dark' => $dark])>{{ $data['intro'] }}</p>
        @endif
    </div>
@endif
