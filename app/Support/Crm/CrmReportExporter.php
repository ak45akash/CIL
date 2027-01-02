<?php

namespace App\Support\Crm;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/** The firm + status + city count report as an Excel file. */
class CrmReportExporter
{
    public function export(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'crm-report-').'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['Sub-firm', 'Status', 'City', 'Leads']));

        foreach (app(CrmStats::class)->reportRows() as $row) {
            $writer->addRow(Row::fromValues([$row['firm'], $row['status'], $row['city'], $row['total']]));
        }

        $writer->close();

        return $path;
    }
}
