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
            ],
        ]);
    }

    public function exportPayments(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $reportRows = $this->getPaymentsReportRows($filters);
        $grandTotal = round((float) $reportRows->sum('price'), 2);

        return Excel::download(
            new PaymentsReportExport($reportRows, $grandTotal),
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
                ROUND(SUM({$priceExpression}), 2) as price,
                assigns.customer_account_code as account_code,
                assigns.status
            ")
            ->join('users as delivery', 'assigns.delivery_id', '=', 'delivery.id')
            ->addSelect('delivery.name as delivery_name')
            ->groupBy('assigns.plan_delivery_date', 'assigns.route', 'assigns.customer_account_code', 'assigns.status')
            ->where('internal_status', 'assigned')
            ->groupByRaw("
                assigns.plan_delivery_date,
                assigns.route,
                assigns.customer_account_code,
                assigns.status,
                delivery.name,
                {$priceExpression}
            ")
            ->orderBy('assigns.plan_delivery_date', 'desc')
            ->orderBy('assigns.route')
            ->orderBy('assigns.customer_account_code')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->date,
                'route' => $row->route,
                'delivery' => [
                    'name' => $row->delivery_name,
                ],
                'assigns_count' => (int) $row->assigns_count,
                'price' => (float) $row->price,
                'account_code' => $row->account_code,
                'status' => $row->status,
            ]);
    }
}
