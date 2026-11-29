<section class="bg-ivory py-16 sm:py-24">
    <div class="container-site">
        <x-sections.heading :data="$data" />
        <ul class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($data['items'] ?? [] as $doc)
                @php $file = $media->get((int) ($doc['media_id'] ?? 0)); @endphp
                @continue(! $file)
                <li class="flex flex-col rounded-sm border border-line bg-paper p-6" data-reveal>
                    <div class="flex items-start justify-between gap-4">
                        <h3 class="text-lg leading-snug">{{ $doc['title'] ?? $file->title }}</h3>
                        <x-ui.badge tone="gold" class="shrink-0">Sample</x-ui.badge>
                    </div>
                    @if (filled($doc['description'] ?? null))
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $doc['description'] }}</p>
                    @endif
                    <p class="mt-4 text-xs text-muted">{{ $file->isPdf() ? 'PDF' : 'Image' }} · {{ $file->humanSize() }}</p>
                    <div class="mt-auto flex gap-4 pt-5 text-sm">
                        <a href="{{ $file->publicUrl() }}" target="_blank" rel="noopener" class="link">View sample<span class="sr-only">: {{ $doc['title'] ?? $file->title }}</span></a>
                        <a href="{{ $file->publicUrl() }}" download class="link">Download</a>
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="mt-6 text-sm text-muted">Samples are for illustration only and do not describe a real item.</p>
    </div>
</section>
