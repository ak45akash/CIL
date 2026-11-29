{{--
    Responsive public image from the media library.
    <x-media.image :media="$post->featuredMedia" sizes="(min-width: 1024px) 50vw, 100vw" class="..." />
    Renders nothing for private/trashed files. Width/height prevent layout shift.
--}}
@props(['media', 'sizes' => '100vw', 'eager' => false, 'alt' => null])
@if ($media && $media->is_public && ! $media->trashed() && $media->isImage())
    @php
        $derivatives = $media->responsiveDerivatives();
        $fallback = $derivatives->isNotEmpty() ? $media->bestDerivative(1024) : null;
        $src = $fallback ? $media->publicUrl($fallback->variant) : $media->publicUrl();
        $srcset = $derivatives->map(fn ($d) => $media->publicUrl($d->variant).' '.$d->width.'w')->implode(', ');
    @endphp
    <img src="{{ $src }}"
         @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif
         width="{{ $fallback?->width ?? $media->width }}" height="{{ $fallback?->height ?? $media->height }}"
         alt="{{ $alt ?? $media->alt_text ?? '' }}"
         loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async"
         @if ($eager) fetchpriority="high" @endif
         {{ $attributes }}>
@endif
