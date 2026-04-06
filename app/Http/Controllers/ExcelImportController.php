<?php

namespace App\Http\Controllers;

use App\Jobs\ImportCsvJob;
use App\Models\Assign;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ExcelImportController extends Controller
{
    public function uploadCsv(Request $request)
    {
        $request->validate([
            'csv' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $path = $request->file('csv')->store('temp-csv');

        return response()->json(['csv_path' => $path]);
    }

    public function getColumns(Request $request)
    {
        $request->validate(['csv_path' => 'required|string']);

        $fullPath = storage_path('app/private/' . $request->csv_path);

        if (!file_exists($fullPath)) {
            return response()->json(['error' => 'CSV file not found'], 404);
        }

        $columns    = [];
        $sampleData = [];
        $rowIndex   = 0;

        if (($handle = fopen($fullPath, 'r')) !== false) {
            while (($row = fgetcsv($handle)) !== false) {
                $rowIndex++;
                if ($rowIndex === 1) {
                    $columns = array_filter($row, fn($v) => $v !== null && $v !== '');
                } elseif ($rowIndex <= 6) {
                    $sampleData[] = $row;
                } else {
                    break;
                }
            }
            fclose($handle);
        }

        return response()->json(['columns' => $columns, 'sample_data' => $sampleData]);
    }

    // ✅ Responde en milisegundos — despacha el trabajo en background
    public function import(Request $request)
    {
        $request->validate([
            'csv_path'              => 'required|string',
            'mapping'               => 'required|array',
            'mapping.route'         => 'required|string',
            'mapping.driver_name'   => 'required|string',
        ]);

        $fullPath = storage_path('app/private/' . $request->csv_path);
        if (!file_exists($fullPath)) {
            return response()->json(['error' => 'CSV file not found'], 404);
        }

        $importId = uniqid('import_', true);

        // Guarda estado inicial en cache
        Cache::put("import:{$importId}", [
            'percent'  => 0,
            'status'   => 'queued',
            'message'  => 'En cola...',
            'imported' => 0,
            'errors'   => [],
        ], now()->addHours(2));

        // 🚀 Despacha — el HTTP response regresa INMEDIATAMENTE
        ImportCsvJob::dispatch($request->csv_path, $request->mapping, $importId);

        return response()->json([
            'import_id' => $importId,
            'message'   => 'Importación en proceso',
        ], 202);
    }

    // ✅ El frontend llama esto cada 2s para ver el progreso
    public function importStatus(string $importId)
    {
        $status = Cache::get("import:{$importId}");

        if (!$status) {
            return response()->json(['error' => 'Import no encontrado'], 404);
        }

        return response()->json($status);
    }
}