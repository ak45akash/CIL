<div class="space-y-6">
    {{-- Keep the normal page heading and actions (Add lead, Import, Download);
         overriding the header would otherwise hide them. --}}
    <x-filament-panels::header
        :actions="$this->getCachedHeaderActions()"
        heading="Leads"
    />

<div class="rounded-xl bg-amber-50 p-4 shadow-sm ring-2 ring-amber-500/60 dark:bg-gray-900 dark:ring-amber-400/50 sm:p-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <label for="lead-sub-firm" class="text-lg font-bold text-gray-950 dark:text-white">
                Select firm
            </label>
            <p class="text-sm text-gray-700 dark:text-gray-300">
                The leads are the same for both firms. You are viewing
                <strong>{{ $this->selectedFirm()->label() }}</strong> status, follow-ups and comments.
                Pick the other firm here to see its side.
            </p>
        </div>
        <div class="relative w-full shrink-0 sm:w-72">
            <select
                id="lead-sub-firm"
                wire:model.live="firm"
                class="w-full appearance-none rounded-lg border-2 border-amber-500 bg-white px-4 py-3 pr-11 text-lg font-bold text-gray-950 shadow-sm focus:border-amber-600 focus:ring-amber-500 dark:border-amber-400 dark:bg-gray-800 dark:text-white"
            >
                @foreach (\App\Enums\SubFirm::options() as $value => $label)
                    <option value="{{ $value }}" @selected($this->firm === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <svg class="pointer-events-none absolute right-3 top-1/2 h-6 w-6 -translate-y-1/2 text-gray-700 dark:text-gray-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
            </svg>
        </div>
    </div>
</div>
</div>
