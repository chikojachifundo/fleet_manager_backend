<?php

namespace App\Imports;

use App\Exports\SparePartsTemplateExport;
use App\Models\SparePart;
use App\Models\SparePartCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class SparePartsImport
{
    public function import(UploadedFile $file, int $userId): int
    {
        $rows = $this->readRows($file);
        $validator = Validator::make(['rows' => $rows], [
            'rows.*.part_code' => 'bail|required|string|max:255|exists:spare_part_codes,code',
            'rows.*.store_location' => 'bail|required|integer|min:1|exists:stores,id',
            'rows.*.quantity' => 'required|numeric|min:1',
            'rows.*.supplier_name' => 'nullable|string|max:255',
            'rows.*.contact' => 'nullable|string|max:255',
            'rows.*.unit_value' => 'required|numeric|min:1',
            'rows.*.purchase_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'rows.*.description' => 'nullable|string',
        ], [
            'rows.*.store_location.required' => 'Enter the registered branch ID.',
            'rows.*.store_location.integer' => 'The branch ID must be an integer.',
            'rows.*.store_location.exists' => 'No registered branch has this ID.',
        ]);
        $validator->validate();

        DB::transaction(function () use ($rows, $userId) {
            foreach ($rows as $number => $row) {
                $codeId = SparePartCode::where('code', $row['part_code'])->value('id');
                if ($codeId === null) {
                    throw ValidationException::withMessages(["rows.$number.part_code" => 'This part code no longer exists.']);
                }

                SparePart::create([
                    'spare_part_code_id' => $codeId,
                    'store_id' => (int) $row['store_location'],
                    'quantity' => $row['quantity'],
                    'supplier' => $row['supplier_name'],
                    'supplier_contact' => $row['contact'],
                    'value' => $row['unit_value'],
                    'purchase_date' => $row['purchase_date'],
                    'description' => $row['description'],
                    'captured_by' => $userId,
                ]);
            }
        });

        return count($rows);
    }

    private function readRows(UploadedFile $file): array
    {
        try {
            $reader = new Xlsx;
            $path = $file->getPathname();
            $firstSheet = $reader->listWorksheetNames($path)[0]
                ?? throw new ReaderException('The workbook has no worksheets.');
            $workbook = $reader->setLoadSheetsOnly($firstSheet)->setReadDataOnly(true)->setReadEmptyCells(false)->load($path);
        } catch (ReaderException) {
            throw ValidationException::withMessages(['file' => 'Upload a readable Excel workbook.']);
        }

        try {
            $sheet = $workbook->getSheet(0);
            $headings = array_map(fn ($value) => strtolower(trim((string) $value)), $sheet->rangeToArray('A1:I1', null, false, false)[0]);
            if ($headings !== SparePartsTemplateExport::HEADINGS) {
                throw ValidationException::withMessages(['file' => 'Use the spare parts inventory template with its original headings.']);
            }

            $rows = [];
            $lastRow = $sheet->getHighestDataRow();
            if ($lastRow >= 2) {
                foreach ($sheet->rangeToArray("A2:I$lastRow", null, false, false, true) as $number => $cells) {
                    $values = array_map(fn ($value) => trim((string) $value), $cells);
                    if (implode('', array_slice($values, 2)) === '') {
                        continue;
                    }

                    $row = array_combine($headings, array_map(fn ($value) => $value === '' ? null : $value, $values));
                    if (is_numeric($cells['H']) && $cells['H'] >= 1 && $cells['H'] <= 2958465) {
                        $row['purchase_date'] = Date::excelToDateTimeObject($cells['H'])->format('Y-m-d');
                    }
                    $rows[$number] = $row;
                }
            }

            if ($rows === []) {
                throw ValidationException::withMessages(['file' => 'Fill in the stock fields for at least one part.']);
            }

            return $rows;
        } finally {
            $workbook->disconnectWorksheets();
        }
    }
}
