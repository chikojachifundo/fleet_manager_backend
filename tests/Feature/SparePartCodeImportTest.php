<?php

namespace Tests\Feature;

use App\Models\SparePartCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SparePartCodeImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_download_and_import_spare_part_codes(): void
    {
        $this->getJson('/api/sparePartCodes/template')->assertUnauthorized();
        $this->actingAs(User::factory()->create(['group' => 'drivers']), 'sanctum');

        $this->getJson('/api/sparePartCodes/template')->assertForbidden();
        $this->postJson('/api/sparePartCodes/import/preview')->assertForbidden();
        $this->postJson('/api/sparePartCodes/import/commit')->assertForbidden();

        $this->actingAs(User::factory()->create(['group' => 'admins']), 'sanctum');
        $response = $this->get('/api/sparePartCodes/template')
            ->assertOk()
            ->assertDownload('spare-part-codes-template.xlsx');

        $workbook = (new XlsxReader)->load($response->baseResponse->getFile()->getPathname());
        $sheet = $workbook->getSheet(0);
        $this->assertSame([['item', 'code', 'make']], $sheet->rangeToArray('A1:C1'));
        $format = $workbook->getCellXfByIndex($sheet->getColumnDimension('B')->getXfIndex());
        $this->assertSame(NumberFormat::FORMAT_TEXT, $format->getNumberFormat()->getFormatCode());
    }

    public function test_preview_does_not_write_and_commit_preserves_codes_as_text(): void
    {
        $this->actingAs(User::factory()->create(['group' => 'admins']), 'sanctum');
        $rows = [
            ['Oil filter', '00123', 'MAN'],
            [null, null, null],
            ['Oil filter', '124', null],
        ];

        $this->upload('preview', $rows)->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('rows.0.code', '00123')
            ->assertJsonPath('rows.1.row', 4);
        $this->assertDatabaseCount('spare_part_codes', 0);

        $this->upload('commit', $rows)->assertCreated()->assertJsonPath('imported', 2);
        $this->assertDatabaseHas('spare_part_codes', ['name' => 'Oil filter', 'code' => '00123', 'manufacturer' => 'MAN']);
        $this->assertDatabaseHas('spare_part_codes', ['code' => '124', 'manufacturer' => null]);
    }

    public function test_commit_revalidates_and_rejects_the_entire_invalid_batch(): void
    {
        $this->actingAs(User::factory()->create(['group' => 'admins']), 'sanctum');
        $rows = [['Fuel filter', '001', 'MAN'], ['Oil filter', '002', 'MAN']];
        $this->upload('preview', $rows)->assertOk()->assertJsonPath('valid', true);
        SparePartCode::create(['code' => '002', 'name' => 'Existing filter']);

        $rows[] = ['Air filter', 'abc', null];
        $rows[] = ['Cabin filter', 'ABC', null];
        $this->upload('preview', $rows)->assertOk()
            ->assertJsonPath('valid', false)
            ->assertJsonPath('rows.1.errors.code.0', 'This code already exists.')
            ->assertJsonPath('rows.2.errors.code.0', 'This code appears more than once in the workbook.')
            ->assertJsonPath('rows.3.errors.code.0', 'This code appears more than once in the workbook.');
        $this->upload('commit', $rows)->assertUnprocessable()->assertJsonPath('valid', false);
        $this->assertDatabaseCount('spare_part_codes', 1);
    }

    public function test_manual_updates_reject_duplicate_codes_and_allow_the_current_code(): void
    {
        $this->actingAs(User::factory()->create(['group' => 'admins']), 'sanctum');
        $part = SparePartCode::create(['code' => '001', 'name' => 'Fuel filter']);
        SparePartCode::create(['code' => '002', 'name' => 'Oil filter']);

        $this->putJson("/api/sparePartCodes/{$part->id}", ['name' => 'Fuel filter', 'code' => '002'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->putJson("/api/sparePartCodes/{$part->id}", ['name' => 'Fuel filter', 'code' => '001'])
            ->assertOk();
    }

    public function test_commit_rolls_back_earlier_rows_on_a_database_uniqueness_error(): void
    {
        $this->actingAs(User::factory()->create(['group' => 'admins']), 'sanctum');
        SparePartCode::creating(function (SparePartCode $part) {
            if ($part->code === '002') {
                DB::table('spare_part_codes')->insert(['code' => '002', 'name' => 'Conflicting part']);
            }
        });

        $this->upload('commit', [['Fuel filter', '001', null], ['Oil filter', '002', null]])
            ->assertUnprocessable()
            ->assertJsonPath('valid', false)
            ->assertJsonPath('rows.1.errors.code.0', 'This code already exists.');
        $this->assertDatabaseCount('spare_part_codes', 0);
    }

    private function upload(string $action, array $rows)
    {
        $file = UploadedFile::fake()->create('parts.xlsx');
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->fromArray(['item', 'code', 'make']);
        foreach ($rows as $index => [$item, $code, $make]) {
            $number = $index + 2;
            $sheet->fromArray([$item, null, $make], null, "A$number");
            if ($code !== null) {
                $sheet->setCellValueExplicit("B$number", $code, DataType::TYPE_STRING);
            }
        }
        (new Xlsx($workbook))->save($file->getPathname());
        $workbook->disconnectWorksheets();

        return $this->post("/api/sparePartCodes/import/$action", ['file' => $file], ['Accept' => 'application/json']);
    }
}
