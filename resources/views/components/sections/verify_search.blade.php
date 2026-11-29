{{-- Search box section. Hidden in production until CIL_SEARCH_ENABLED is set. --}}
@if (\App\Support\Records\RecordLookup::isLive())
    <section id="search" class="border-y border-line bg-ivory">
        <div class="container-site py-16">
            <x-sections.heading :data="array_merge(['eyebrow' => 'Verify', 'heading' => 'Check a report or product video'], array_filter($data))" />
            <div class="mt-8" data-reveal>
                <x-records.search-form :id="'verify-code-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6))" />
            </div>
        </div>
    </section>
@endif
