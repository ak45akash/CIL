<div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <label for="lead-sub-firm" class="text-base font-semibold text-gray-950 dark:text-white">
                Showing leads for
            </label>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                The leads are the same for both sub-firms. Status, follow-up and comments below are for the sub-firm you pick here.
            </p>
        </div>
        <select
            id="lead-sub-firm"
            wire:model.live="firm"
            class="w-full rounded-lg border-gray-300 bg-white px-4 py-3 text-base font-semibold text-gray-950 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-white/10 dark:bg-gray-800 dark:text-white sm:w-64"
        >
            @foreach (\App\Enums\SubFirm::options() as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>
