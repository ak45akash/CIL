<?php

namespace App\Support\Crm;

use App\Enums\SubFirm;
use App\Models\Crm\Lead;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Writes leads to an Excel (.xlsx) file with only the ticked columns.
 *
 * When a sub-firm column (sub-firm, status, follow-up, comments) is
 * ticked, each lead gets one row per sub-firm — CIL India and SMJ —
 * because their status, follow-up and comments are separate.
 */
class LeadExporter
{
    /** Column key => Excel header. */
    public const COLUMNS = [
        'firm_name' => 'Firm name',
        'phone' => 'Phone',
        'email' => 'Email',
        'city' => 'City',
        'state' => 'State',
        'priority' => 'Priority',
        'source' => 'Lead source',
        'assigned_to' => 'Assigned to',
        'sub_firm' => 'Sub-firm',
        'status' => 'Status',
        'follow_up' => 'Follow-up',
        'comments' => 'Comments',
    ];

    private const FIRM_COLUMNS = ['sub_firm', 'status', 'follow_up', 'comments'];

    /**
     * @param  list<string>  $columns  ticked column keys
     * @return string path of the written .xlsx file
     */
    public function export(Builder $query, array $columns): string
    {
        $columns = array_values(array_intersect(array_keys(self::COLUMNS), $columns));
        if ($columns === []) {
            $columns = array_keys(self::COLUMNS);
        }

        $perFirm = array_intersect($columns, self::FIRM_COLUMNS) !== [];

        $path = tempnam(sys_get_temp_dir(), 'leads-export-').'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(array_map(fn (string $c) => self::COLUMNS[$c], $columns)));

        $query->with(['firmStates', 'comments.author', 'assignee'])
            ->chunk(500, function ($leads) use ($writer, $columns, $perFirm) {
                foreach ($leads as $lead) {
                    $firms = $perFirm ? SubFirm::cases() : [null];
                    foreach ($firms as $firm) {
                        $writer->addRow(Row::fromValues($this->row($lead, $firm, $columns)));
                    }
                }
            });

        $writer->close();

        return $path;
    }

    /**
     * @param  list<string>  $columns
     * @return list<string>
     */
    private function row(Lead $lead, ?SubFirm $firm, array $columns): array
    {
        $state = $firm ? $lead->firmStates->firstWhere('firm', $firm) : null;

        return array_map(fn (string $column) => match ($column) {
            'firm_name' => $lead->firm_name,
            'phone' => $lead->phone,
            'email' => $lead->email ?? '',
            'city' => $lead->city ?? '',
            'state' => $lead->state ?? '',
            'priority' => $lead->priority->label(),
            'source' => $lead->source?->label() ?? '',
            'assigned_to' => $lead->assignee?->name ?? '',
            'sub_firm' => $firm?->label() ?? '',
            'status' => $state?->status->label() ?? '',
            'follow_up' => $state?->follow_up_at?->format('d M Y, h:i A') ?? '',
            'comments' => $firm
                ? $lead->comments->where('firm', $firm)
                    ->map(fn ($comment) => $comment->created_at->format('d M Y').' '.($comment->author?->name ?? 'Removed staff').': '.$comment->body)
                    ->join("\n")
                : '',
            default => '',
        }, $columns);
    }
}
