@php
    /** @var list<\App\Support\Records\RecordMatch> $matches */
    $missing ??= false;
@endphp
<x-layouts.site title="Verify a report or product video" :noindex="$code !== null || $missing"
    description="Check a CIL India certificate, report or product video using the number printed on it."
    :canonical="$code ? \App\Support\Records\RecordLookup::searchUrl($code) : route('records.search')">
    <section class="relative overflow-hidden border-b border-line bg-ivory">
        <x-site.facets class="pointer-events-none absolute -right-24 -top-10 hidden w-[26rem] text-gold-highlight/40 opacity-60 md:block" />
        <div class="container-site relative py-16 sm:py-24">
            <p class="eyebrow">Verify</p>
            <div class="hairline mt-3"></div>
            <h1 class="mt-5 text-4xl leading-tight sm:text-5xl">Check a report or product video</h1>
            <p class="mt-5 max-w-2xl text-lg leading-relaxed text-muted">
                Enter the certificate number or video code exactly as printed. Scanning the QR code on your card opens the same page.
            </p>
            <x-records.search-form :code="$code" class="mt-8" />
        </div>
    </section>

    @if ($missing || $matches)
        <section class="container-site py-12 sm:py-16" aria-live="polite">
            @if ($matches)
                <h2 class="text-2xl">More than one record uses {{ $code }}</h2>
                <p class="mt-3 text-muted">Choose the one printed on your card.</p>
                <ul class="mt-6 grid max-w-xl gap-3">
                    @foreach ($matches as $match)
                        <li>
                            <a href="{{ $match->url }}&type={{ $match->type }}" class="flex items-center justify-between gap-4 rounded-sm border border-line px-5 py-4 transition-colors hover:border-gold">
                                <span class="font-medium text-ink">{{ $match->label }}</span>
                                <span aria-hidden="true" class="text-gold">→</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                @php $settings = app(\App\Support\SiteSettings::class); @endphp
                {{-- Themed panel (navy/cream/gold tokens follow light and dark), not an error box. --}}
                <div class="max-w-xl rounded-sm border border-line bg-ivory px-6 py-8 sm:px-8">
                    <p class="eyebrow">Verification</p>
                    <div class="hairline mt-3"></div>
                    <h2 class="mt-5 text-2xl leading-snug sm:text-3xl">No data found. Please check your certificate / report / video code.</h2>
                    <p class="mt-4 leading-relaxed text-muted">
                        @if ($code)We could not find a published certificate, report or product video with the code <strong class="font-semibold text-ink">{{ $code }}</strong>.@else That code is not in a valid format.@endif
                        Please check that it is typed exactly as printed on your card, then try again below.
                    </p>
                    <x-records.search-form :code="$code" id="verify-code-again" class="mt-7" />
                    <p class="mt-7 border-t border-line pt-5 text-sm leading-relaxed text-muted">
                        Still cannot find it? Please
                        <a class="link" href="{{ url(config('cil.pages.contact.path')) }}">contact us</a>@if ($settings->get('contact_phone'))
                            on <a class="link" href="{{ $settings->phoneHref() }}">{{ $settings->get('contact_phone') }}</a>@endif
                        @if ($settings->whatsappUrl())
                            or <a class="link" href="{{ $settings->whatsappUrl() }}" target="_blank" rel="noopener noreferrer">chat on WhatsApp</a>@endif
                        and we will help you.
                    </p>
                </div>
            @endif
        </section>
    @endif
</x-layouts.site>
