<x-filament-panels::page>
    <x-filament::section heading="Leads by source" description="Converted and convert rate are counted separately for CIL India and SMJ, because both contact the same leads.">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="text-gray-600 dark:text-gray-400">
                        <th class="py-2 pr-3 font-medium">Source</th>
                        <th class="py-2 pr-3 text-right font-medium">Leads</th>
                        @foreach (\App\Enums\SubFirm::cases() as $firm)
                            <th class="py-2 pr-3 text-right font-medium">Converted — {{ $firm->label() }}</th>
                            <th class="py-2 pr-3 text-right font-medium">Convert rate — {{ $firm->label() }}</th>
                        @endforeach
                        <th class="py-2 text-right font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @foreach ($this->rows() as $row)
                        <tr>
                            <td class="py-2.5 pr-3 font-medium text-gray-950 dark:text-white">{{ $row['source']->label() }}</td>
                            <td class="py-2.5 pr-3 text-right font-bold text-gray-950 dark:text-white">{{ $row['total'] }}</td>
                            @foreach (\App\Enums\SubFirm::cases() as $firm)
                                <td class="py-2.5 pr-3 text-right text-gray-700 dark:text-gray-300">{{ $row['converted'][$firm->value] }}</td>
                                <td class="py-2.5 pr-3 text-right text-gray-700 dark:text-gray-300">{{ $row['rate'][$firm->value] }}%</td>
                            @endforeach
                            <td class="py-2.5 text-right">
                                <a href="{{ $this->leadsUrl($row['source']) }}" class="font-semibold text-amber-700 underline underline-offset-2 dark:text-amber-400">View leads</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
