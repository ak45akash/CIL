{{-- Search goes live with the records phase; until then it only shows outside production. --}}
@if (config('cil.search_enabled') || ! app()->isProduction())
    <section id="search" class="border-y border-line bg-ivory">
        <div class="container-site py-16">
            <x-sections.heading :data="array_merge(['eyebrow' => 'Verify', 'heading' => 'Check a report or product video'], array_filter($data))" />
            <form class="mt-8 flex max-w-xl flex-col gap-3 sm:flex-row" method="get" action="#" role="search" data-reveal>
                <label for="verify-code" class="sr-only">Certificate or video code</label>
                <x-ui.input name="code" id="verify-code" placeholder="e.g. 2026082219" inputmode="numeric" autocomplete="off" :disabled="! config('cil.search_enabled')" />
                <x-ui.button type="submit" class="shrink-0" :disabled="! config('cil.search_enabled')">Search</x-ui.button>
            </form>
            @unless (config('cil.search_enabled'))
                <p class="mt-3 text-sm text-warning">Not live yet: search opens once certificate and video records are added.</p>
            @endunless
        </div>
    </section>
@endif
