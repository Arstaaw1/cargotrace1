<?php

namespace App\Services;

use App\Models\Shipment;
use Carbon\Carbon;

class EtaService
{
    /**
     * Calculate and update delay parameters on a shipment.
     * Rules:
     * - If shipment is not delivered or cancelled, and current time > estimated_delivery:
     *     Delay hours = diffInHours(now, estimated_delivery)
     *     Severity: 1-12h = low, 13-48h = medium, >48h = high
     * - If already delivered:
     *     Delay hours based on diff between actual_delivery and estimated_delivery.
     */
    public function evaluateDelay(Shipment $shipment): Shipment
    {
        if ($shipment->status === Shipment::STATUS_CANCELLED) {
            $shipment->is_delayed = false;
            $shipment->delay_severity = 'none';
            $shipment->delay_hours = 0;
            return $shipment;
        }

        if (!$shipment->estimated_delivery) {
            return $shipment;
        }

        $now = now();
        $targetTime = ($shipment->status === Shipment::STATUS_DELIVERED && $shipment->actual_delivery)
            ? $shipment->actual_delivery
            : $now;

        if ($targetTime->greaterThan($shipment->estimated_delivery)) {
            $delayHours = (int) $shipment->estimated_delivery->diffInHours($targetTime);
            
            $severity = 'low';
            if ($delayHours > 48) {
                $severity = 'high';
            } elseif ($delayHours > 12) {
                $severity = 'medium';
            }

            $shipment->is_delayed = true;
            $shipment->delay_hours = $delayHours;
            $shipment->delay_severity = $severity;
            
            if (!$shipment->delay_reason) {
                $shipment->delay_reason = "Exceeded estimated delivery schedule by {$delayHours} hours.";
            }

            if ($shipment->status !== Shipment::STATUS_DELIVERED) {
                $shipment->status = Shipment::STATUS_DELAYED;
            }
        } else {
            $shipment->is_delayed = false;
            $shipment->delay_hours = 0;
            $shipment->delay_severity = 'none';
        }

        return $shipment;
    }
}
