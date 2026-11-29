{{-- Certificate / video code search. Plain GET form: works without JavaScript. --}}
@props(['code' => null, 'id' => 'verify-code'])
<form method="get" action="{{ route('records.search') }}" role="search" {{ $attributes->class('flex max-w-xl flex-col gap-3 sm:flex-row') }}>
    <label for="{{ $id }}" class="sr-only">Certificate or video code</label>
    <x-ui.input name="code" :id="$id" :value="$code" placeholder="e.g. 2026082219" autocomplete="off"
        autocapitalize="characters" spellcheck="false" maxlength="64" required aria-describedby="{{ $id }}-hint" />
    <x-ui.button type="submit" class="shrink-0">Search</x-ui.button>
</form>
<p id="{{ $id }}-hint" class="mt-3 text-sm text-muted">Enter the number printed on your report or product card.</p>
