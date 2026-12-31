@php $safeLink = \App\Support\Pages\PageSections::isSafeLink((string) ($data['button_url'] ?? '')); @endphp
<section class="surface-dark hero-glow relative overflow-hidden bg-charcoal">
    <div class="pattern-facets pointer-events-none absolute inset-0 opacity-[0.05]" aria-hidden="true"></div>
    <div class="container-site relative grid items-center gap-10 py-16 sm:py-20 lg:grid-cols-5" data-reveal>
        <div class="max-w-2xl lg:col-span-3">
            <h2 class="text-3xl leading-tight text-paper sm:text-4xl">{{ $data['heading'] ?? '' }}</h2>
            @if (filled($data['text'] ?? null))
                <p class="mt-4 text-lg text-muted-on-dark">{{ $data['text'] }}</p>
            @endif
            @if ($safeLink)
                <x-ui.button :href="$data['button_url']" size="lg" class="mt-8">{{ $data['button_label'] ?? 'Contact us' }}</x-ui.button>
            @endif
        </div>
        {{-- Decorative diamond line-art balances the band; no extra copy or claims. --}}
        <div class="hidden justify-center lg:col-span-2 lg:flex" aria-hidden="true">
            <x-site.facets class="float-slow w-80 max-w-full opacity-70" />
        </div>
    </div>
</section>
