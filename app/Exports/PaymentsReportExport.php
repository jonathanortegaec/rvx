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
        private readonly float $grandTotalRule,
    ) {
    }

    public function collection(): Collection
    {
        return $this->rows
            ->map(fn (array $row) => [
                $row['date'],
                $row['route'],
                $row['delivery']['name'],
                $row['assigns_count'],
                $row['calculated_price'],
                $row['price'],
                $row['calculated_price_rule'],
                $row['price_rule'],
                $row['status'],
            ])
            ->push([
                'Total',
                '',
                '',
                $this->rows->sum('assigns_count'),
                '',
                round($this->grandTotal, 2),
                '',
                round($this->grandTotalRule, 2),
                '',
            ]);
    }

    public function headings(): array
    {
        return [
            'Date',
            'Route',
            'Delivery',
            'Assigns Count',
            'Calculated Price',
            'Total Price',
            'Calculated Price Rule',
            'Total Price Rule',
            'Status',
        ];
    }
}
