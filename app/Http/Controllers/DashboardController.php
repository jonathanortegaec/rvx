<?php

namespace App\Http\Controllers;

use App\Models\Assign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        // Total assigns today
        $assignsToday = Assign::whereDate('plan_delivery_date', $today)->count();

        // Total assigns this month
        $assignsThisMonth = Assign::whereBetween('plan_delivery_date', [$monthStart, $monthEnd])->count();

        // Total assigns
        $totalAssigns = Assign::count();

        // Assigns by user
        $assignsByUser = Assign::select(DB::raw('COUNT(*) as count, delivery_id'))
            ->with('delivery')
            ->whereNotNull('delivery_id')
            ->groupBy('delivery_id')
            ->orderByDesc('count')
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'name' => $item->delivery->name ?? 'Unknown',
                    'count' => $item->count
                ];
            });

        // Assigns by refine_status
        $assignsByStatus = Assign::select(DB::raw('COUNT(*) as count, refine_status'))
            ->whereNotNull('refine_status')
            ->groupBy('refine_status')
            ->orderByDesc('count')
            ->get()
            ->map(function ($item) {
                return [
                    'status' => $item->refine_status ?? 'Unnamed',
                    'count' => $item->count
                ];
            });

        return Inertia::render('Dashboard', [
            'assignsToday' => $assignsToday,
            'assignsThisMonth' => $assignsThisMonth,
            'totalAssigns' => $totalAssigns,
            'assignsByUser' => $assignsByUser,
            'assignsByStatus' => $assignsByStatus,
        ]);
    }

    public function stats()
    {
        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        // Total assigns today
        $assignsToday = Assign::whereDate('plan_delivery_date', $today)->count();

        // Total assigns this month
        $assignsThisMonth = Assign::whereBetween('plan_delivery_date', [$monthStart, $monthEnd])->count();

        // Total assigns
        $totalAssigns = Assign::count();

        // Assigns by user
        $assignsByUser = Assign::select(DB::raw('COUNT(*) as count, delivery_id'))
            ->with('delivery')
            ->whereNotNull('delivery_id')
            ->groupBy('delivery_id')
            ->orderByDesc('count')
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'name' => $item->delivery->name ?? 'Unknown',
                    'count' => $item->count
                ];
            });

        // Assigns by refine_status
        $assignsByStatus = Assign::select(DB::raw('COUNT(*) as count, refine_status'))
            ->whereNotNull('refine_status')
            ->groupBy('refine_status')
            ->orderByDesc('count')
            ->get()
            ->map(function ($item) {
                return [
                    'status' => $item->refine_status ?? 'Unnamed',
                    'count' => $item->count
                ];
            });

        return response()->json([
            'assignsToday' => $assignsToday,
            'assignsThisMonth' => $assignsThisMonth,
            'totalAssigns' => $totalAssigns,
            'assignsByUser' => $assignsByUser,
            'assignsByStatus' => $assignsByStatus,
        ]);
    }
}