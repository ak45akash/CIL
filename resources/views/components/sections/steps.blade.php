<section class="relative overflow-hidden py-16 sm:py-24">
    <div class="container-site relative">
        <x-sections.heading :data="$data" />
        <ol class="relative mt-14 grid gap-10 md:grid-cols-2 lg:grid-cols-{{ min(4, max(1, count($data['items'] ?? []))) }}" data-reveal-group>
            {{-- Gold thread joining the steps on desktop. --}}
            <span class="pointer-events-none absolute left-0 right-0 top-7 hidden h-px bg-gradient-to-r from-transparent via-gold-highlight/50 to-transparent lg:block" aria-hidden="true"></span>
            @foreach ($data['items'] ?? [] as $item)
                <li class="group relative">
                    <span class="relative z-10 inline-flex h-14 w-14 items-center justify-center rounded-full border border-gold/40 bg-paper font-display text-lg text-gold-deep shadow-[0_0_0_6px_var(--color-paper)] transition-all duration-300 group-hover:border-gold group-hover:bg-ivory" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="mt-5 text-xl"><span class="sr-only">Step {{ $loop->iteration }}: </span>{{ $item['title'] ?? '' }}</h3>
                    @if (filled($item['text'] ?? null))
                        <p class="mt-2 max-w-xs text-sm leading-relaxed text-muted">{{ $item['text'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</section>
