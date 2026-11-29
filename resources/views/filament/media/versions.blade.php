@php /** @var \App\Models\Media\MediaFile $record */ $record = $getRecord(); @endphp
<ul class="divide-y divide-gray-100 dark:divide-white/10 text-sm">
    @foreach ($record->versions()->with('replacedBy')->get() as $version)
        <li class="py-2">
            <p class="font-medium text-gray-950 dark:text-white">{{ $version->original_filename }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Replaced {{ $version->replaced_at->format('d M Y, H:i') }}{{ $version->replacedBy ? ' by '.$version->replacedBy->name : '' }}
                · {{ \Illuminate\Support\Number::fileSize($version->size_bytes, precision: 1) }}
            </p>
            <p class="break-all font-mono text-[11px] text-gray-400 dark:text-gray-500">SHA-256 {{ $version->sha256 }}</p>
        </li>
    @endforeach
</ul>
