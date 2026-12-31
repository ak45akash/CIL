{{-- Certificate / video code search. Plain GET form to /?s=CODE (the printed-QR
     format); works without JavaScript. --}}
@props(['code' => null, 'id' => 'verify-code', 'dark' => false])
<div {{ $attributes->class('max-w-xl') }}>
    <label for="{{ $id }}" @class(['mb-2 block text-sm font-semibold', 'text-paper' => $dark, 'text-ink' => ! $dark])>Certificate or video code</label>
    <form method="get" action="{{ url('/') }}" role="search" class="flex flex-col gap-3 sm:flex-row">
        <x-ui.input name="s" :id="$id" :value="$code" placeholder="Certificate / Video code" autocomplete="off"
            autocapitalize="characters" spellcheck="false" maxlength="64" required aria-describedby="{{ $id }}-hint"
            @class(['border-white/25 bg-white/10 text-white placeholder:text-white/55 focus:border-gold-highlight' => $dark]) />
        <x-ui.button type="submit" class="shrink-0">Search</x-ui.button>
    </form>
    <p id="{{ $id }}-hint" @class(['mt-3 text-sm', 'text-muted-on-dark' => $dark, 'text-muted' => ! $dark])>Enter the number printed on your report or product card.</p>
</div>
