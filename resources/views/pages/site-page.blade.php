@php
    /** @var \App\Models\Site\SitePage $page */
    $isHome = $page->key === 'home';
@endphp
<x-layouts.site :full-title="$isHome && blank($page->seo_title) ? null : $page->metaTitle().' | '.config('app.name')"
    :description="$page->metaDescription()" :canonical="$page->url()" :noindex="$preview || $page->noindex" :og-image="$page->socialImage()">
    @if ($isHome)
        <x-slot:head>
            <script type="application/ld+json">{!! json_encode(array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => config('app.name'),
                'url' => url('/'),
                'logo' => asset('images/brand/cil-logo.png'),
                'email' => app(\App\Support\SiteSettings::class)->get('contact_email'),
                'telephone' => app(\App\Support\SiteSettings::class)->get('contact_phone'),
                'sameAs' => array_values(app(\App\Support\SiteSettings::class)->socialLinks()) ?: null,
            ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        </x-slot:head>
    @endif

    @if ($preview)
        <div class="sticky top-18 z-30 border-b border-warning/30 bg-warning-soft">
            <p class="container-site py-2.5 text-sm font-medium text-warning">Preview of unpublished changes. Only signed-in staff can see this page.</p>
        </div>
    @endif

    @if ($isHome)
        <section class="surface-dark relative overflow-hidden bg-charcoal">
            <div class="pointer-events-none absolute inset-y-0 right-0 hidden w-1/2 items-center justify-center lg:flex" data-parallax>
                @if ($page->heroMedia?->isImage())
                    <x-media.image :media="$page->heroMedia" :eager="true" sizes="50vw" class="h-full w-full object-cover opacity-70" />
                @else
                    <x-site.facets class="w-[34rem] max-w-full opacity-80" />
                @endif
            </div>
            <div class="container-site relative py-24 sm:py-32 lg:py-40">
                <div class="max-w-2xl" data-hero>
                    @if ($page->hero_eyebrow)<p class="eyebrow">{{ $page->hero_eyebrow }}</p><div class="hairline mt-3"></div>@endif
                    <h1 class="mt-6 text-4xl leading-[1.1] text-paper sm:text-6xl">{{ $page->hero_title ?: $page->title }}</h1>
                    @if ($page->hero_intro)<p class="mt-6 max-w-xl text-lg leading-relaxed text-muted-on-dark">{{ $page->hero_intro }}</p>@endif
                    <div class="mt-10 flex flex-wrap gap-3">
                        @if (\App\Support\Records\RecordLookup::isLive())
                            <x-ui.button :href="route('records.search')" size="lg">Verify a report</x-ui.button>
                        @endif
                        <x-ui.button :href="url(config('cil.pages.contact.path'))" variant="inverse" size="lg">Contact us</x-ui.button>
                    </div>
                </div>
            </div>
        </section>
    @else
        <section class="relative overflow-hidden border-b border-line bg-ivory">
            <x-site.facets class="pointer-events-none absolute -right-24 -top-10 hidden w-[26rem] text-gold-highlight/40 opacity-60 md:block" />
            <div class="container-site relative py-16 sm:py-24">
                <div class="grid items-center gap-12 lg:grid-cols-5">
                    <div class="lg:col-span-3" data-hero>
                        @if ($page->hero_eyebrow)<p class="eyebrow">{{ $page->hero_eyebrow }}</p><div class="hairline mt-3"></div>@endif
                        <h1 class="mt-5 text-4xl leading-tight sm:text-5xl">{{ $page->hero_title ?: $page->title }}</h1>
                        @if ($page->hero_intro)<p class="mt-5 max-w-2xl text-lg leading-relaxed text-muted">{{ $page->hero_intro }}</p>@endif
                    </div>
                    @if ($page->heroMedia?->isImage())
                        <div class="lg:col-span-2">
                            <x-media.image :media="$page->heroMedia" :eager="true" sizes="(min-width: 1024px) 28rem, 100vw" class="h-auto w-full rounded-sm" />
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @foreach ($sections as $section)
        <x-dynamic-component :component="'sections.'.$section['type']" :data="$section['data'] ?? []" :media="$media" />
    @endforeach

    @if ($isContact)
        <x-site.contact-panel />
    @endif
</x-layouts.site>
