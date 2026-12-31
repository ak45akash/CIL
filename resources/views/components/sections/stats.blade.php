@php $stats = app(\App\Support\SiteSettings::class)->stats(); @endphp
{{-- Counters appear only when staff enter approved figures in
     Admin → System → Site settings → Homepage numbers. Blank/zero = hidden,
     so the site never displays invented numbers. --}}
@if ($stats)
    <section class="surface-dark relative overflow-hidden bg-charcoal">
        <div class="pattern-facets pointer-events-none absolute inset-0 opacity-[0.05]" aria-hidden="true"></div>
        <div class="container-site relative py-16 sm:py-20">
            <x-sections.heading :data="$data" :dark="true" align="center" />
            <dl class="mx-auto mt-12 grid max-w-4xl grid-cols-2 gap-x-6 gap-y-12 text-center lg:grid-cols-{{ min(4, count($stats)) }}" data-reveal-group>
                @foreach ($stats as $stat)
                    <div>
                        <dd class="font-display text-5xl text-paper sm:text-6xl">
                            <span data-count="{{ $stat['value'] }}">{{ number_format($stat['value']) }}</span><span class="text-gold-highlight">+</span>
                        </dd>
                        <dt class="mt-3 text-xs font-semibold uppercase tracking-(--tracking-eyebrow) text-muted-on-dark">{{ $stat['label'] }}</dt>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
@endif
