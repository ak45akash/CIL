@props(['name' => 'gem'])
{{-- Small original line icons (stroke only, currentColor). Decorative. --}}
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" {{ $attributes }}>
    @switch($name)
        @case('ring')
            <circle cx="12" cy="15" r="6" />
            <path d="M9 9.5 12 4l3 5.5M9.5 6.5h5" />
            @break
        @case('eye')
            <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" />
            <circle cx="12" cy="12" r="3.2" />
            @break
        @case('video')
            <rect x="2.5" y="6" width="13" height="12" rx="2" />
            <path d="m15.5 10.5 6-3.5v10l-6-3.5" />
            @break
        @case('shield')
            <path d="M12 3 5 5.5v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10v-5L12 3Z" />
            <path d="m9 11.5 2.2 2.2L15.5 9.5" />
            @break
        @case('tag')
            <path d="M3.5 3.5H12L20.5 12a2 2 0 0 1 0 2.8l-5.7 5.7a2 2 0 0 1-2.8 0L3.5 12V3.5Z" />
            <circle cx="8" cy="8" r="1.6" />
            @break
        @case('tool')
            <path d="M14.5 6.5a4 4 0 0 1 5.3-3.7l-2.9 2.9 1.6 2.4 3.3-.7a4 4 0 0 1-5.2 3.4L7 20.2a2 2 0 0 1-2.8-2.8l9.4-9.4a4 4 0 0 1 .9-1.5Z" />
            @break
        @case('lab')
            <path d="M10 3h4M11 3v5.2L5.8 18a2 2 0 0 0 1.8 3h8.8a2 2 0 0 0 1.8-3L13 8.2V3" />
            <path d="M8.2 14h7.6" />
            @break
        @case('check')
            <circle cx="12" cy="12" r="9" />
            <path d="m8.2 12.4 2.6 2.6 5-5.4" />
            @break
        @case('award')
            <circle cx="12" cy="9.5" r="5.5" />
            <path d="m8.8 14-1.6 7 4.8-2.6L16.8 21l-1.6-7" />
            @break
        @case('search')
            <circle cx="11" cy="11" r="7" />
            <path d="m16.5 16.5 5 5" />
            @break
        @case('send')
            <path d="M21 3 10.5 13.5M21 3l-6.8 18-3.7-7.5L3 9.8 21 3Z" />
            @break
        @case('doc')
            <path d="M6 2.5h8L19 7.5v14H6v-19Z" />
            <path d="M14 2.5v5h5M9 13h6M9 17h6" />
            @break
        @case('stone')
            <path d="M12 3 20 9l-8 12L4 9l8-6Z" />
            <path d="M4 9h16M12 21 8.5 9 12 3l3.5 6L12 21" />
            @break
        @case('phone')
            <path d="M5 4h4l1.5 4.5L8 10a12 12 0 0 0 6 6l1.5-2.5L20 15v4a1.5 1.5 0 0 1-1.7 1.5C10.5 19.6 4.4 13.5 3.5 5.7A1.5 1.5 0 0 1 5 4Z" />
            @break
        @case('chat')
            <path d="M21 12a9 9 0 1 1-4-7.5L21 4l-1 3.8c.6 1.3 1 2.7 1 4.2Z" />
            <path d="M8.5 10.5c.5 2.5 2.5 4.5 5 5l1.5-1.5 3 1v2.5c-5.5.5-11.5-5.5-11-11h2.5l1 3-2 1Z" />
            @break
        @default
            {{-- gem --}}
            <path d="M7 3.5h10L21 9l-9 11.5L3 9l4-5.5Z" />
            <path d="M3 9h18M12 20.5 8.5 9 12 3.5 15.5 9 12 20.5" />
    @endswitch
</svg>
