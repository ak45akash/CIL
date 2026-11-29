@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'noindex' => false,
    'ogType' => 'website',
    'ogImage' => null,      // MediaFile; falls back to the brand mark
    'fullTitle' => null,    // use exactly this <title> (e.g. an SEO title)
])
@php
    $fullTitle ??= $title ? $title.' | '.config('app.name') : config('app.name').' — '.config('cil.tagline');
    $ogImageDerivative = $ogImage?->bestDerivative(1200);
    $ogImageUrl = $ogImage
        ? $ogImage->publicUrl($ogImageDerivative?->variant ?? 'original')
        : asset('images/brand/cil-mark-512.png');
    $description ??= config('cil.tagline');
    $canonical ??= url()->current();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImageUrl }}">
    @if ($ogImage)
        <meta property="og:image:width" content="{{ $ogImageDerivative?->width ?? $ogImage->width }}">
        <meta property="og:image:height" content="{{ $ogImageDerivative?->height ?? $ogImage->height }}">
        @if ($ogImage->alt_text)<meta property="og:image:alt" content="{{ $ogImage->alt_text }}">@endif
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <meta name="theme-color" content="#171717">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }} blog" href="{{ route('blog.feed') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-paper focus:px-4 focus:py-2 focus:text-ink focus:shadow-lg">
        Skip to content
    </a>

    <x-site.header />

    <main id="main" class="flex-1" tabindex="-1">
        {{ $slot }}
    </main>

    <x-site.footer />
</body>
</html>
