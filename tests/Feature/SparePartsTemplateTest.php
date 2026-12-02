<?php

namespace Tests\Feature;

use App\Models\SparePartCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Tests\TestCase;

class SparePartsTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_download_prefills_every_part_code_and_name(): void
    {
        $this->getJson('/api/spareParts/template')->assertUnauthorized();

        SparePartCode::create(['code' => '0020', 'name' => '=Part name']);
        SparePartCode::create(['code' => '0001', 'name' => 'Fuel filter']);
        $user = User::factory()->create(['group' => 'stores', 'two_factor_enabled' => false]);
        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->json('token');
        $this->app['auth']->forgetGuards();

        $response = $this->withToken($token)
            ->get('/api/spareParts/template', ['Accept' => 'application/json'])
            ->assertOk()
            ->assertDownload('spare-parts-template.xlsx');

        $workbook = (new Xlsx)->load($response->baseResponse->getFile()->getPathname());
        $sheet = $workbook->getSheet(0);
        $this->assertSame([
            ['part_code', 'part_name', 'store_location', 'quantity', 'supplier_name', 'contact', 'unit_value', 'purchase_date', 'description'],
            ['0001', 'Fuel filter', null, null, null, null, null, null, null],
            ['0020', '=Part name', null, null, null, null, null, null, null],
        ], $sheet->toArray(null, false, false));
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A2')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B3')->getDataType());
    }

    public function test_inventory_import_requires_a_registered_integer_branch_id_for_every_stock_row(): void
    {
        $user = User::factory()->create(['group' => 'stores']);
        $this->actingAs($user, 'sanctum');
        $part = SparePartCode::create(['code' => '0001', 'name' => 'Fuel filter']);
        $branch = DB::table('stores')->insertGetId([
            'name' => 'Central branch',
            'code' => 'CENTRAL',
            'location' => 'Central',
            'stores_manager' => 'Store manager',
            'stores_manager_phone_number' => '0123456789',
        ]);
        $row = ['0001', 'Fuel filter', $branch, 5, 'Supplier', null, 20, '2025-01-01', 'Stock'];
        $namedBranch = array_replace($row, [2 => 'Central branch']);
        $unknownBranch = array_replace($row, [2 => $branch + 1]);

        $this->upload([$row, $namedBranch, $unknownBranch])->assertUnprocessable()
            ->assertJsonValidationErrors(['rows.3.store_location', 'rows.4.store_location']);
        $this->assertDatabaseCount('spare_parts', 0);

        $this->upload([$row, ['0001', 'Fuel filter'], $row])->assertCreated()->assertJsonPath('imported', 2);
        $this->assertDatabaseCount('spare_parts', 2);
        $this->assertDatabaseHas('spare_parts', [
            'spare_part_code_id' => $part->id,
            'store_id' => $branch,
            'captured_by' => $user->id,
            'description' => 'Stock',
        ]);
    }

    private function upload(array $rows)
    {
        $file = UploadedFile::fake()->create('spare-parts.xlsx');
        $workbook = new Spreadsheet;
        $workbook->getActiveSheet()->fromArray([
            ['part_code', 'part_name', 'store_location', 'quantity', 'supplier_name', 'contact', 'unit_value', 'purchase_date', 'description'],
            ...$rows,
        ]);
        (new XlsxWriter($workbook))->save($file->getPathname());
        $workbook->disconnectWorksheets();

        return $this->post('/api/spareParts/import', ['file' => $file], ['Accept' => 'application/json']);
    }
}
