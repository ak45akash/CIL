{{--
    Record details (certificate / product). Rows: [['label' => ..., 'value' => ..., 'highlight' => bool], ...]
    Empty values are skipped so only approved, filled fields show.
--}}
@props(['rows' => [], 'caption' => null])
@php $rows = array_values(array_filter($rows, fn ($row) => filled($row['value'] ?? null))); @endphp
<div {{ $attributes->class('overflow-hidden rounded-sm border border-line') }}>
    <table class="w-full border-collapse text-left text-sm">
        @if ($caption)
            <caption class="border-b border-line bg-charcoal px-4 py-3 text-left font-display text-base text-paper sm:px-5">{{ $caption }}</caption>
        @endif
        <tbody>
            @foreach ($rows as $row)
                <tr class="border-b border-line last:border-b-0 odd:bg-paper even:bg-ivory">
                    <th scope="row" class="w-2/5 px-4 py-3 align-top font-medium text-muted sm:px-5">{{ $row['label'] }}</th>
                    <td @class(['px-4 py-3 align-top sm:px-5', 'font-semibold text-gold-deep tabular-nums' => $row['highlight'] ?? false, 'text-charcoal' => ! ($row['highlight'] ?? false)])>
                        @if (! empty($row['url']))
                            <a class="link" href="{{ $row['url'] }}">{{ $row['value'] }}</a>
                        @else
                            {{ $row['value'] }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
