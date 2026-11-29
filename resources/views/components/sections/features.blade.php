@php $tone = $data['tone'] ?? 'light'; $dark = $tone === 'dark'; @endphp
<section @class(['py-16 sm:py-24', 'bg-ivory' => $tone === 'ivory', 'surface-dark bg-charcoal' => $dark])>
    <div class="container-site">
        <x-sections.heading :data="$data" :dark="$dark" />
        <div class="mt-12 grid gap-px overflow-hidden rounded-sm border sm:grid-cols-2 lg:grid-cols-3 {{ $dark ? 'border-paper/10 bg-paper/10' : 'border-line bg-line' }}">
            @foreach ($data['items'] ?? [] as $item)
                <div class="{{ $dark ? 'bg-charcoal' : ($tone === 'ivory' ? 'bg-ivory' : 'bg-paper') }} p-8" data-reveal>
                    <span class="block h-px w-8 bg-gold-highlight" aria-hidden="true"></span>
                    <h3 class="mt-5 text-xl {{ $dark ? 'text-paper' : '' }}">{{ $item['title'] ?? '' }}</h3>
                    @if (filled($item['text'] ?? null))
                        <p class="mt-3 text-sm leading-relaxed {{ $dark ? 'text-muted-on-dark' : 'text-muted' }}">{{ $item['text'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
