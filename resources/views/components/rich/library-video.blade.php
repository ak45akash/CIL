<figure class="my-10">
    <x-media.video :media="$media" class="rounded-sm" />
    @if ($caption ?? $media->caption)
        <figcaption class="mt-3 text-center text-sm text-muted">{{ $caption ?? $media->caption }}</figcaption>
    @endif
</figure>
