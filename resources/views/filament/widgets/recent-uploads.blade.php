<x-filament-widgets::widget>
    <x-filament::section heading="Recent uploads">
        @php $files = $this->files(); @endphp
        @if ($files->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">No files uploaded yet.</p>
        @else
            <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($files as $file)
                    <li>
                        <a href="{{ \App\Filament\Resources\MediaFiles\MediaFileResource::getUrl('edit', ['record' => $file]) }}" class="group block">
                            <img src="{{ $file->thumbnailUrl() ?? asset('images/admin/placeholder-'.($file->isPdf() ? 'pdf' : ($file->isVideo() ? 'video' : 'file')).'.svg') }}"
                                 alt="" loading="lazy" class="aspect-[4/3] w-full rounded-md object-cover ring-1 ring-gray-950/5 dark:ring-white/10">
                            <span class="mt-1.5 block truncate text-xs font-medium text-gray-950 dark:text-white group-hover:text-primary-600 dark:group-hover:text-primary-400">{{ $file->title }}</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $file->created_at->diffForHumans() }}{{ $file->uploader ? ' · '.$file->uploader->name : '' }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
