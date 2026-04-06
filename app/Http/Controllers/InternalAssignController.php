<?php

namespace App\Http\Controllers;

use App\Models\Assign;
use App\Models\InternalAssign;
use App\Models\User;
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

        return Inertia::render('InternalAssigns/Create', [
            'deliveryUsers' => $deliveryUsers,
        ]);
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
            'status' => 'required|in:pending,completed,cancelled',
            'notes' => 'nullable|string',
        ]);

        $user = User::find($request->user_id);
        $date = $request->plan_delivery_date;
        $sequencesInput = $request->sequences;
        $refundSequencesInput = $request->refund_sequences;

        $service_assigns = new Assigns();
        $service_assigns->process(
            $date,
            $sequencesInput,
            $user,
            $request->route,
            $request->missing_packages,
            $request->missed_packages
        );

        $refundSequences = $service_assigns->parseSequences($refundSequencesInput);
        $service_assigns->updateRefundStatus($date, $request->route, $refundSequences);

        InternalAssign::create([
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

        return Inertia::render('InternalAssigns/Edit', [
            'internalAssign' => $internalAssign,
            'deliveryUsers' => $deliveryUsers,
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

        return redirect()->route('internal-assigns.index')->with('success', 'Assignment updated successfully');
    }

    public function destroy(InternalAssign $internalAssign)
    {
        $internalAssign->delete();

        return redirect()->route('internal-assigns.index')->with('success', 'Assignment deleted successfully');
    }


}