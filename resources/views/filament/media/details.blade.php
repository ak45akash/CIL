@php
    /** @var \App\Models\Media\MediaFile $record */
    $record = $getRecord();
    $rows = array_filter([
        'Media ID' => $record->uuid,
        'Original file name' => $record->original_filename,
        'Type' => $record->kind->label().' ('.$record->mime_type.')',
        'Size' => \Illuminate\Support\Number::fileSize($record->size_bytes, precision: 2),
        'Dimensions' => $record->width ? "{$record->width} × {$record->height} px" : null,
        'Duration' => $record->duration_seconds ? gmdate($record->duration_seconds >= 3600 ? 'H:i:s' : 'i:s', (int) round($record->duration_seconds)) : null,
        'SHA-256 checksum' => $record->sha256,
        'Uploaded' => $record->created_at?->format('d M Y, H:i'),
        'Uploaded by' => $record->uploader?->name,
        'Processing' => $record->processing_status->label(),
    ]);
    $derivatives = $record->responsiveDerivatives();
@endphp
<dl class="divide-y divide-gray-100 dark:divide-white/10 text-sm">
    @foreach ($rows as $label => $value)
        <div class="grid grid-cols-5 gap-2 py-2">
            <dt class="col-span-2 text-gray-500 dark:text-gray-400">{{ $label }}</dt>
            <dd @class(['col-span-3 text-gray-950 dark:text-white', 'break-all font-mono text-xs' => in_array($label, ['SHA-256 checksum', 'Media ID'])])>{{ $value }}</dd>
        </div>
    @endforeach
</dl>
@if ($record->processing_error)
    <div class="mt-3 rounded-md bg-danger-50 dark:bg-danger-400/10 p-3 text-sm text-danger-700 dark:text-danger-400">{{ $record->processing_error }}</div>
@endif
@if ($derivatives->isNotEmpty() || $record->derivative('poster'))
    <p class="mt-4 text-sm font-medium text-gray-950 dark:text-white">Web copies</p>
    <p class="text-xs text-gray-500 dark:text-gray-400">Generated for fast loading. The original above is never changed.</p>
    <ul class="mt-2 space-y-1 text-xs text-gray-600 dark:text-gray-400">
        @foreach ($derivatives->push($record->derivative('poster'))->filter() as $d)
            <li>{{ $d->variant === 'poster' ? 'Poster frame' : $d->width.' px wide' }} · {{ \Illuminate\Support\Number::fileSize($d->size_bytes, precision: 1) }} · {{ $d->mime_type }}</li>
        @endforeach
    </ul>
@endif
