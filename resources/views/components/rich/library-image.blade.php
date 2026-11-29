{{-- Rendered inside article bodies. All values are escaped by Blade. --}}
<figure @class([
    'my-10',
    'mx-auto max-w-md' => $width === 'small',
    'lg:-mx-16' => $width === 'wide',
])>
    <x-media.image :media="$media" :alt="$alt"
        sizes="{{ $width === 'wide' ? '(min-width: 1024px) 60rem, 100vw' : ($width === 'small' ? '28rem' : '(min-width: 768px) 46rem, 100vw') }}"
        class="h-auto w-full rounded-sm" />
    @if ($caption ?? $media->caption)
        <figcaption class="mt-3 text-center text-sm text-muted">{{ $caption ?? $media->caption }}</figcaption>
    @endif
</figure>
