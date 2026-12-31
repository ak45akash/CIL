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
    <script src="{{ asset('js/theme-init.js') }}"></script>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }} blog" href="{{ route('blog.feed') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body class="copy-protected flex min-h-dvh flex-col" data-copy-protection>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-paper focus:px-4 focus:py-2 focus:text-ink focus:shadow-lg">
        Skip to content
    </a>

    <x-site.header />

    <main id="main" class="flex-1" tabindex="-1">
        {{ $slot }}
    </main>

    <x-site.footer />

    {{-- Floating WhatsApp button: fixed bottom-right on every public page.
         Number comes from Site settings (dummy invalid until Akash supplies
         the real one, so it can never message a stranger by mistake). --}}
    @if (app(\App\Support\SiteSettings::class)->whatsappUrl())
        <a href="{{ app(\App\Support\SiteSettings::class)->whatsappUrl() }}" target="_blank" rel="noopener noreferrer"
           aria-label="Chat with CIL India on WhatsApp"
           class="whatsapp-float fixed bottom-5 right-5 z-50 inline-flex h-14 w-14 items-center justify-center rounded-full bg-[#1faa55] text-white shadow-[0_14px_30px_-10px_rgba(0,0,0,0.55)] transition-transform duration-300 hover:-translate-y-1 focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-gold-highlight sm:bottom-6 sm:right-6">
            <svg viewBox="0 0 24 24" fill="currentColor" class="h-7 w-7" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21c5.46 0 9.9-4.45 9.9-9.91C21.94 6.45 17.5 2 12.04 2Zm0 18.13a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.2 8.2 0 0 1-1.26-4.38c0-4.54 3.7-8.23 8.24-8.23 4.54 0 8.23 3.69 8.23 8.23 0 4.55-3.69 8.24-8.23 8.24Zm4.52-6.16c-.25-.13-1.47-.72-1.69-.8-.23-.09-.4-.13-.56.12-.17.25-.64.8-.78.97-.15.16-.29.18-.54.06-.25-.13-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.51.11-.11.25-.29.37-.43.12-.15.16-.25.25-.41.08-.17.04-.31-.02-.43-.07-.13-.56-1.35-.77-1.85-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.85-.86 2.07 0 1.22.89 2.4 1.01 2.56.13.17 1.75 2.67 4.24 3.74.59.26 1.05.41 1.41.52.6.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.14-1.18-.06-.1-.22-.16-.47-.28Z"/></svg>
        </a>
    @endif
</body>
</html>
