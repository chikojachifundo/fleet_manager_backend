<?php

namespace App\Exports;

use App\Models\SparePartCode;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class SparePartsTemplateExport extends StringValueBinder implements FromQuery, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithMapping
{
    public const HEADINGS = ['part_code', 'part_name', 'store_location', 'quantity', 'supplier_name', 'contact', 'unit_value', 'purchase_date', 'description'];

    public function query()
    {
        return SparePartCode::query()->select('id', 'code', 'name')->orderBy('code');
    }

    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function map($sparePartCode): array
    {
        return [$sparePartCode->code, $sparePartCode->name];
    }

    public function columnFormats(): array
    {
        return ['A:A' => NumberFormat::FORMAT_TEXT, 'F:F' => NumberFormat::FORMAT_TEXT];
    }
}
