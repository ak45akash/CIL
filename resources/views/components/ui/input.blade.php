@props(['name', 'id' => null, 'type' => 'text', 'value' => null, 'hasError' => null])
@php
    $id ??= $name;
    $hasError ??= $errors->has($name);
@endphp
<input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" value="{{ old($name, $value) }}"
    @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
    {{ $attributes->class([
        'block h-11 w-full rounded-sm border bg-paper px-3.5 text-base text-ink placeholder:text-muted/70 transition-colors',
        'focus:border-gold focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-gold',
        'disabled:cursor-not-allowed disabled:bg-ivory disabled:text-muted',
        'border-danger' => $hasError,
        'border-line hover:border-charcoal/40' => ! $hasError,
    ]) }}>
