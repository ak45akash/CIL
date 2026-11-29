@php /** @var \App\Models\Media\MediaFile $record */ $record = $getRecord(); @endphp
<div class="overflow-hidden rounded-lg bg-gray-50 dark:bg-white/5 ring-1 ring-gray-950/5 dark:ring-white/10">
    @if ($record->isImage())
        @php $best = $record->bestDerivative(1024); @endphp
        <img src="{{ $record->previewUrl($best?->variant ?? 'original') }}" alt="{{ $record->alt_text }}"
             class="mx-auto max-h-[28rem] w-auto object-contain" loading="lazy">
    @elseif ($record->isVideo())
        <video controls preload="metadata" class="mx-auto max-h-[28rem] w-full bg-black"
               @if ($record->derivative('poster')) poster="{{ $record->previewUrl('poster') }}" @endif>
            <source src="{{ $record->previewUrl('original') }}" type="{{ $record->mime_type }}">
        </video>
    @elseif ($record->isPdf())
        <iframe src="{{ $record->previewUrl('original') }}" title="{{ $record->title }}" class="h-[32rem] w-full bg-white"></iframe>
    @endif
</div>
@if ($record->is_public && ! $record->trashed())
    <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
        Public link:
        <a href="{{ $record->publicUrl() }}" target="_blank" rel="noopener" class="break-all font-medium text-primary-600 dark:text-primary-400 underline">{{ $record->publicUrl() }}</a>
    </p>
@endif
