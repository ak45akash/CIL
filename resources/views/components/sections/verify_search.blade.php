{{-- Search band. Hidden in production until CIL_SEARCH_ENABLED is set. --}}
@if (\App\Support\Records\RecordLookup::isLive())
    <section id="search" class="surface-dark hero-glow relative overflow-hidden bg-charcoal">
        <div class="pattern-facets pointer-events-none absolute inset-0 opacity-[0.05]" aria-hidden="true"></div>
        <x-site.facets class="float-slow pointer-events-none absolute -left-16 -top-8 hidden w-80 opacity-30 lg:block" />
        <div class="container-site relative grid items-center gap-10 py-16 sm:py-20 lg:grid-cols-2">
            <div data-reveal>
                <x-sections.heading :data="array_merge(['eyebrow' => 'Verify', 'heading' => 'Search Certificate/Video'], array_filter($data))" :dark="true" />
            </div>
            <div class="rounded-md border border-paper/10 bg-paper/[0.04] p-6 sm:p-8 [&_label]:text-paper [&_p]:text-muted-on-dark" data-reveal>
                <x-records.search-form :id="'verify-code-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6))" />
            </div>
        </div>
    </section>
@endif
