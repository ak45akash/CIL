@props(['name', 'id' => null, 'rows' => 5, 'hasError' => null])
@php
    $id ??= $name;
    $hasError ??= $errors->has($name);
@endphp
<textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}"
    @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
    {{ $attributes->class([
        'block w-full rounded-sm border bg-paper px-3.5 py-3 text-base text-ink placeholder:text-muted/70 transition-colors',
        'focus:border-gold focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-gold',
        'border-danger' => $hasError,
        'border-line hover:border-charcoal/40' => ! $hasError,
    ]) }}>{{ old($name, $slot) }}</textarea>
