{{-- Supplied CIL logo, trimmed of transparent padding only. Never recolour or stretch it.
     variant="dark" is the reversed (white wordmark, same gold) version for dark surfaces. --}}
@props(['height' => 'h-9', 'variant' => 'light'])
@if ($variant === 'dark')
    <img
        src="{{ asset('images/brand/cil-logo-dark.png') }}"
        width="186" height="48"
        alt="CIL India"
        {{ $attributes->class([$height, 'w-auto']) }}
    >
@else
    <img
        src="{{ asset('images/brand/cil-logo.webp') }}"
        srcset="{{ asset('images/brand/cil-logo.webp') }} 1x, {{ asset('images/brand/cil-logo@2x.webp') }} 2x"
        width="186" height="48"
        alt="CIL India"
        {{ $attributes->class([$height, 'w-auto']) }}
    >
@endif
