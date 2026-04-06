<?php
namespace App\Services;

use App\Models\Assign;

class Assigns
{

    public function process($date, $sequencesInput, $user, $route, $missing_packages, $missed_packages = null)
    {
        $sequences = $this->parseSequences($sequencesInput);
        $missingPackages = $this->parseSequences($missing_packages);
        $missedPackages = $this->parseSequences($missed_packages);

        if (empty($sequences)) {
            throw new \InvalidArgumentException("No valid sequences provided.");
        }

        foreach ($sequences as $sequence) {
            if (in_array($sequence, $missingPackages, true)) {
                continue; // Skip not scanned packages
            }

            $isMissed = in_array($sequence, $missedPackages, true);

            Assign::updateOrCreate(
                [
                    'sequence' => $sequence,
                    'route' => $route,
                ],
                [
                    'delivery_id' => $user->id,
                    'status' => $isMissed ? 'missed' : 'New',
                    'internal_status' => 'assigned',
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

    public function updateMissedStatus($date, $route, array $toMissed = [], array $toReassign = [])
    {
        if (!empty($toMissed)) {
            Assign::where('plan_delivery_date', $date)
                ->where('route', $route)
                ->whereIn('sequence', $toMissed)
                ->update(['status' => 'missed']);
        }

        if (!empty($toReassign)) {
            Assign::where('plan_delivery_date', $date)
                ->where('route', $route)
                ->whereIn('sequence', $toReassign)
                ->where('status', 'missed')
                ->update(['status' => 'New']);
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
        $input = trim((string) $input);
        if ($input === '') {
            return [];
        }

        $parts = explode(',', $input);
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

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