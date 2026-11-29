@php
    /** @var \App\Models\Videography\VideographyItem $item */
    $rows = [
        ['label' => 'Video code', 'value' => $item->video_code, 'highlight' => true],
        ['label' => 'Video ID', 'value' => $item->video_id],
        ...$item->publicDetails(),
    ];
    $disclaimer = $item->disclaimer();
@endphp
<x-layouts.site :title="$item->displayTitle().' — product video '.$item->video_code"
    :description="$item->description ? \Illuminate\Support\Str::limit($item->description, 155) : 'Product video '.$item->video_code.' recorded by CIL India.'"
    :canonical="\App\Support\Records\RecordLookup::videoUrl($item)"
    :noindex="! config('cil.records.index_result_pages')">
    <section class="border-b border-line bg-ivory">
        <div class="container-site py-12 sm:py-16">
            <x-ui.badge tone="success">
                <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                Record found
            </x-ui.badge>
            <h1 class="mt-5 text-3xl leading-tight sm:text-4xl">{{ $item->displayTitle() }}</h1>
            <p class="mt-3 text-muted">Product video <span class="tabular-nums">{{ $item->video_code }}</span></p>
        </div>
    </section>

    <section class="container-site py-12 sm:py-16">
        <div class="grid gap-10 lg:grid-cols-5">
            <div class="lg:col-span-3">
                @if ($video)
                    <video controls playsinline preload="metadata"
                           @if ($poster) poster="{{ route('records.video.poster', $item->video_code) }}" @endif
                           @if ($video->width) width="{{ $video->width }}" height="{{ $video->height }}" @endif
                           aria-label="Product video {{ $item->video_code }}"
                           class="h-auto w-full rounded-sm bg-ink">
                        <source src="{{ route('records.video.file', $item->video_code) }}" type="{{ $video->mime_type }}">
                        Your browser can't play this video.
                    </video>
                @else
                    <x-ui.alert tone="info">The video for this record is not available at the moment.</x-ui.alert>
                @endif

                @if ($item->description)
                    <div class="prose-cil mt-8">
                        @foreach (preg_split('/\R{2,}/', trim($item->description)) as $paragraph)
                            <p>{!! nl2br(e($paragraph)) !!}</p>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="lg:col-span-2">
                <x-ui.details-table :rows="$rows" caption="Product details" />

                @if ($certificate)
                    <p class="mt-4 text-sm text-muted">
                        A CIL certificate is published under this item's certification ID:
                        <a class="link" href="{{ \App\Support\Records\RecordLookup::certificateUrl($certificate) }}">certificate {{ $certificate->code }}</a>.
                    </p>
                @endif
            </div>
        </div>

        @if ($disclaimer)
            <div class="mt-12 max-w-3xl border-t border-line pt-6 text-sm leading-relaxed text-muted">
                <h2 class="font-sans text-sm font-semibold text-ink">Terms</h2>
                <p class="mt-2">{!! nl2br(e($disclaimer)) !!}</p>
            </div>
        @endif

        <p class="mt-12 text-sm text-muted">
            Checking another item? <a class="link" href="{{ route('records.search') }}">Search another code</a>.
        </p>
    </section>
</x-layouts.site>
