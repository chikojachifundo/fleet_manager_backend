<?php

namespace App\Http\Controllers;

use App\Exports\SparePartCodeTemplateExport;
use App\Imports\SparePartCodeImport;
use App\Models\SparePartCode;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SparePartCodeImportController extends Controller
{
    public function template(): BinaryFileResponse
    {
        Gate::authorize('import', SparePartCode::class);

        return Excel::download(new SparePartCodeTemplateExport, 'spare-part-codes-template.xlsx');
    }

    public function preview(Request $request, SparePartCodeImport $import): JsonResponse
    {
        return response()->json($this->validateWorkbook($request, $import));
    }

    public function commit(Request $request, SparePartCodeImport $import): JsonResponse
    {
        $preview = $this->validateWorkbook($request, $import);
        if (! $preview['valid']) {
            return response()->json($preview, 422);
        }

        DB::beginTransaction();
        try {
            foreach ($preview['rows'] as $index => $row) {
                SparePartCode::create([
                    'name' => $row['item'],
                    'code' => $row['code'],
                    'manufacturer' => $row['make'],
                ]);
            }
            DB::commit();
        } catch (UniqueConstraintViolationException) {
            DB::rollBack();
            $preview['valid'] = false;
            $preview['rows'][$index]['errors'] = (object) ['code' => ['This code already exists.']];

            return response()->json($preview, 422);
        } catch (\Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }

        return response()->json(['imported' => count($preview['rows'])], 201);
    }

    private function validateWorkbook(Request $request, SparePartCodeImport $import): array
    {
        Gate::authorize('import', SparePartCode::class);
        $validated = $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:5120']]);

        return $import->preview($validated['file']);
    }
}
