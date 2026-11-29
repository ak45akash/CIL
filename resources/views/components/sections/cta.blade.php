@php $safeLink = \App\Support\Pages\PageSections::isSafeLink((string) ($data['button_url'] ?? '')); @endphp
<section class="surface-dark relative overflow-hidden bg-charcoal">
    <x-site.facets class="pointer-events-none absolute -right-16 -bottom-24 w-[28rem] opacity-20" />
    <div class="container-site relative py-16 sm:py-20" data-reveal>
        <div class="max-w-2xl">
            <h2 class="text-3xl leading-tight text-paper sm:text-4xl">{{ $data['heading'] ?? '' }}</h2>
            @if (filled($data['text'] ?? null))
                <p class="mt-4 text-lg text-muted-on-dark">{{ $data['text'] }}</p>
            @endif
            @if ($safeLink)
                <x-ui.button :href="$data['button_url']" size="lg" class="mt-8">{{ $data['button_label'] ?? 'Contact us' }}</x-ui.button>
            @endif
        </div>
    </div>
</section>
