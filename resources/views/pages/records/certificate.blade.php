@php
    /** @var \App\Models\Certificates\Certificate $certificate */
    // The certificate itself goes on the left: the report file when it is
    // public (PDF embedded, photo shown large), else the item photo.
    $reportIsPdf = $report?->isPdf() ?? false;
    $reportIsImage = $report?->isImage() ?? false;
    $reportVariants = $reportIsImage ? $report->responsiveDerivatives() : collect();
    $reportFallback = $reportIsImage ? ($report->bestDerivative(1024)?->variant ?? 'original') : null;
    $imageVariants = $image ? $image->responsiveDerivatives() : collect();
    $imageFallback = $image ? ($image->bestDerivative(1024)?->variant ?? 'original') : null;

    // Right side: Terms & Conditions (per-certificate, else site default).
    // Until CIL approves wording, show a neutral placeholder — no invented terms.
    $terms = $certificate->termsText();
    $preview = $preview ?? false;
    // Staff preview files stay behind signed, login-only routes; the public
    // page uses the normal record file routes.
    $reportRoute = fn (?string $variant = null) => $preview
        ? \Illuminate\Support\Facades\URL::temporarySignedRoute('records.certificate.preview.report', now()->addHour(), array_filter(['certificate' => $certificate->id, 'variant' => $variant]))
        : route('records.certificate.report', array_filter([$certificate->code, 'variant' => $variant]));
    $imageRoute = fn (string $variant) => $preview
        ? \Illuminate\Support\Facades\URL::temporarySignedRoute('records.certificate.preview.image', now()->addHour(), ['certificate' => $certificate->id, 'variant' => $variant])
        : route('records.certificate.image', [$certificate->code, $variant]);
    $termsPlaceholder = 'The Terms & Conditions for this certificate will be published here once they are approved by CIL India.'
        ."\n\n".'Please compare the certificate number and details on this page with your printed report. If anything does not match, please contact CIL India.';
@endphp
<x-layouts.site :title="'Certificate '.$certificate->code"
    :description="'Public record of CIL India certificate / report '.$certificate->code.'.'"
    :canonical="\App\Support\Records\RecordLookup::certificateUrl($certificate)"
    :noindex="$preview || ! config('cil.records.index_result_pages')">
    <section class="border-b border-line bg-ivory">
        <div class="container-site py-12 sm:py-16">
            <x-ui.badge tone="success">
                <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                {{ $preview ? 'Staff preview — not public yet' : 'Record found' }}
            </x-ui.badge>
            <h1 class="mt-5 text-3xl leading-tight sm:text-4xl">Certificate <span class="tabular-nums">{{ $certificate->code }}</span></h1>
            <p class="mt-4 max-w-2xl text-muted">
                This record is held by CIL India. Compare the certificate with your printed report.
            </p>
        </div>
    </section>

    <section class="container-site py-12 sm:py-16">
        <div class="grid gap-10 lg:grid-cols-5">
            {{-- Left: the certificate itself. First on mobile too. --}}
            <div class="lg:col-span-3">
                @if ($reportIsPdf)
                    <figure class="overflow-hidden rounded-sm border border-line bg-ivory">
                        <iframe src="{{ $reportRoute() }}#view=FitH&toolbar=0&navpanes=0"
                                title="Certificate {{ $certificate->code }} (PDF)"
                                loading="lazy"
                                class="h-[70vh] min-h-[26rem] w-full bg-paper"></iframe>
                    </figure>
                @elseif ($reportIsImage)
                    <figure class="overflow-hidden rounded-sm border border-line bg-ivory">
                        <img src="{{ $reportRoute($reportFallback) }}"
                             @if ($reportVariants->isNotEmpty())
                                 srcset="{{ $reportVariants->map(fn ($d) => $reportRoute($d->variant).' '.$d->width.'w')->implode(', ') }}"
                                 sizes="(min-width: 1024px) 42rem, 100vw"
                             @endif
                             @if ($report->width) width="{{ $report->width }}" height="{{ $report->height }}" @endif
                             alt="{{ $report->alt_text ?: 'Certificate '.$certificate->code }}"
                             class="h-auto w-full" draggable="false" fetchpriority="high" decoding="async">
                    </figure>
                @elseif ($image)
                    <figure class="overflow-hidden rounded-sm border border-line bg-ivory">
                        <img src="{{ $imageRoute($imageFallback) }}"
                             @if ($imageVariants->isNotEmpty())
                                 srcset="{{ $imageVariants->map(fn ($d) => $imageRoute($d->variant).' '.$d->width.'w')->implode(', ') }}"
                                 sizes="(min-width: 1024px) 42rem, 100vw"
                             @endif
                             @if ($image->width) width="{{ $image->width }}" height="{{ $image->height }}" @endif
                             alt="{{ $image->alt_text ?: 'Item covered by certificate '.$certificate->code }}"
                             class="h-auto w-full" draggable="false" fetchpriority="high" decoding="async">
                    </figure>
                @else
                    <x-ui.alert tone="info" title="Certificate file not shown online">
                        The certificate file for this record is not available to view on this page.
                        The Terms &amp; Conditions on this page are the public record for
                        certificate {{ $certificate->code }}.
                    </x-ui.alert>
                @endif

                @if ($report && $image)
                    <figure class="mt-8">
                        <img src="{{ $imageRoute($imageFallback) }}"
                             @if ($imageVariants->isNotEmpty())
                                 srcset="{{ $imageVariants->map(fn ($d) => $imageRoute($d->variant).' '.$d->width.'w')->implode(', ') }}"
                                 sizes="(min-width: 1024px) 42rem, 100vw"
                             @endif
                             @if ($image->width) width="{{ $image->width }}" height="{{ $image->height }}" @endif
                             alt="{{ $image->alt_text ?: 'Item covered by certificate '.$certificate->code }}"
                             class="h-auto w-full rounded-sm border border-line bg-ivory" draggable="false" loading="lazy" decoding="async">
                        <figcaption class="mt-2 text-sm text-muted">Item covered by this certificate.</figcaption>
                    </figure>
                @endif
            </div>

            {{-- Right: Terms & Conditions only, as on the old site. --}}
            <div class="lg:col-span-2">
                <section aria-labelledby="certificate-terms-heading" class="rounded-sm border border-line bg-ivory p-6 sm:p-7">
                    <p class="eyebrow">Please read</p>
                    <h2 id="certificate-terms-heading" class="mt-2 text-2xl leading-tight">Terms &amp; Conditions</h2>
                    <div class="hairline mt-3"></div>
                    <div class="mt-4 space-y-3 text-sm leading-relaxed text-charcoal">
                        @foreach (preg_split('/\R{2,}/', trim($terms ?? $termsPlaceholder)) as $paragraph)
                            <p>{!! nl2br(e($paragraph)) !!}</p>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>

        <p class="mt-12 text-sm text-muted">
            Checking another item? <a class="link" href="{{ route('records.search') }}">Search another number</a>.
        </p>
    </section>
</x-layouts.site>
