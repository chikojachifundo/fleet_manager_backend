<?php

namespace App\Exports;

use App\Imports\SparePartCodeImport;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class SparePartCodeTemplateExport implements WithColumnFormatting, WithHeadings
{
    public function headings(): array
    {
        return SparePartCodeImport::HEADINGS;
    }

    public function columnFormats(): array
    {
        return ['B:B' => NumberFormat::FORMAT_TEXT];
    }
}
