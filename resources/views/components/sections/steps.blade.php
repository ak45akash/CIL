<section class="container-site py-16 sm:py-24">
    <x-sections.heading :data="$data" />
    <ol class="mt-12 grid gap-10 md:grid-cols-2 lg:grid-cols-{{ min(4, max(1, count($data['items'] ?? []))) }}">
        @foreach ($data['items'] ?? [] as $item)
            <li class="relative border-t border-line pt-6" data-reveal>
                <span class="font-display text-4xl text-gold" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <h3 class="mt-3 text-xl"><span class="sr-only">Step {{ $loop->iteration }}: </span>{{ $item['title'] ?? '' }}</h3>
                @if (filled($item['text'] ?? null))
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $item['text'] }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</section>
