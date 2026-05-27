<?php

namespace App\Http\Controllers;

use App\Models\Assign;
use App\Models\InternalAssign;
use App\Models\User;
use App\Models\Catalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Services\Assigns;

class InternalAssignController extends Controller
{
    public function __construct()
    {
        /*$this->middleware(function ($request, $next) {
            if (auth()->user()->role->name !== 'admin') {
                abort(403, 'Unauthorized');
            }
            return $next($request);
        });*/
    }

    public function index()
    {
        $internalAssigns = InternalAssign::with('user')
            ->orderBy('plan_delivery_date', 'desc')
            ->paginate(15);
        return Inertia::render('InternalAssigns/Index', [
            'internalAssigns' => $internalAssigns,
        ]);
    }

    public function create()
    {
        $deliveryUsers = User::whereHas('role', fn($q) => $q->where('name', 'delivery'))->get();
        $packageTypes = Catalog::byGroup('package_type')
            ->active()
            ->ordered()
            ->get(['id','key', 'value']);
        return Inertia::render('InternalAssigns/Create', [
            'deliveryUsers' => $deliveryUsers,
            'packageTypes' => $packageTypes
        ]);
    }

    public function checkDuplicateSequences(Request $request)
    {
        $request->validate([
            'plan_delivery_date' => 'required|date',
            'route' => 'required|string',
            'sequences' => 'required|string',
            'missing_packages' => 'nullable|string',
        ]);

        $service_assigns = new Assigns();
        $assignedSequences = array_diff(
            $service_assigns->parseSequences($request->sequences),
            $service_assigns->parseSequences($request->missing_packages)
        );

        if (empty($assignedSequences)) {
            return response()->json(['duplicate' => false, 'matches' => []]);
        }

        $conflicts = Assign::where('plan_delivery_date', $request->plan_delivery_date)
            ->where('route', $request->route)
            ->whereIn('sequence', $assignedSequences)
            ->pluck('sequence')
            ->unique()
            ->values()
            ->all();

        return response()->json(['duplicate' => !empty($conflicts), 'matches' => $conflicts]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'plan_delivery_date' => 'required|date',
            'route' => 'required|string',
            'sequences' => 'required|string',
            'missing_packages' => 'nullable|string',
            'missed_packages' => 'nullable|string',
            'refund_sequences' => 'nullable|string',
            'package_counts' => 'required|array',
            'package_counts.*' => 'nullable|integer|min:0',
            'status' => 'required|in:pending,completed,cancelled',
            'notes' => 'nullable|string',
        ]);

        $user = User::find($request->user_id);
        $date = $request->plan_delivery_date;
        $sequencesInput = $request->sequences;
        $refundSequencesInput = $request->refund_sequences;

