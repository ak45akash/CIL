@php $items = array_values(array_filter(array_column($data['items'] ?? [], 'title'))); @endphp
@if ($items)
    {{-- Scrolling services strip. Pure CSS animation; pauses on hover and is
         still for reduced-motion visitors (global CSS). The duplicate list
         is decorative, hidden from assistive tech. --}}
    <div class="marquee overflow-hidden border-y border-gold-highlight/25 bg-ivory py-4" aria-label="{{ implode(', ', $items) }}">
        <div class="marquee-track flex w-max items-center gap-10 pr-10">
            @foreach ([false, true] as $duplicate)
                <ul class="flex items-center gap-10" @if ($duplicate) aria-hidden="true" @endif>
                    @foreach ($items as $item)
                        <li class="flex items-center gap-10 whitespace-nowrap font-display text-lg tracking-wide text-ink/80">
                            {{ $item }}
                            <span class="text-gold-highlight" aria-hidden="true">◆</span>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>
@endif
