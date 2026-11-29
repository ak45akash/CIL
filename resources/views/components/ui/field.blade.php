{{-- Label + control + hint + error, wired for screen readers. Pass the control as the slot or use x-ui.input. --}}
@props(['label', 'for', 'hint' => null, 'error' => null, 'required' => false])
@php $error ??= $errors->first($for); @endphp
<div {{ $attributes->class('space-y-1.5') }}>
    <label for="{{ $for }}" class="block text-sm font-medium text-ink">
        {{ $label }}@if ($required)<span class="text-danger" aria-hidden="true"> *</span>@endif
    </label>
    {{ $slot }}
    @if ($hint && ! $error)
        <p id="{{ $for }}-hint" class="text-sm text-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $for }}-error" class="text-sm text-danger">{{ $error }}</p>
    @endif
</div>
