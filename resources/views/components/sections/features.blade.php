@php
    $tone = $data['tone'] ?? 'light';
    $dark = $tone === 'dark';
    // Columns follow the card count so a row never ends with an empty cell
    // (4 services = 2x2 on tablet, one balanced row of 4 on desktop; 6 = 3x2).
    $count = count($data['items'] ?? []);
    $gridCols = match (true) {
        $count <= 1 => 'sm:grid-cols-1 lg:grid-cols-1',
        $count === 2 => 'sm:grid-cols-2 lg:grid-cols-2',
        $count === 4 => 'sm:grid-cols-2 lg:grid-cols-4',
        default => 'sm:grid-cols-2 lg:grid-cols-3',
    };
@endphp
<section @class(['relative overflow-hidden py-16 sm:py-24', 'bg-ivory' => $tone === 'ivory', 'surface-dark bg-charcoal' => $dark])>
    @if ($dark)
        <div class="pattern-facets pointer-events-none absolute inset-0 opacity-[0.05]" aria-hidden="true"></div>
    @endif
    <div class="container-site relative">
        <x-sections.heading :data="$data" :dark="$dark" />
        <div class="mt-12 grid gap-5 {{ $gridCols }}" data-reveal-group>
            @foreach ($data['items'] ?? [] as $item)
                @php $link = \App\Support\Pages\PageSections::isSafeLink((string) ($item['link_url'] ?? '')) ? $item['link_url'] : null; @endphp
                <article @class([
                    'card-lift group relative overflow-hidden rounded-md border p-8',
                    'border-paper/10 bg-paper/[0.04]' => $dark,
                    'border-line bg-paper' => ! $dark,
                ])>
                    <span class="pointer-events-none absolute -right-2 -top-4 font-display text-7xl leading-none {{ $dark ? 'text-paper/[0.05]' : 'text-gold/[0.07]' }}" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="gold-shimmer block h-0.5 w-10" aria-hidden="true"></span>
                    @if (filled($item['icon'] ?? null))
                        <span @class([
                            'mt-6 inline-flex h-12 w-12 items-center justify-center rounded-full border transition-transform duration-300 group-hover:-translate-y-0.5',
                            'border-gold-highlight/40 text-gold-highlight' => $dark,
                            'border-gold/30 bg-ivory text-gold' => ! $dark,
                        ])>
                            <x-site.icon :name="$item['icon']" class="h-6 w-6" />
                        </span>
                    @endif
                    <h3 class="mt-5 text-xl {{ $dark ? 'text-paper' : '' }}">{{ $item['title'] ?? '' }}</h3>
                    @if (filled($item['text'] ?? null))
                        <p class="mt-3 text-sm leading-relaxed {{ $dark ? 'text-muted-on-dark' : 'text-muted' }}">{{ $item['text'] }}</p>
                    @endif
                    @if ($link)
                        <a href="{{ $link }}" @class([
                            'mt-5 inline-flex items-center gap-2 text-sm font-semibold transition-colors',
                            'text-gold-highlight hover:text-paper' => $dark,
                            'text-gold-deep hover:text-ink' => ! $dark,
                        ])>
                            {{ $item['link_label'] ?? 'Learn more' }}
                            <span aria-hidden="true" class="transition-transform duration-300 group-hover:translate-x-1">→</span>
                        </a>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
