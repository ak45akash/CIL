@php
    $items = config('cil.navigation');
    $isActive = fn (string $path): bool => $path === '/' ? request()->is('/') : request()->is(ltrim($path, '/'), ltrim($path, '/').'/*');
@endphp
<header x-data="{ open: false }" @keydown.escape.window="open = false"
        class="sticky top-0 z-40 border-b border-line bg-paper/95 backdrop-blur supports-[backdrop-filter]:bg-paper/85">
    <div class="container-site flex h-18 items-center justify-between gap-6">
        <a href="{{ url('/') }}" class="shrink-0 py-2" aria-label="CIL India home">
            <span class="logo-for-light"><x-site.logo /></span>
            <span class="logo-for-dark"><x-site.logo variant="dark" /></span>
        </a>

        <nav aria-label="Main" class="hidden xl:block">
            <ul class="flex items-center gap-6 text-sm font-medium">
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

        <div class="hidden shrink-0 items-center gap-2.5 xl:flex">
            <div class="relative" x-data="{ themeOpen: false }" @keydown.escape.stop="themeOpen = false" @click.outside="themeOpen = false">
                <button type="button" @click="themeOpen = !themeOpen" :aria-expanded="themeOpen.toString()"
                        aria-haspopup="menu" aria-label="Theme"
                        class="inline-flex h-9 items-center gap-2 rounded-sm border border-line px-3 text-sm font-medium text-charcoal transition-colors hover:border-gold-highlight hover:text-ink">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4.5 w-4.5" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 3.5v17a8.5 8.5 0 0 0 0-17Z" fill="currentColor" stroke="none"/></svg>
                    <span data-theme-label>System</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5 transition-transform" :class="themeOpen && 'rotate-180'" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div x-show="themeOpen" x-cloak x-transition.opacity role="menu" aria-label="Theme"
                     class="absolute right-0 top-full z-50 mt-2 w-44 rounded-md border border-line bg-paper p-1.5 shadow-[0_24px_44px_-24px_rgba(0,0,0,0.45)]">
                    @foreach (['light' => 'Light', 'dark' => 'Dark', 'system' => 'System'] as $value => $label)
                        <button type="button" role="menuitemradio" aria-checked="false" data-theme-option="{{ $value }}"
                                @click="themeOpen = false"
                                class="theme-option flex h-10 w-full items-center justify-between rounded-sm px-3 text-left text-sm font-medium text-charcoal transition-colors hover:bg-ivory">
                            <span>{{ $label }}</span>
                            <span data-theme-check class="hidden text-gold" aria-hidden="true">✓</span>
                        </button>
                    @endforeach
                </div>
            </div>
            @if (\App\Support\Records\RecordLookup::isLive())
                <x-ui.button href="{{ route('records.search') }}" size="sm">Search</x-ui.button>
            @else
                <x-ui.button href="{{ url(config('cil.pages.contact.path')) }}" size="sm">Contact us</x-ui.button>
            @endif
        </div>

        <button type="button" class="-mr-2 inline-flex size-11 items-center justify-center rounded text-ink xl:hidden"
                @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-nav">
            <span class="sr-only">Menu</span>
            <svg x-show="!open" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            <svg x-show="open" x-cloak class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    <nav id="mobile-nav" aria-label="Main" x-show="open" x-cloak x-transition.opacity class="border-t border-line bg-paper xl:hidden">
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
            <li class="pt-4">
                <p class="pb-2 text-xs font-semibold uppercase tracking-(--tracking-eyebrow) text-muted">Theme</p>
                <div class="relative" x-data="{ themeOpen: false }" @keydown.escape.stop="themeOpen = false" @click.outside="themeOpen = false">
                <button type="button" @click="themeOpen = !themeOpen" :aria-expanded="themeOpen.toString()"
                        aria-haspopup="menu" aria-label="Theme"
                        class="inline-flex h-9 items-center gap-2 rounded-sm border border-line px-3 text-sm font-medium text-charcoal transition-colors hover:border-gold-highlight hover:text-ink">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4.5 w-4.5" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 3.5v17a8.5 8.5 0 0 0 0-17Z" fill="currentColor" stroke="none"/></svg>
                    <span data-theme-label>System</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5 transition-transform" :class="themeOpen && 'rotate-180'" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div x-show="themeOpen" x-cloak x-transition.opacity role="menu" aria-label="Theme"
                     class="absolute left-0 top-full z-50 mt-2 w-44 rounded-md border border-line bg-paper p-1.5 shadow-[0_24px_44px_-24px_rgba(0,0,0,0.45)]">
                    @foreach (['light' => 'Light', 'dark' => 'Dark', 'system' => 'System'] as $value => $label)
                        <button type="button" role="menuitemradio" aria-checked="false" data-theme-option="{{ $value }}"
                                @click="themeOpen = false"
                                class="theme-option flex h-10 w-full items-center justify-between rounded-sm px-3 text-left text-sm font-medium text-charcoal transition-colors hover:bg-ivory">
                            <span>{{ $label }}</span>
                            <span data-theme-check class="hidden text-gold" aria-hidden="true">✓</span>
                        </button>
                    @endforeach
                </div>
            </div>
            </li>
            @if (\App\Support\Records\RecordLookup::isLive())
                <li class="pt-3">
                    <x-ui.button href="{{ route('records.search') }}" class="w-full">Search</x-ui.button>
                </li>
            @endif
        </ul>
    </nav>
</header>
