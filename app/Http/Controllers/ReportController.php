<?php

namespace App\Http\Controllers;

use App\Exports\PaymentsReportExport;
use App\Models\InternalAssign;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function payments(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $reportRows = $this->getPaymentsReportRows($filters);

        return Inertia::render('Reports/Payments', [
            'filters' => [
                'route' => $filters['route'] ?? '',
                'delivery_date_from' => $filters['delivery_date_from'] ?? '',
                'delivery_date_to' => $filters['delivery_date_to'] ?? '',
                'delivery_id' => isset($filters['delivery_id']) ? (string) $filters['delivery_id'] : '',
            ],
            'deliveryUsers' => User::query()
                ->where(function ($query) {
                    $query->whereHas('role', fn ($roleQuery) => $roleQuery->where('name', 'delivery'))
                        ->orWhereIn('id', InternalAssign::query()->select('user_id')->whereNotNull('user_id'));
                })
                ->orderBy('name')
                ->get(['id', 'name']),
            'reportRows' => $reportRows,
            'totals' => [
                'groups' => $reportRows->count(),
                'assigns' => (int) $reportRows->sum('assigns_count'),
                'price' => round((float) $reportRows->sum('price'), 2),
                'price_rule' => round((float) $reportRows->sum('price_rule'), 2),
            ],
        ]);
    }

    public function exportPayments(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $reportRows = $this->getPaymentsReportRows($filters);
        $grandTotal = round((float) $reportRows->sum('price'), 2);
        $grandTotalRule = round((float) $reportRows->sum('price_rule'), 2);

        return Excel::download(
            new PaymentsReportExport($reportRows, $grandTotal, $grandTotalRule),
            'payments-report-' . now()->format('Y-m-d-His') . '.xlsx'
        );
    }

    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'route' => ['nullable', 'string', 'max:255'],
            'delivery_date_from' => ['nullable', 'date'],
            'delivery_date_to' => ['nullable', 'date'],
            'delivery_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if (
            !empty($filters['delivery_date_from']) &&
            !empty($filters['delivery_date_to']) &&
            $filters['delivery_date_to'] < $filters['delivery_date_from']
        ) {
            throw ValidationException::withMessages([
                'delivery_date_to' => 'The end date must be after or equal to the start date.',
            ]);
        }

        return $filters;
    }

    private function getPaymentsReportRows(array $filters): Collection
    {
        return InternalAssign::query()
            ->leftJoin('internal_assign_package_type as iapt', 'internal_assigns.id', '=', 'iapt.internal_assign_id')
            ->whereNotNull('internal_assigns.plan_delivery_date')
            ->when(!empty($filters['route']), fn ($query) => $query->where('internal_assigns.route', $filters['route']))
            ->when(!empty($filters['delivery_date_from']), fn ($query) => $query->whereDate('internal_assigns.plan_delivery_date', '>=', $filters['delivery_date_from']))
            ->when(!empty($filters['delivery_date_to']), fn ($query) => $query->whereDate('internal_assigns.plan_delivery_date', '<=', $filters['delivery_date_to']))
            ->when(!empty($filters['delivery_id']), fn ($query) => $query->where('internal_assigns.user_id', $filters['delivery_id']))
            ->join('users as delivery', 'internal_assigns.user_id', '=', 'delivery.id')
            ->selectRaw(
                "internal_assigns.plan_delivery_date as date,\n                internal_assigns.route,\n                COUNT(DISTINCT internal_assigns.id) as assigns_count,\n                ROUND(COALESCE(SUM(iapt.quantity * iapt.price), 0), 2) as calculated_price,\n                ROUND(COALESCE(SUM(iapt.quantity * iapt.price), 0), 2) as price,\n                ROUND(COALESCE(SUM(iapt.quantity * iapt.price), 0), 2) as calculated_price_rule,\n                ROUND(COALESCE(SUM(iapt.quantity * iapt.price), 0), 2) as price_rule,\n                internal_assigns.status"
            )
            ->addSelect('delivery.name as delivery_name')
            ->groupBy(
                'internal_assigns.plan_delivery_date',
                'internal_assigns.route',
                'internal_assigns.status',
                'delivery.name'
            )
            ->orderBy('internal_assigns.plan_delivery_date', 'desc')
            ->orderBy('internal_assigns.route')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->date,
                'route' => $row->route,
                'delivery' => [
                    'name' => $row->delivery_name,
                ],
                'assigns_count' => (int) $row->assigns_count,
                'calculated_price' => (float) $row->calculated_price,
                'price' => (float) $row->price,
                'calculated_price_rule' => (float) $row->calculated_price_rule,
                'price_rule' => (float) $row->price_rule,
                'status' => $row->status,
            ]);
    }
}
