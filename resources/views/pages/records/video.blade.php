@php
    /** @var \App\Models\Videography\VideographyItem $item */
    // Product Details exactly as the old site showed them, nothing extra.
    $rows = $item->productDetailsRows();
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
                    {{-- Autoplay must start muted (browser rule); controls let the visitor unmute or pause.
                         preload="auto" because autoplay needs the stream immediately; poster covers the wait. --}}
                    <video controls controlslist="nodownload" disablepictureinpicture autoplay muted loop playsinline preload="auto" draggable="false"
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

            </div>

            <div class="lg:col-span-2">
                <x-ui.details-table :rows="$rows" caption="Product Details" />
                <p class="mt-3 text-xs leading-relaxed text-muted">*If any article is not Certified from CIL, in that case product details are provided by the submitting client and CIL is not responsible for any discrepancies.</p>

            </div>
        </div>

        @if ($disclaimer)
            <section aria-labelledby="video-terms-heading" class="mt-12 max-w-3xl rounded-sm border border-line bg-ivory p-6 sm:p-7">
                <p class="eyebrow">Please read</p>
                <h2 id="video-terms-heading" class="mt-2 text-2xl leading-tight">Terms &amp; Conditions</h2>
                <div class="hairline mt-3"></div>
                <div class="mt-4 space-y-3 text-sm leading-relaxed text-charcoal">
                    @foreach (preg_split('/\R{2,}/', trim($disclaimer)) as $paragraph)
                        <p>{!! nl2br(e($paragraph)) !!}</p>
                    @endforeach
                </div>
            </section>
        @endif

        <p class="mt-12 text-sm text-muted">
            Checking another item? <a class="link" href="{{ route('records.search') }}">Search another code</a>.
        </p>
    </section>
</x-layouts.site>
