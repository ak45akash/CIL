{{-- Supplied CIL logo, trimmed of transparent padding only. Never recolour or stretch it. --}}
@props(['height' => 'h-9'])
<img
    src="{{ asset('images/brand/cil-logo.webp') }}"
    srcset="{{ asset('images/brand/cil-logo.webp') }} 1x, {{ asset('images/brand/cil-logo@2x.webp') }} 2x"
    width="186" height="48"
    alt="CIL India"
    {{ $attributes->class([$height, 'w-auto']) }}
>
