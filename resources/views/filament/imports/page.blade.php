<x-filament-panels::page>
    @php
        $run = $this->run();
        $outcomes = [
            'create' => ['New', 'success'], 'update' => ['Update', 'info'], 'skip' => ['Skipped', 'gray'],
            'error' => ['Error', 'danger'], 'note' => ['Note', 'warning'],
        ];
    @endphp

    @if (! $run)
        <x-filament::section heading="1. Prepare your file" collapsible>
            <ol class="list-decimal space-y-1.5 pl-5 text-sm text-gray-700 dark:text-gray-300">
                <li>Download the <a href="{{ $this->templateUrl() }}" class="font-medium text-primary-600 dark:text-primary-400 underline">CSV template</a> (one sample row; delete it before importing) and the <a href="{{ $this->guideUrl() }}" class="text-primary-600 dark:text-primary-400 underline">field guide</a>.</li>
                @foreach ($this->instructions() as $step)
                    <li>{!! $step !!}</li>
                @endforeach
                <li>Nothing is saved until you have checked the file and clicked Import.</li>
            </ol>
        </x-filament::section>

        <x-filament::section heading="2. Upload and check">
            <form wire:submit="check" class="space-y-6">
                {{ $this->form }}
                <x-filament::button type="submit" icon="heroicon-o-magnifying-glass">Check file</x-filament::button>
            </form>
        </x-filament::section>
    @else
        <x-filament::section :heading="($run->status === 'completed' ? 'Import #'.$run->id.' finished: ' : 'Check results: ').$run->original_filename">
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-5">
                @foreach ([
                    'Rows' => $run->total_rows,
                    $run->status === 'completed' ? 'Created' : 'Will be created' => $run->created_count,
                    $run->status === 'completed' ? 'Updated' : 'Will be updated' => $run->updated_count,
                    'Skipped' => $run->skipped_count,
                    'With errors' => $run->failed_count,
                ] as $label => $count)
                    <div class="rounded-lg bg-gray-50 dark:bg-white/5 p-3 ring-1 ring-gray-950/5 dark:ring-white/10">
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</p>
                        <p class="text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($count) }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                Mode: {{ $run->mode === 'update' ? 'update existing '.$this->recordNoun().'s' : 'add new only (existing ones skipped)' }}.
                @if ($run->status === 'previewed' && $run->failed_count)
                    Rows with errors will not be imported. Fix them and import the error file again afterwards.
                @endif
            </p>

            <div class="mt-5 flex flex-wrap gap-3">
                @if ($run->status === 'previewed' && ($run->created_count + $run->updated_count) > 0)
                    <x-filament::button wire:click="import" wire:confirm="Import {{ $run->created_count + $run->updated_count }} row(s) now?" icon="heroicon-o-arrow-down-tray">
                        Import {{ $run->created_count + $run->updated_count }} row(s)
                    </x-filament::button>
                @endif
                @if ($run->failed_count)
                    <x-filament::button tag="a" :href="route('admin.imports.errors', $run)" color="gray" icon="heroicon-o-document-arrow-down">Download rows with errors (CSV)</x-filament::button>
                @endif
                @if ($run->status === 'completed')
                    <x-filament::button tag="a" :href="$this->importedListUrl($run)" color="gray">View imported {{ $this->recordNoun() }}s</x-filament::button>
                @endif
                <x-filament::button wire:click="startOver" color="gray" outlined>{{ $run->status === 'completed' ? 'Import another file' : 'Start again' }}</x-filament::button>
            </div>
        </x-filament::section>

        <x-filament::section heading="Row by row">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 dark:border-white/10 text-xs uppercase text-gray-500 dark:text-gray-400">
                        <tr><th class="py-2 pr-4">Row</th><th class="py-2 pr-4">Record</th><th class="py-2 pr-4">Result</th><th class="py-2">Details</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                        @foreach (array_slice($run->row_results ?? [], 0, 500) as $result)
                            <tr>
                                <td class="py-2 pr-4 tabular-nums text-gray-500 dark:text-gray-400">{{ $result['row'] }}</td>
                                <td class="py-2 pr-4 font-mono">{{ $result['label'] }}</td>
                                <td class="py-2 pr-4"><x-filament::badge :color="$outcomes[$result['outcome']][1]">{{ $outcomes[$result['outcome']][0] }}</x-filament::badge></td>
                                <td class="py-2 text-gray-700 dark:text-gray-300">{{ implode(' ', $result['messages']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if (count($run->row_results ?? []) > 500)
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Showing the first 500 rows. Download the error file for all problems.</p>
                @endif
            </div>
        </x-filament::section>
    @endif

    @php $history = $this->history(); @endphp
    @if ($history->isNotEmpty())
        <x-filament::section heading="Recent imports" collapsible collapsed>
            <ul class="divide-y divide-gray-100 dark:divide-white/10 text-sm">
                @foreach ($history as $past)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span><span class="font-medium text-gray-950 dark:text-white">#{{ $past->id }} {{ $past->original_filename }}</span>
                            <span class="text-gray-500 dark:text-gray-400">· {{ $past->user?->name }} · {{ $past->created_at->format('d M Y, H:i') }} · {{ ucfirst($past->status) }}</span></span>
                        <span class="text-gray-600 dark:text-gray-400">{{ $past->created_count }} created, {{ $past->updated_count }} updated, {{ $past->skipped_count }} skipped, {{ $past->failed_count }} failed
                            @if ($past->failed_count)· <a class="text-primary-600 dark:text-primary-400 underline" href="{{ route('admin.imports.errors', $past) }}">errors</a>@endif</span>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif
</x-filament-panels::page>
