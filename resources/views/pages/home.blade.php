<x-layouts.site>
    {{-- Foundation placeholder. The full Home page is built in the public-pages phase. --}}
    <section class="surface-dark bg-charcoal">
        <div class="container-site py-20 sm:py-28">
            <p class="eyebrow">CIL India</p>
            <div class="hairline mt-3"></div>
            <h1 class="mt-6 max-w-3xl text-4xl leading-tight text-paper sm:text-6xl">{{ config('cil.tagline') }}</h1>
            <p class="mt-6 max-w-xl text-lg text-muted-on-dark">
                <x-ui.pending-content>home introduction</x-ui.pending-content>
            </p>
        </div>
    </section>

    <section id="search" class="bg-ivory">
        <div class="container-site py-16">
            <x-ui.section-heading eyebrow="Verify" title="Find a report or product video">
                Enter the code printed on your CIL certificate or card.
            </x-ui.section-heading>
            <form class="mt-8 flex max-w-xl flex-col gap-3 sm:flex-row" onsubmit="return false">
                <label for="code" class="sr-only">Certificate or video code</label>
                <x-ui.input name="code" placeholder="e.g. 2026082219" inputmode="numeric" autocomplete="off" disabled />
                <x-ui.button type="submit" disabled class="shrink-0">Search</x-ui.button>
            </form>
            <p class="mt-3 text-sm text-muted">Search goes live in the records phase.</p>
        </div>
    </section>
</x-layouts.site>
