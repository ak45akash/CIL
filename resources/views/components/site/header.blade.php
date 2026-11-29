@php
    $items = config('cil.navigation');
    $isActive = fn (string $path): bool => $path === '/' ? request()->is('/') : request()->is(ltrim($path, '/'), ltrim($path, '/').'/*');
@endphp
<header x-data="{ open: false }" @keydown.escape.window="open = false"
        class="sticky top-0 z-40 border-b border-line bg-paper/95 backdrop-blur supports-[backdrop-filter]:bg-paper/85">
    <div class="container-site flex h-18 items-center justify-between gap-6">
        <a href="{{ url('/') }}" class="shrink-0 py-2" aria-label="CIL India home">
            <x-site.logo />
        </a>

        <nav aria-label="Main" class="hidden lg:block">
            <ul class="flex items-center gap-7 text-sm font-medium">
                @foreach ($items as $item)
                    @php $active = $isActive($item['path']); @endphp
                    <li>
                        <a href="{{ url($item['path']) }}"
                           @if ($active) aria-current="page" @endif
                           @class([
                               'relative py-2 transition-colors hover:text-gold-deep',
                               'after:absolute after:inset-x-0 after:-bottom-0.5 after:h-px after:bg-gold after:content-[\'\']' => $active,
                               'text-ink' => $active,
                               'text-charcoal/80' => ! $active,
                           ])>{{ $item['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="hidden lg:block">
            @if (config('cil.search_enabled') || ! app()->isProduction())
                <x-ui.button href="{{ url('/#search') }}" size="sm">Verify a report</x-ui.button>
            @else
                <x-ui.button href="{{ url(config('cil.pages.contact.path')) }}" size="sm">Contact us</x-ui.button>
            @endif
        </div>

        <button type="button" class="-mr-2 inline-flex size-11 items-center justify-center rounded text-ink lg:hidden"
                @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-nav">
            <span class="sr-only">Menu</span>
            <svg x-show="!open" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            <svg x-show="open" x-cloak class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    <nav id="mobile-nav" aria-label="Main" x-show="open" x-cloak x-transition.opacity class="border-t border-line bg-paper lg:hidden">
        <ul class="container-site flex flex-col py-3">
            @foreach ($items as $item)
                @php $active = $isActive($item['path']); @endphp
                <li>
                    <a href="{{ url($item['path']) }}" @if ($active) aria-current="page" @endif
                       @class(['block border-l-2 py-3 pl-4 text-base', 'border-gold font-medium text-ink' => $active, 'border-transparent text-charcoal' => ! $active])>
                        {{ $item['label'] }}
                    </a>
                </li>
            @endforeach
            @if (config('cil.search_enabled') || ! app()->isProduction())
                <li class="pt-3"><x-ui.button href="{{ url('/#search') }}" class="w-full">Verify a report</x-ui.button></li>
            @endif
        </ul>
    </nav>
</header>
