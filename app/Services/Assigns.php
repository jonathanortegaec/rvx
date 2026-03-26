<?php
namespace App\Services;

use App\Models\Assign;

class Assigns
{

    public function process($date, $sequencesInput, $user, $route, $missing_packages)
    {
        $sequences = $this->parseSequences($sequencesInput);
        $missingpackages = $this->parseSequences($missing_packages);
        if (empty($sequences)) {
            throw new \InvalidArgumentException("No valid sequences provided.");
        }

        foreach ($sequences as $sequence) {
            if (in_array($sequence, $missingpackages)) {
                continue; // Skip missing packages
            }
            Assign::updateOrCreate(
                [
                    'plan_delivery_date' => $date,
                    'sequence' => $sequence,
                    'route' => $route,
                ],
                [
                    'delivery_id' => $user->id,
                    'refine_status' => 'assigned',
                    'status' => 'New',
                ]
            );
        }

    }

    public function updateRefundStatus($date, $route, array $toRefund = [], array $toReassign = [])
    {
        if (!empty($toRefund)) {
            Assign::where('plan_delivery_date', $date)
                ->where('route', $route)
                ->whereIn('sequence', $toRefund)
                ->update(['refine_status' => 'refund']);
        }

        if (!empty($toReassign)) {
            Assign::where('plan_delivery_date', $date)
                ->where('route', $route)
                ->whereIn('sequence', $toReassign)
                ->where('refine_status', 'refund')
                ->update(['refine_status' => 'assigned']);
        }
    }

    public function deleteRemovedSequences($date, $route, array $removedSequences = [])
    {
        if (!empty($removedSequences)) {
            Assign::where('plan_delivery_date', $date)
                ->where('route', $route)
                ->whereIn('sequence', $removedSequences)
                ->where('status', 'New')
                ->delete();
        }
    }

    public function parseSequences($input)
    {
        $sequences = [];
        $parts = explode(',', trim($input));
        foreach ($parts as $part) {
            $part = trim($part);
            if (strpos($part, '-') !== false) {
                [$start, $end] = explode('-', $part);
                $start = (int) trim($start);
                $end = (int) trim($end);
                for ($i = $start; $i <= $end; $i++) {
                    $sequences[] = $i;
                }
            } else {
                $sequences[] = (int) $part;
            }
        }
        return array_unique($sequences);
    }
}