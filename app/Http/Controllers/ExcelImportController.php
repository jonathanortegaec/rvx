<?php

namespace App\Http\Controllers;

use App\Models\Assign;
use App\Models\User;
use Illuminate\Http\Request;

class ExcelImportController extends Controller
{
    public function uploadCsv(Request $request)
    {
        $request->validate([
            'csv' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $file = $request->file('csv');
        $path = $file->store('temp-csv');

        return response()->json([
            'csv_path' => $path,
        ]);
    }

    public function getColumns(Request $request)
    {
        $request->validate([
            'csv_path' => 'required|string',
        ]);

        $fullPath = storage_path('app/private/' . $request->csv_path);

        if (!file_exists($fullPath)) {
            return response()->json(['error' => 'CSV file not found'], 404);
        }

        $columns = [];
        $sampleData = [];
        $rowIndex = 0;

        if (($handle = fopen($fullPath, 'r')) !== false) {
            while (($row = fgetcsv($handle)) !== false) {
                $rowIndex++;

                if ($rowIndex === 1) {
                    // header
                    foreach ($row as $val) {
                        if ($val !== null && $val !== '') {
                            $columns[] = $val;
                        }
                    }
                } elseif ($rowIndex > 1 && $rowIndex <= 6) {
                    $sampleData[] = $row;
                }

                if ($rowIndex >= 6) {
                    break;
                }
            }
            fclose($handle);
        }

        return response()->json([
            'columns' => $columns,
            'sample_data' => $sampleData,
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'csv_path' => 'required|string',
            'mapping' => 'required|array',
            'mapping.route' => 'required|string',
            'mapping.driver_name' => 'required|string',
        ]);

        $fullPath = storage_path('app/private/' . $request->csv_path);

        if (!file_exists($fullPath)) {
            return response()->json(['error' => 'CSV file not found'], 404);
        }

        // Define fields that should be converted to NULL if empty
        $dateTimeFields = ['complete_time', 'sync_time', 'mis_sort_time'];
        $dateFields = ['plan_delivery_date', 'delivery_assign_date'];
        $numericFields = ['sequence', 'weight', 'price', 'dsp_adjust', 'same_address_price_adjust', 'route_price_adjust', 'final_price', 'confirm_rate'];

        $mapping = $request->mapping;
        $imported = 0;
        $errors = [];
        $columnIndexes = [];
        $rowIndex = 0;

        if (($handle = fopen($fullPath, 'r')) !== false) {
            while (($row = fgetcsv($handle)) !== false) {
                $rowIndex++;

                // On first row, build the mapping of column names to column indexes
                if ($rowIndex === 1) {
                    foreach ($mapping as $dbField => $columnName) {
                        if ($columnName) {
                            $columnIndex = array_search($columnName, $row);
                            if ($columnIndex !== false) {
                                $columnIndexes[$dbField] = $columnIndex;
                            }
                        }
                    }
                    continue; // skip header
                }

                try {
                    $data = [];

                    foreach ($columnIndexes as $dbField => $columnIndex) {
                        if (isset($row[$columnIndex])) {
                            $value = $row[$columnIndex];
                            
                            // Convert empty strings to NULL for appropriate fields
                            if ($value === '' || $value === null) {
                                if (in_array($dbField, array_merge($dateTimeFields, $dateFields, $numericFields))) {
                                    $value = null;
                                }
                            }
                            
                            $data[$dbField] = $value;
                        }
                    }

                    if (isset($data['driver_name']) && $data['driver_name']) {
                        $user = User::where('name', $data['driver_name'])->first();
                        if (!$user) {
                            $user = User::create([
                                'name' => $data['driver_name'],
                                'email' => strtolower(str_replace(' ', '.', $data['driver_name'])) . '@example.com',
                                'password' => bcrypt('password123'),
                            ]);
                        }
                        $data['delivery_id'] = $user->id;
                    }

                    unset($data['driver_name']);
                    Assign::create($data);
                    $imported++;
                } catch (\Exception $e) {
                    $errors[] = "Row {$rowIndex}: " . $e->getMessage();
                }
            }
            fclose($handle);
        }

        // Clean up CSV file
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }

        return response()->json([
            'imported' => $imported,
            'errors' => $errors,
        ]);
    }
}