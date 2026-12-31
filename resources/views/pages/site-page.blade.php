@php
    /** @var \App\Models\Site\SitePage $page */
    $isHome = $page->key === 'home';
@endphp
<x-layouts.site :full-title="$isHome && blank($page->seo_title) ? null : $page->metaTitle().' | '.config('app.name')"
    :description="$page->metaDescription()" :canonical="$page->url()" :noindex="$preview || $page->noindex" :og-image="$page->socialImage()">
    @if ($isHome)
        <x-slot:head>
            <script type="application/ld+json">{!! json_encode(array_filter([
                '@'.'context' => 'https://schema.org',
                '@'.'type' => 'Organization',
                'name' => config('app.name'),
                'url' => url('/'),
                'logo' => asset('images/brand/cil-logo.png'),
                'email' => app(\App\Support\SiteSettings::class)->get('contact_email'),
                'telephone' => app(\App\Support\SiteSettings::class)->get('contact_phone'),
                'address' => app(\App\Support\SiteSettings::class)->get('contact_address'),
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
        <section class="surface-dark hero-glow relative overflow-hidden bg-charcoal" data-mouse-parallax>
            <div class="pattern-facets pointer-events-none absolute inset-0 opacity-[0.06]" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-y-0 right-0 hidden w-[52%] items-center justify-center lg:flex" aria-hidden="true">
                @if ($page->heroMedia?->isImage())
                    <div class="relative h-full w-full" data-parallax-depth="10">
                        <x-media.image :media="$page->heroMedia" :eager="true" sizes="52vw" class="h-full w-full scale-105 object-cover opacity-80" />
                    </div>
                @else
                    <div class="relative h-full w-full overflow-hidden">
                        <img src="{{ asset('images/v4/hero-diamond.webp') }}"
                             srcset="{{ asset('images/v4/hero-diamond-800.webp') }} 800w, {{ asset('images/v4/hero-diamond.webp') }} 1600w"
                             sizes="52vw" alt="" fetchpriority="high" decoding="async" draggable="false"
                             class="h-full w-full scale-110 object-cover opacity-90" data-parallax-depth="12">
                        <div class="absolute inset-0 bg-gradient-to-r from-charcoal via-charcoal/35 to-transparent"></div>
                        <div class="absolute inset-0 bg-gradient-to-t from-charcoal/70 via-transparent to-charcoal/30"></div>
                        <x-site.facets class="absolute bottom-10 right-10 w-56 opacity-50" data-parallax-depth="22" />
                    </div>
                @endif
            </div>
            <div class="container-site relative pb-28 pt-24 sm:pb-32 sm:pt-32 lg:pb-44 lg:pt-40">
                <div class="max-w-3xl" data-hero>
                    @if ($page->hero_eyebrow)
                        <p class="inline-flex items-center gap-3 rounded-full border border-gold-highlight/35 px-4 py-1.5">
                            <span class="h-1.5 w-1.5 rotate-45 bg-gold-highlight" aria-hidden="true"></span>
                            <span class="eyebrow">{{ $page->hero_eyebrow }}</span>
                        </p>
                    @endif
                    {{-- Archived hero slider: three headlines rotate; first slide is the
                         page's editable hero fields, reduced-motion stays on slide one. --}}
                    <div data-hero-slider aria-roledescription="carousel" aria-label="CIL India highlights">
                        <div class="hero-slides mt-7">
                            @foreach (\App\Support\Pages\StarterContent::heroSlides() as $slide)
                                <div @class(['hero-slide', 'is-active' => $loop->first]) data-hero-slide @if (! $loop->first) aria-hidden="true" @endif>
                                    @if ($loop->first)
                                        <h1 class="text-5xl leading-[1.05] text-paper sm:text-7xl">{{ $page->hero_title ?: $slide['title'] }}</h1>
                                    @else
                                        <p class="font-display text-5xl leading-[1.05] text-paper sm:text-7xl">{{ $slide['title'] }}</p>
                                    @endif
                                    <div class="hairline gold-shimmer mt-8 w-28 origin-left" @if ($loop->first) data-hairline @endif aria-hidden="true"></div>
                                    <p class="mt-7 max-w-xl text-lg leading-relaxed text-muted-on-dark sm:text-xl">{{ $loop->first && $page->hero_intro ? $page->hero_intro : $slide['intro'] }}</p>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-8 flex items-center gap-2" role="tablist" aria-label="Hero slides">
                            @foreach (\App\Support\Pages\StarterContent::heroSlides() as $slide)
                                <button type="button" data-hero-dot="{{ $loop->index }}"
                                        @class(['hero-dot', 'is-active' => $loop->first])
                                        aria-label="Show slide {{ $loop->iteration }}: {{ $slide['title'] }}"
                                        @if ($loop->first) aria-current="true" @endif></button>
                            @endforeach
                        </div>
                    </div>
                    @if (\App\Support\Records\RecordLookup::isLive())
                        <div class="mt-10 max-w-xl rounded-md border border-white/12 bg-white/[0.04] p-5 backdrop-blur-sm">
                            <x-records.search-form id="hero-search-code" :dark="true" />
                        </div>
                    @endif
                    <div class="mt-6 flex flex-wrap gap-3">
                        <x-ui.button :href="url(config('cil.pages.contact.path'))" variant="inverse" size="lg">Quick Service Request</x-ui.button>
                        <x-ui.button :href="url(config('cil.pages.reports.path'))" variant="ghost" size="lg" class="text-gold-highlight hover:bg-white/5 hover:text-paper">Explore certification</x-ui.button>
                    </div>
                    <span class="relative mt-10 block overflow-hidden rounded-md lg:hidden">
                        <img src="{{ asset('images/v4/hero-diamond-800.webp') }}" alt="A diamond held in tweezers beside a gemologist's loupe"
                             loading="eager" decoding="async" draggable="false"
                             class="aspect-[16/10] w-full object-cover">
                        <span class="pointer-events-none absolute inset-0 bg-black/25" aria-hidden="true"></span>
                        <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent" aria-hidden="true"></span>
                    </span>
                    <p class="mt-10 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-semibold uppercase tracking-(--tracking-eyebrow) text-muted-on-dark">
                        <span>Diamond Certification</span><span class="text-gold-highlight" aria-hidden="true">◆</span>
                        <span>Gemstone Identification</span><span class="text-gold-highlight" aria-hidden="true">◆</span>
                        <span>Jewellery Certification</span><span class="text-gold-highlight" aria-hidden="true">◆</span>
                        <span>Videography</span>
                    </p>
                </div>
            </div>
        </section>
    @else
        <section class="relative overflow-hidden border-b border-line bg-ivory">
            <div class="pattern-facets pointer-events-none absolute inset-0 opacity-[0.05]" aria-hidden="true"></div>
            <x-site.facets class="float-slow pointer-events-none absolute -right-24 -top-10 hidden w-[26rem] text-gold-highlight/40 opacity-60 md:block" />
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
