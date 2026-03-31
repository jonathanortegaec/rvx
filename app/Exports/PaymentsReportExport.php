<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PaymentsReportExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(
        private readonly Collection $rows,
        private readonly float $grandTotal,
    ) {
    }

    public function collection(): Collection
    {
        return $this->rows
            ->map(fn (array $row) => [
                $row['date'],
                $row['route'],
                $row['assigns_count'],
                $row['price'],
                $row['account_code'],
                $row['status'],
            ])
            ->push([
                'Total',
                '',
                $this->rows->sum('assigns_count'),
                round($this->grandTotal, 2),
                '',
                '',
            ]);
    }

    public function headings(): array
    {
        return [
            'Date',
            'Route',
            'Assigns Count',
            'Price',
            'Account Code',
            'Status',
        ];
    }
}
