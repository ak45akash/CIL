@php $contact = array_filter(config('cil.contact')); @endphp
<footer class="surface-dark bg-charcoal text-muted-on-dark">
    <div class="container-site grid gap-10 py-14 md:grid-cols-12">
        <div class="md:col-span-5">
            {{-- The logo's wordmark is black, so it sits on a white plate on dark surfaces. --}}
            <a href="{{ url('/') }}" class="inline-block rounded-sm bg-paper px-4 py-3" aria-label="CIL India home">
                <x-site.logo height="h-8" />
            </a>
            <p class="mt-5 max-w-sm text-sm leading-relaxed">{{ config('cil.tagline') }}</p>
        </div>

        <nav aria-label="Footer" class="md:col-span-3">
            <p class="eyebrow">Explore</p>
            <ul class="mt-4 space-y-2.5 text-sm">
                @foreach (config('cil.navigation') as $item)
                    <li><a href="{{ url($item['path']) }}" class="transition-colors hover:text-paper">{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="md:col-span-4">
            <p class="eyebrow">Contact</p>
            @if ($contact)
                <ul class="mt-4 space-y-2.5 text-sm">
                    @isset($contact['email'])<li><a class="link" href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></li>@endisset
                    @isset($contact['phone'])<li><a class="link" href="tel:{{ preg_replace('/[^+\d]/', '', $contact['phone']) }}">{{ $contact['phone'] }}</a></li>@endisset
                    @isset($contact['address'])<li class="leading-relaxed">{{ $contact['address'] }}</li>@endisset
                </ul>
            @else
                <p class="mt-4 text-sm"><a class="link" href="{{ url('/contact') }}">Send us an enquiry</a></p>
            @endif
        </div>
    </div>
    <div class="border-t border-paper/10">
        <div class="container-site flex flex-col gap-2 py-6 text-xs sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ now()->year }} CIL India. All rights reserved.</p>
        </div>
    </div>
</footer>
