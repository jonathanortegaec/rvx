<?php
// app/Jobs/ImportCsvJob.php

namespace App\Jobs;

use App\Models\Assign;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class ImportCsvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 0;
    public int $tries   = 1;

    public function __construct(
        private string $csvPath,
        private array  $mapping,
        private string $importId
    ) {}

    public function handle(): void
    {
        $fullPath = storage_path('app/private/' . $this->csvPath);

        $nullableFields = [
            'complete_time', 'sync_time', 'mis_sort_time',
            'plan_delivery_date', 'delivery_assign_date',
            'sequence', 'weight', 'price', 'dsp_adjust',
            'same_address_price_adjust', 'route_price_adjust',
            'final_price', 'confirm_rate',
        ];

        $this->setProgress(0, 'processing', 'Iniciando...');

        $defaultPassword = bcrypt('password123');
        $existingUsers   = User::pluck('id', 'name')->toArray();
        $columnIndexes   = [];
        $assignBatch     = [];
        $userBatch       = [];
        $chunkSize       = 500;
        $imported        = 0;
        $errors          = [];
        $rowIndex        = 0;

        if (($handle = fopen($fullPath, 'r')) !== false) {
            while (($row = fgetcsv($handle)) !== false) {
                $rowIndex++;

                if ($rowIndex === 1) {
                    foreach ($this->mapping as $dbField => $columnName) {
                        if ($columnName) {
                            $idx = array_search($columnName, $row);
                            if ($idx !== false) $columnIndexes[$dbField] = $idx;
                        }
                    }
                    continue;
                }

                try {
                    $data = [];
                    foreach ($columnIndexes as $dbField => $columnIndex) {
                        if (isset($row[$columnIndex])) {
                            $value = $row[$columnIndex];
                            if (($value === '' || $value === null) && in_array($dbField, $nullableFields)) {
                                $value = null;
                            }
                            $data[$dbField] = $value;
                        }
                    }

                    if (!empty($data['driver_name']) && !isset($existingUsers[$data['driver_name']])) {
                        $name = $data['driver_name'];
                        $userBatch[$name] = [
                            'name'       => $name,
                            'email'      => strtolower(str_replace(' ', '.', $name)) . '@example.com',
                            'password'   => $defaultPassword,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

                    $assignBatch[] = $data;
                    $totalRows = count(file($fullPath)) - 1;
                    if (count($assignBatch) >= $chunkSize) {
                        $this->flushUserBatch($userBatch, $existingUsers);
                        $userBatch = [];

                        $batchCount  = count($assignBatch);
                        $this->flushAssignBatch($assignBatch, $existingUsers, $errors);
                        $assignBatch = [];

                        $imported += $batchCount;

                        $percent = $totalRows > 0 ? (int)(($imported / $totalRows) * 100) : 0;
                        $this->setProgress(
                            $percent,
                            'processing',
                            "{$imported} de {$totalRows} filas procesadas...",
                            $imported
                        );
                    }

                } catch (\Exception $e) {
                    $errors[] = "Row {$rowIndex}: " . $e->getMessage();
                }
            }
            fclose($handle);
        }

        if (!empty($userBatch))   $this->flushUserBatch($userBatch, $existingUsers);
        if (!empty($assignBatch)) {
            $this->flushAssignBatch($assignBatch, $existingUsers, $errors);
            $imported += count($assignBatch);
        }

        if (file_exists($fullPath)) unlink($fullPath);

        $this->setProgress(100, 'completed', null, $imported, $errors);
    }

    public function failed(\Throwable $e): void
    {
        $this->setProgress(0, 'failed', $e->getMessage());
    }

    private function setProgress(int $pct, string $status, ?string $msg = null, int $imported = 0, array $errors = []): void
    {
        Cache::put("import:{$this->importId}", [
            'percent'  => $pct,
            'status'   => $status,
            'message'  => $msg,
            'imported' => $imported,
            'errors'   => $errors,
        ], now()->addHours(2));
    }

    private function flushUserBatch(array &$userBatch, array &$existingUsers): void
    {
        if (empty($userBatch)) return;
        User::insertOrIgnore(array_values($userBatch));
        $newUsers      = User::whereIn('name', array_keys($userBatch))->pluck('id', 'name')->toArray();
        $existingUsers = array_merge($existingUsers, $newUsers);
    }

    private function flushAssignBatch(array &$assignBatch, array $existingUsers, array &$errors): void
    {
        if (empty($assignBatch)) return;

        $dateFields     = ['plan_delivery_date', 'delivery_assign_date'];
        $dateTimeFields = ['complete_time', 'sync_time', 'mis_sort_time'];
        $numericFields  = ['sequence', 'weight', 'price', 'dsp_adjust',
                        'same_address_price_adjust', 'route_price_adjust',
                        'final_price', 'confirm_rate'];

        $now  = now();
        $rows = array_map(function ($data) use ($existingUsers, $now, $dateFields, $dateTimeFields, $numericFields) {

            foreach ($dateFields as $field) {
                \Log::info("Sanitizing date field '{$field}' with value: " . ($data[$field] ?? 'null'));
                if (isset($data[$field])) {
                    $data[$field] = $this->sanitizeDate($data[$field]);
                }
            }
            foreach ($dateTimeFields as $field) {
                if (isset($data[$field])) {
                    $data[$field] = $this->sanitizeDateTime($data[$field]);
                }
            }

            foreach ($numericFields as $field) {
                if (isset($data[$field]) && ($data[$field] === '' || $data[$field] === null)) {
                    $data[$field] = null;
                }
            }

            $data['created_at'] = $now;
            $data['updated_at'] = $now;
            return $data;
        }, $assignBatch);

        $updateCols = array_diff(array_keys($rows[0]), ['route', 'sequence', 'created_at']);

        try {
            Assign::upsert($rows, ['route', 'sequence'], $updateCols);
        } catch (\Exception $e) {
            $errors[] = $e->getMessage();
        }
    }

    
    private function sanitizeDate(?string $value): ?string
    {
        if (empty($value)) return null;

        // Intentar parsear — si falla, retornar null en lugar de explotar
        if (preg_match('/^\d{4}$/', $value)) {
            $month = substr($value, 0, 2);
            $day   = substr($value, 2, 2);
            $year  = now()->year;

            // Validar que sea una fecha real (mes 1-12, día 1-31)
            if (!checkdate((int)$month, (int)$day, $year)) return null;

            return sprintf('%d-%02d-%02d', $year, $month, $day);
        }

        // Otros formatos: intentar parsear normalmente
        try {
            $date = \Carbon\Carbon::parse($value);
            if ($date->year < 2000 || $date->year > 2100) return null;
            return $date->toDateString();
        } catch (\Exception $e) {
            return null;
        }
    }

    private function sanitizeDateTime(?string $value): ?string
    {
        if (empty($value)) return null;

        try {
            $date = \Carbon\Carbon::parse($value);
            if ($date->year < 2000 || $date->year > 2100) return null;
            return $date->toDateTimeString(); // formato Y-m-d H:i:s
        } catch (\Exception $e) {
            return null;
        }
    }
}