@php
    $item = $media->get((int) ($data['media_id'] ?? 0));
    $left = ($data['media_position'] ?? 'right') === 'left';
    $paragraphs = array_filter(preg_split('/\R{2,}/', (string) ($data['text'] ?? '')));
    $safeLink = filled($data['button_url'] ?? null) && \App\Support\Pages\PageSections::isSafeLink($data['button_url']);
@endphp
<section class="container-site py-16 sm:py-24">
    <div class="grid items-center gap-12 lg:grid-cols-2">
        <div @class(['lg:order-2' => $left]) data-reveal>
            <x-sections.heading :data="['eyebrow' => $data['eyebrow'] ?? null, 'heading' => $data['heading'] ?? null]" />
            <div class="mt-6 space-y-4 text-base leading-relaxed text-muted">
                @foreach ($paragraphs as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
            @if ($safeLink && filled($data['button_label'] ?? null))
                <x-ui.button :href="$data['button_url']" variant="secondary" class="mt-8">{{ $data['button_label'] }}</x-ui.button>
            @endif
        </div>
        <div @class(['lg:order-1' => $left]) data-reveal>
            @if ($item?->isImage())
                <x-media.image :media="$item" sizes="(min-width: 1024px) 36rem, 100vw" class="h-auto w-full rounded-sm" />
            @elseif ($item?->isVideo())
                <x-media.video :media="$item" class="rounded-sm" />
            @else
                <div class="surface-dark flex aspect-[4/3] items-center justify-center rounded-sm bg-charcoal p-12">
                    <x-site.facets class="w-full max-w-xs" />
                </div>
            @endif
        </div>
    </div>
</section>
