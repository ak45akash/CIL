@php
    $requestUrl = \App\Support\Pages\PageSections::isSafeLink((string) ($data['request_button_url'] ?? ''))
        ? $data['request_button_url'] : '/contact';
    $searchLive = \App\Support\Records\RecordLookup::isLive();
@endphp
{{-- The two actions from the old CIL homepage, now wired for real:
     Quick Service Request (contact form) and Search Certificate/Video. --}}
<section class="relative z-10 pb-16 sm:pb-20">
    <div class="container-site">
        <div class="grid gap-5 -mt-16 lg:grid-cols-2" data-reveal-group>
            <article class="card-lift group relative overflow-hidden rounded-md border border-line bg-paper p-8 shadow-[0_24px_50px_-24px_rgba(23,23,23,0.35)] sm:p-10">
                <span class="gold-shimmer absolute inset-x-0 top-0 h-1" aria-hidden="true"></span>
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-gold/30 bg-ivory text-gold">
                    <x-site.icon name="send" class="h-6 w-6" />
                </span>
                <h2 class="mt-5 text-2xl sm:text-3xl">{{ $data['request_heading'] ?? 'Quick Service Request' }}</h2>
                <p class="mt-3 max-w-md leading-relaxed text-muted">{{ $data['request_text'] ?? 'Jewellers can request certification or videography for their pieces. Send a quick request and our team will get back to you.' }}</p>
                <x-ui.button :href="url($requestUrl)" size="lg" class="mt-7">{{ $data['request_button_label'] ?? 'Request a service' }}</x-ui.button>
            </article>

            <article class="card-lift surface-dark group relative overflow-hidden rounded-md border border-paper/10 bg-charcoal p-8 shadow-[0_24px_50px_-24px_rgba(23,23,23,0.55)] sm:p-10">
                <span class="gold-shimmer absolute inset-x-0 top-0 h-1" aria-hidden="true"></span>
                <x-site.facets class="pointer-events-none absolute -bottom-10 -right-8 w-56 opacity-25" />
                <span class="relative inline-flex h-12 w-12 items-center justify-center rounded-full border border-gold-highlight/40 text-gold-highlight">
                    <x-site.icon name="search" class="h-6 w-6" />
                </span>
                <h2 class="relative mt-5 text-2xl text-paper sm:text-3xl">{{ $data['search_heading'] ?? 'Search Certificate/Video' }}</h2>
                <p class="relative mt-3 max-w-md leading-relaxed text-muted-on-dark">{{ $data['search_text'] ?? 'Enter the certificate or video number printed on your CIL report or card to see the record online.' }}</p>
                @if ($searchLive)
                    <div class="relative mt-6 [&_label]:text-paper [&_p]:text-muted-on-dark">
                        <x-records.search-form id="home-search-code" />
                    </div>
                @endif
            </article>
        </div>
    </div>
</section>
