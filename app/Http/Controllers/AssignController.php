<?php

namespace App\Http\Controllers;

use App\Models\Assign;
use App\Models\Catalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AssignController extends Controller
{
    public function index(Request $request)
    {
        $query = Assign::with('delivery');

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('route', 'like', "%{$search}%")
                  ->orWhere('customer_account_code', 'like', "%{$search}%")
                  ->orWhere('status', 'like', "%{$search}%")
                  ->orWhereHas('delivery', function ($deliveryQuery) use ($search) {
                      $deliveryQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by status if provided
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $assigns = $query->orderBy('created_at', 'desc')->orderBy('route')->orderBy('sequence')->paginate(25)->appends($request->query());

        // Get assign statuses from catalog
        $assignStatuses = Catalog::byGroup('assign_status')
            ->active()
            ->ordered()
            ->get(['key', 'value']);

        // Get all users for driver selection
        $users = \App\Models\User::select('id', 'name')->get();

        return Inertia::render('Assigns/Index', [
            'assigns' => $assigns,
            'assignStatuses' => $assignStatuses,
            'users' => $users,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Assigns/Create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'route' => 'required|string',
            'sequence' => 'sometimes|integer',
            'address' => 'sometimes|string',
            'unit' => 'sometimes|string',
            'zip_code' => 'sometimes|string',
            'tracking_no' => 'sometimes|string',
            'status' => 'sometimes|string',
            'final_status' => 'sometimes|string',
            'weight' => 'sometimes|numeric',
            'weight_type' => 'sometimes|string',
            'courier_code' => 'sometimes|string',
            'fleet_name' => 'sometimes|string',
            'driver_name' => 'sometimes|string',
            'customer_account_id' => 'sometimes|string',
            'customer_account_code' => 'sometimes|string',
            'plan_delivery_date' => 'sometimes|date',
            'mis_sort_route' => 'sometimes|string',
            'mis_sort_driver' => 'sometimes|string',
            'mis_sort_driver_fleet' => 'sometimes|string',
            'payment_types' => 'sometimes|string',
            'refine_status' => 'sometimes|string',
            'price' => 'sometimes|numeric',
            'same_address_deduction_zone' => 'sometimes|string',
            'route_name' => 'sometimes|string',
            'delivery_assign_date' => 'sometimes|date',
            'refine_address' => 'sometimes|string',
            'dsp_adjust' => 'sometimes|numeric',
            'same_address_price_adjust' => 'sometimes|numeric',
            'route_price_adjust' => 'sometimes|numeric',
            'final_price' => 'sometimes|numeric',
            'note' => 'sometimes|string',
            'confirm_rate' => 'sometimes|numeric',
        ]);

        Assign::create($data);
        return redirect()->route('assigns.index')->with('success', 'Assign created');
    }

    public function edit(Assign $assign)
    {
        // Get assign statuses from catalog
        $assignStatuses = Catalog::byGroup('assign_status')
            ->active()
            ->ordered()
            ->get(['key', 'value']);

        // Get all users for driver selection
        $users = \App\Models\User::select('id', 'name')->get();

        return Inertia::render('Assigns/Edit', [
            'assign' => $assign,
            'assignStatuses' => $assignStatuses,
            'users' => $users,
        ]);
    }

    public function update(Request $request, Assign $assign)
    {
        $data = $request->validate([
            'route' => 'required|string',
            'customer_account_code' => 'sometimes|string',
            'plan_delivery_date' => 'sometimes|date',
            'price' => 'sometimes|numeric',
            'status' => 'sometimes|string',
            'delivery_assign_date' => 'sometimes|date',
            'delivery_id' => 'sometimes|exists:users,id',
        ]);
        $assign->update($data);
        return redirect()->route('assigns.index')->with('success', 'Assign updated');
    }

    public function apiUpdate(Request $request, Assign $assign)
    {
        $data = $request->validate([
            'route' => 'sometimes|required|string',
            'sequence' => 'sometimes|integer',
            'address' => 'sometimes|string',
            'unit' => 'sometimes|string',
            'zip_code' => 'sometimes|string',
            'tracking_no' => 'sometimes|string',
            'status' => 'sometimes|string',
            'final_status' => 'sometimes|string',
            'weight' => 'sometimes|numeric',
            'weight_type' => 'sometimes|string',
            'courier_code' => 'sometimes|string',
            'fleet_name' => 'sometimes|string',
            'driver_name' => 'sometimes|string',
            'customer_account_id' => 'sometimes|string',
            'customer_account_code' => 'sometimes|string',
            'plan_delivery_date' => 'sometimes|date',
            'mis_sort_route' => 'sometimes|string',
            'mis_sort_driver' => 'sometimes|string',
            'mis_sort_driver_fleet' => 'sometimes|string',
            'payment_types' => 'sometimes|string',
            'refine_status' => 'sometimes|string',
            'price' => 'sometimes|numeric',
            'same_address_deduction_zone' => 'sometimes|string',
            'route_name' => 'sometimes|string',
            'delivery_assign_date' => 'sometimes|date',
            'refine_address' => 'sometimes|string',
            'dsp_adjust' => 'sometimes|numeric',
            'same_address_price_adjust' => 'sometimes|numeric',
            'route_price_adjust' => 'sometimes|numeric',
            'final_price' => 'sometimes|numeric',
            'note' => 'sometimes|string',
            'confirm_rate' => 'sometimes|numeric',
            'delivery_id' => 'sometimes|exists:users,id',
        ]);
        $assign->update($data);
        return response()->json([
            'success' => true,
            'message' => 'Assign updated successfully',
            'assign' => $assign,
        ]);
    }

    public function destroy(Assign $assign)
    {
        $assign->delete();
        return redirect()->route('assigns.index')->with('success', 'Assign deleted');
    }
}