        $service_assigns = new Assigns();
        $assignedSequences = array_diff(
            $service_assigns->parseSequences($sequencesInput),
            $service_assigns->parseSequences($request->missing_packages)
        );
        if (!empty($assignedSequences)) {
            $conflicts = Assign::where('plan_delivery_date', $date)
                ->where('route', $request->route)
                ->whereIn('sequence', $assignedSequences)
                ->pluck('sequence')
                ->unique()
                ->values()
                ->all();

            if (!empty($conflicts)) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['sequences' => 'Los paquetes ya están asignados en esta fecha y ruta: ' . implode(', ', $conflicts)]);
            }
        }

        $service_assigns->process(
            $date,
            $sequencesInput,
            $user,
            $request->route,
            $request->missing_packages,
            $request->missed_packages
        );

        $request->validate([
            'package_prices' => 'required|array',
            'package_prices.*' => 'nullable|numeric|min:0',
        ]);

        // Validate that package counts sum equals sequences - missing_packages
        $sequencesArr = $service_assigns->parseSequences($sequencesInput);
        $missingArr = $service_assigns->parseSequences($request->missing_packages);
        $expectedTotal = count($sequencesArr) - count($missingArr);
        $packageCounts = array_map('intval', $request->input('package_counts', []));
        $sumCounts = array_sum($packageCounts);
        if ($sumCounts !== $expectedTotal) {
            return redirect()->back()->withInput()->withErrors(['package_counts' => "The sum of package quantities must equal the number of sequences ({$expectedTotal})."]);
        }

        $refundSequences = $service_assigns->parseSequences($refundSequencesInput);
        $service_assigns->updateRefundStatus($date, $request->route, $refundSequences);

        $internalAssign = InternalAssign::create([
            'user_id' => $request->user_id,
            'plan_delivery_date' => $date,
            'route' => $request->route,
            'sequences' => $sequencesInput,
            'missing_packages' => $request->missing_packages,
            'missed_packages' => $request->missed_packages,
            'refund_sequences' => $refundSequencesInput,
            'driver_name' => $user->name,
            'status' => $request->status,
            'notes' => $request->notes,
        ]);

        // Attach package counts and prices to pivot
        $packagePrices = array_map('floatval', $request->input('package_prices', []));
        $attach = [];
        foreach ($packageCounts as $catalogId => $qty) {
            $attach[$catalogId] = [
                'quantity' => intval($qty),
                'price' => isset($packagePrices[$catalogId]) ? $packagePrices[$catalogId] : 0,
            ];
        }
        if (!empty($attach)) {
            $internalAssign->packageTypes()->attach($attach);
        }


        return redirect()->route('internal-assigns.index')->with('success', 'Assignment created successfully');
    }

    public function show(InternalAssign $internalAssign)
    {
        $internalAssign->load('user');

        return Inertia::render('InternalAssigns/Show', [
            'internalAssign' => $internalAssign,
        ]);
    }

    public function edit(InternalAssign $internalAssign)
    {
        $deliveryUsers = User::whereHas('role', fn($q) => $q->where('name', 'delivery'))->get();

        $internalAssign->load('user');

        $packageTypes = Catalog::byGroup('package_type')
            ->active()
            ->ordered()
            ->get(['id','key','value']);

        $packageCounts = [];
        $packagePrices = [];
        foreach ($internalAssign->packageTypes as $pt) {
            $packageCounts[$pt->id] = $pt->pivot->quantity;
            $packagePrices[$pt->id] = $pt->pivot->price ?? floatval($pt->value);
        }

        return Inertia::render('InternalAssigns/Edit', [
            'internalAssign' => $internalAssign,
            'deliveryUsers' => $deliveryUsers,
            'packageTypes' => $packageTypes,
            'packageCounts' => $packageCounts,
            'packagePrices' => $packagePrices,
        ]);
    }

    public function update(Request $request, InternalAssign $internalAssign)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'plan_delivery_date' => 'required|date',
            'route' => 'required|string',
            'sequences' => 'required|string',
            'missing_packages' => 'nullable|string',
            'missed_packages' => 'nullable|string',
            'refund_sequences' => 'nullable|string',
            'package_counts' => 'required|array',
            'package_counts.*' => 'nullable|integer|min:0',
            'package_prices' => 'required|array',
            'package_prices.*' => 'nullable|numeric|min:0',
            'status' => 'required|in:pending,completed,cancelled',
            'notes' => 'nullable|string',
        ]);

        $user = User::find($request->user_id);
        $date = $request->plan_delivery_date;
        $sequencesInput = $request->sequences;
        $refundSequencesInput = $request->refund_sequences;

        $service_assigns = new Assigns();

        // Parse old and new sequences to find removals
        $oldSequences = $service_assigns->parseSequences($internalAssign->sequences);
        $newSequences = $service_assigns->parseSequences($sequencesInput);
        $removedSequences = array_diff($oldSequences, $newSequences);

        // Delete removed sequences from Assign table if they have status 'New'
        $service_assigns->deleteRemovedSequences($internalAssign->plan_delivery_date, $internalAssign->route, $removedSequences);

        $oldRoute = $internalAssign->route;
        $oldDate = $internalAssign->plan_delivery_date;
        $oldRefundSeq = $service_assigns->parseSequences($internalAssign->refund_sequences);
        $newRefundSeq = $service_assigns->parseSequences($refundSequencesInput);
        $oldMissedSeq = $service_assigns->parseSequences($internalAssign->missed_packages);
        $newMissedSeq = $service_assigns->parseSequences($request->missed_packages);

        // Revert refund status on removed sequences or changed route/date
        $refundToReassign = [];
        if ($oldDate !== $date || $oldRoute !== $request->route) {
            $refundToReassign = $oldRefundSeq;
        } else {
            $refundToReassign = array_diff($oldRefundSeq, $newRefundSeq);
        }
        $service_assigns->updateRefundStatus($oldDate, $oldRoute, [], $refundToReassign);

        // Apply updated refund status on new selections
        $refundToSet = array_diff($newRefundSeq, $oldRefundSeq);
        $service_assigns->updateRefundStatus($date, $request->route, $refundToSet, []);

        // Revert missed status on removed sequences or changed route/date
        $missedToReassign = [];
        if ($oldDate !== $date || $oldRoute !== $request->route) {
            $missedToReassign = $oldMissedSeq;
        } else {
            $missedToReassign = array_diff($oldMissedSeq, $newMissedSeq);
        }
        $service_assigns->updateMissedStatus($oldDate, $oldRoute, [], $missedToReassign);

        // Apply updated missed status on new selections
        $missedToSet = array_diff($newMissedSeq, $oldMissedSeq);
        $service_assigns->updateMissedStatus($date, $request->route, $missedToSet, []);

        $internalAssign->update([
            'user_id' => $request->user_id,
            'plan_delivery_date' => $date,
            'route' => $request->route,
            'sequences' => $sequencesInput,
            'missing_packages' => $request->missing_packages,
            'missed_packages' => $request->missed_packages,
            'refund_sequences' => $refundSequencesInput,
            'driver_name' => $user->name,
            'status' => $request->status,
            'notes' => $request->notes,
        ]);

        // Update Assign records if date/sequences changed
        $service_assigns->process(
            $date,
            $sequencesInput,
            $user,
            $request->route,
            $request->missing_packages,
            $request->missed_packages
        );

        // Validate and sync package counts
        $sequencesArr = $service_assigns->parseSequences($sequencesInput);
        $missingArr = $service_assigns->parseSequences($request->missing_packages);
        $expectedTotal = count($sequencesArr) - count($missingArr);
        $packageCounts = array_map('intval', $request->input('package_counts', []));
        $packagePrices = array_map('floatval', $request->input('package_prices', []));
        $sumCounts = array_sum($packageCounts);
        if ($sumCounts !== $expectedTotal) {
            return redirect()->back()->withInput()->withErrors(['package_counts' => "The sum of package quantities must equal the number of sequences ({$expectedTotal})."]);
        }

        $sync = [];
        foreach ($packageCounts as $catalogId => $qty) {
            $sync[$catalogId] = [
                'quantity' => intval($qty),
                'price' => isset($packagePrices[$catalogId]) ? $packagePrices[$catalogId] : 0,
            ];
        }
        $internalAssign->packageTypes()->sync($sync);

        return redirect()->route('internal-assigns.index')->with('success', 'Assignment updated successfully');
    }

    public function destroy(InternalAssign $internalAssign)
    {
        $internalAssign->delete();

        return redirect()->route('internal-assigns.index')->with('success', 'Assignment deleted successfully');
    }


}