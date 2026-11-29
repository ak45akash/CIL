{{-- Public video from the media library, with poster frame and no autoplay. --}}
@props(['media', 'label' => null])
@if ($media && $media->is_public && ! $media->trashed() && $media->isVideo())
    <video controls playsinline preload="metadata"
           @if ($media->derivative('poster')) poster="{{ $media->publicUrl('poster') }}" @endif
           @if ($media->width) width="{{ $media->width }}" height="{{ $media->height }}" @endif
           aria-label="{{ $label ?? $media->alt_text ?? $media->title }}"
           {{ $attributes->class('h-auto w-full bg-ink') }}>
        <source src="{{ $media->publicUrl() }}" type="{{ $media->mime_type }}">
        Your browser can't play this video. <a href="{{ $media->publicUrl() }}">Download it</a>.
    </video>
@endif
