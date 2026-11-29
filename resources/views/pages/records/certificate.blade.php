@php
    /** @var \App\Models\Certificates\Certificate $certificate */
    $rows = [
        ['label' => 'Certificate number', 'value' => $certificate->code, 'highlight' => true],
        ['label' => 'Date of issue', 'value' => $certificate->issue_date?->format('d F Y')],
        ...$certificate->publicDetails(),
    ];
    $imageVariants = $image ? $image->responsiveDerivatives() : collect();
    $imageFallback = $image ? ($image->bestDerivative(1024)?->variant ?? 'original') : null;
@endphp
<x-layouts.site :title="'Certificate '.$certificate->code"
    :description="'Public record of CIL India certificate / report '.$certificate->code.'.'"
    :canonical="\App\Support\Records\RecordLookup::certificateUrl($certificate)"
    :noindex="! config('cil.records.index_result_pages')">
    <section class="border-b border-line bg-ivory">
        <div class="container-site py-12 sm:py-16">
            <x-ui.badge tone="success">
                <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                Record found
            </x-ui.badge>
            <h1 class="mt-5 text-3xl leading-tight sm:text-4xl">Certificate <span class="tabular-nums">{{ $certificate->code }}</span></h1>
            <p class="mt-4 max-w-2xl text-muted">
                This record is held by CIL India. Compare these details with your printed report.
            </p>
        </div>
    </section>

    <section class="container-site py-12 sm:py-16">
        <div @class(['grid gap-10', 'lg:grid-cols-5' => $image])>
            <div @class(['lg:col-span-3' => $image, 'max-w-3xl' => ! $image])>
                <x-ui.details-table :rows="$rows" caption="Report details" />

                @if ($report)
                    <div class="mt-6 flex flex-wrap gap-3">
                        <x-ui.button :href="route('records.certificate.report', $certificate->code)" target="_blank" rel="noopener">
                            View the report{{ $report->isPdf() ? ' (PDF)' : '' }}
                        </x-ui.button>
                    </div>
                @endif
            </div>

            @if ($image)
                <figure class="lg:col-span-2">
                    <img src="{{ route('records.certificate.image', [$certificate->code, $imageFallback]) }}"
                         @if ($imageVariants->isNotEmpty())
                             srcset="{{ $imageVariants->map(fn ($d) => route('records.certificate.image', [$certificate->code, $d->variant]).' '.$d->width.'w')->implode(', ') }}"
                             sizes="(min-width: 1024px) 28rem, 100vw"
                         @endif
                         alt="{{ $image->alt_text ?: 'Item covered by certificate '.$certificate->code }}"
                         class="h-auto w-full rounded-sm border border-line bg-ivory" loading="lazy" decoding="async">
                </figure>
            @endif
        </div>

        <p class="mt-12 text-sm text-muted">
            Checking another item? <a class="link" href="{{ route('records.search') }}">Search another number</a>.
        </p>
    </section>
</x-layouts.site>
