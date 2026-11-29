<section class="container-site py-16 sm:py-24">
    <x-sections.heading :data="$data" />
    <div class="mt-10 max-w-3xl divide-y divide-line border-y border-line">
        @foreach ($data['items'] ?? [] as $item)
            <details class="group py-5" data-reveal>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-6 font-medium text-ink [&::-webkit-details-marker]:hidden">
                    {{ $item['question'] ?? '' }}
                    <span class="text-gold transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-muted">{{ $item['answer'] ?? '' }}</p>
            </details>
        @endforeach
    </div>
</section>
