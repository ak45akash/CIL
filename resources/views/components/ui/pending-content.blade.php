{{-- Marks copy that still needs CIL approval. Visible only outside production. --}}
@unless (app()->isProduction())
    <span {{ $attributes->class('inline-flex items-center rounded-sm border border-dashed border-warning/50 bg-warning-soft px-2 py-0.5 text-xs font-medium text-warning') }}>
        Awaiting approved copy{{ $slot->isNotEmpty() ? ': '.$slot : '' }}
    </span>
@endunless
