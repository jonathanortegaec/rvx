<?php

namespace App\Http\Controllers;

use App\Exports\PaymentsReportExport;
use App\Models\Assign;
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
                        ->orWhereIn('id', Assign::query()->select('delivery_id')->whereNotNull('delivery_id'));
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
        $priceExpression = "COALESCE(
            CASE WHEN assigns.status = 'missed' THEN -65 END,
            assigns.confirm_rate,
            assigns.final_price,
            assigns.price,
            0
        )";

        $priceRuleExpression = "COALESCE(
            CASE
                WHEN assigns.status = 'missed' THEN -65
                WHEN assigns.route LIKE '%BDL13%' AND COALESCE(assigns.confirm_rate, assigns.final_price, assigns.price, 0) = 0.50 THEN 0.50
                WHEN assigns.route LIKE '%BDL13%' THEN 1.80
                WHEN assigns.route LIKE '%BDL10%' AND COALESCE(assigns.confirm_rate, assigns.final_price, assigns.price, 0) = 0.50 THEN 0.50
                WHEN assigns.route LIKE '%BDL10%' THEN 1.89
                WHEN assigns.route LIKE '%BDL8%' AND COALESCE(assigns.confirm_rate, assigns.final_price, assigns.price, 0) = 0.50 THEN 0.50
                WHEN assigns.route LIKE '%BDL8%' THEN 1.80
                WHEN assigns.route LIKE '%BDL30%' AND COALESCE(assigns.confirm_rate, assigns.final_price, assigns.price, 0) = 0.50 THEN 0.50
                WHEN assigns.route LIKE '%BDL30%' THEN 2.00
                WHEN assigns.route LIKE '%BDL31%' AND COALESCE(assigns.confirm_rate, assigns.final_price, assigns.price, 0) = 0.50 THEN 0.50
                WHEN assigns.route LIKE '%BDL31%' THEN 2.00
                WHEN assigns.route LIKE '%BDL32%' AND COALESCE(assigns.confirm_rate, assigns.final_price, assigns.price, 0) = 0.50 THEN 0.50
                WHEN assigns.route LIKE '%BDL32%' THEN 2.00
            END,
            assigns.confirm_rate,
            assigns.final_price,
            assigns.price,
            0
        )";

        return Assign::query()
            ->whereNotNull('assigns.plan_delivery_date')
            ->when(!empty($filters['route']), fn ($query) => $query->where('assigns.route', $filters['route']))
            ->when(!empty($filters['delivery_date_from']), fn ($query) => $query->whereDate('assigns.plan_delivery_date', '>=', $filters['delivery_date_from']))
            ->when(!empty($filters['delivery_date_to']), fn ($query) => $query->whereDate('assigns.plan_delivery_date', '<=', $filters['delivery_date_to']))
            ->when(!empty($filters['delivery_id']), fn ($query) => $query->where('assigns.delivery_id', $filters['delivery_id']))
            ->selectRaw("
                assigns.plan_delivery_date as date,
                assigns.route,
                COUNT(assigns.id) as assigns_count,
                ROUND({$priceExpression}, 2) as calculated_price,
                ROUND(SUM({$priceExpression}), 2) as price,
                ROUND({$priceRuleExpression}, 2) as calculated_price_rule,
                ROUND(SUM({$priceRuleExpression}), 2) as price_rule,
                assigns.status
            ")
            ->join('users as delivery', 'assigns.delivery_id', '=', 'delivery.id')
            ->addSelect('delivery.name as delivery_name')
            ->where('internal_status', 'assigned')
            ->groupByRaw("
                assigns.plan_delivery_date,
                assigns.route,
                assigns.status,
                delivery.name,
                ROUND({$priceExpression}, 2),
                ROUND({$priceRuleExpression}, 2)
            ")
            ->orderBy('assigns.plan_delivery_date', 'desc')
            ->orderBy('assigns.route')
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
