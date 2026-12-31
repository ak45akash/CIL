@php
    $settings = app(\App\Support\SiteSettings::class);
    $whatsappUrl = $settings->whatsappUrl();
    $phoneHref = $settings->phoneHref();
@endphp
{{-- Fee band from the archived site: WhatsApp + call buttons use Site settings numbers. --}}
<section class="surface-dark hero-glow relative overflow-hidden bg-charcoal">
    <div class="pattern-facets pointer-events-none absolute inset-0 opacity-[0.05]" aria-hidden="true"></div>
    <div class="container-site relative grid items-center gap-10 py-16 sm:py-20 lg:grid-cols-5" data-reveal>
        <div class="max-w-2xl lg:col-span-3">
            @if (filled($data['eyebrow'] ?? null))
                <p class="eyebrow">{{ $data['eyebrow'] }}</p>
                <div class="hairline gold-shimmer mt-3 w-20" aria-hidden="true"></div>
            @endif
            <h2 class="mt-5 text-3xl leading-tight text-paper sm:text-4xl">{{ $data['heading'] ?? 'Our fee varies according to the services.' }}</h2>
            @if (filled($data['intro'] ?? null))
                <p class="mt-4 text-lg text-muted-on-dark">{{ $data['intro'] }}</p>
            @endif
            <div class="mt-8 flex flex-wrap gap-3">
                @if ($whatsappUrl)
                    <x-ui.button :href="$whatsappUrl" target="_blank" rel="noopener noreferrer" size="lg">
                        <x-site.icon name="chat" class="h-5 w-5" />
                        {{ $data['whatsapp_label'] ?? 'Chat with us on WhatsApp' }}
                    </x-ui.button>
                @endif
                @if ($phoneHref)
                    <x-ui.button :href="$phoneHref" variant="inverse" size="lg">
                        <x-site.icon name="phone" class="h-5 w-5" />
                        {{ $data['call_label'] ?? 'Call Us Now' }}
                    </x-ui.button>
                @endif
                @if (! $whatsappUrl && ! $phoneHref)
                    <x-ui.button :href="url(config('cil.pages.contact.path'))" size="lg">Quick Service Request</x-ui.button>
                @endif
            </div>
        </div>
        <div class="hidden justify-center lg:col-span-2 lg:flex" aria-hidden="true">
            <x-site.facets class="float-slow w-80 max-w-full opacity-70" />
        </div>
    </div>
</section>
