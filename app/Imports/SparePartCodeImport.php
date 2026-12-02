<?php

namespace App\Imports;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class SparePartCodeImport
{
    public const HEADINGS = ['item', 'code', 'make'];

    public function preview(UploadedFile $file): array
    {
        $rows = $this->readRows($file);
        $validator = Validator::make(['rows' => $rows], [
            'rows.*.item' => ['required', 'string', 'max:255', 'not_regex:/^=/'],
            'rows.*.code' => ['bail', 'required', 'string', 'max:255', 'not_regex:/^=/', 'distinct:ignore_case', 'unique:spare_part_codes,code'],
            'rows.*.make' => ['nullable', 'string', 'max:255', 'not_regex:/^=/'],
        ], [
            'not_regex' => 'Use a plain value that does not start with an equals sign.',
            'rows.*.code.distinct' => 'This code appears more than once in the workbook.',
            'rows.*.code.unique' => 'This code already exists.',
        ], [
            'rows.*.item' => 'item',
            'rows.*.code' => 'code',
            'rows.*.make' => 'make',
        ]);

        $errors = $validator->errors();
        $preview = [];
        foreach ($rows as $number => $values) {
            $rowErrors = [];
            foreach (self::HEADINGS as $column) {
                $messages = $errors->get("rows.$number.$column");
                if ($messages !== []) {
                    $rowErrors[$column] = $messages;
                }
            }
            $preview[] = ['row' => $number] + $values + ['errors' => (object) $rowErrors];
        }

        return ['valid' => $errors->isEmpty(), 'rows' => $preview];
    }

    private function readRows(UploadedFile $file): array
    {
        try {
            $reader = new Xlsx;
            $path = $file->getPathname();
            $sheetName = $reader->listWorksheetNames($path)[0]
                ?? throw new ReaderException('The workbook has no worksheets.');
            $workbook = $reader->setLoadSheetsOnly($sheetName)
                ->setReadEmptyCells(false)
                ->setReadDataOnly(true)
                ->load($path);
        } catch (ReaderException) {
            throw ValidationException::withMessages(['file' => 'Upload a readable Excel workbook.']);
        }

        try {
            $sheet = $workbook->getSheet(0);
            $headings = array_map(
                fn ($value) => strtolower(trim((string) $value)),
                $sheet->rangeToArray('A1:C1', null, false, false)[0]
            );
            if ($headings !== self::HEADINGS || $sheet->getHighestDataColumn() !== 'C') {
                throw ValidationException::withMessages(['file' => 'The first worksheet must have exactly these columns in order: item, code, make.']);
            }

            $lastRow = $sheet->getHighestDataRow();
            if ($lastRow > 5001) {
                throw ValidationException::withMessages(['file' => 'The first worksheet may contain up to 5,000 data rows.']);
            }

            $rows = [];
            if ($lastRow >= 2) {
                $data = $sheet->rangeToArray("A2:C$lastRow", null, false, false, true);
                foreach ($data as $number => $cells) {
                    $values = array_map(fn ($value) => trim((string) $value), array_values($cells));
                    if ($values !== ['', '', '']) {
                        [$item, $code, $make] = $values;
                        $rows[$number] = ['item' => $item, 'code' => $code, 'make' => $make === '' ? null : $make];
                    }
                }
            }

            if ($rows === []) {
                throw ValidationException::withMessages(['file' => 'Add at least one spare part to the workbook.']);
            }

            return $rows;
        } finally {
            $workbook->disconnectWorksheets();
        }
    }
}
