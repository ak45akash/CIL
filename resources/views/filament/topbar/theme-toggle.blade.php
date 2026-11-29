{{-- One-click light/dark toggle. Filament's dark-mode script listens for "theme-changed" and remembers the choice. --}}
<button
    type="button"
    x-data
    x-on:click="$dispatch('theme-changed', $store.theme === 'dark' ? 'light' : 'dark')"
    x-bind:aria-label="$store.theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
    x-bind:title="$store.theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
    aria-label="Switch between light and dark mode"
    data-theme-toggle
    class="fi-icon-btn fi-size-md flex h-9 w-9 items-center justify-center rounded-lg text-gray-500 outline-none transition hover:bg-gray-50 hover:text-gray-700 focus-visible:ring-2 focus-visible:ring-primary-600 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-200"
>
    <span x-show="$store.theme !== 'dark'">
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedMoon) }}
    </span>
    <span x-show="$store.theme === 'dark'" x-cloak>
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedSun) }}
    </span>
</button>
