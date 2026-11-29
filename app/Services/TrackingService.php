<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        protected EtaService $etaService
    ) {}

    /**
     * Add tracking event and automatically validate & sync shipment location & status.
     */
    public function addEvent(Shipment $shipment, array $data, ?int $userId = null): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $userId) {
            // Lock row to prevent race conditions during concurrent status transitions
            $shipment = Shipment::lockForUpdate()->findOrFail($shipment->id);
            $targetStatus = !empty($data['status']) ? $data['status'] : $shipment->status;

            // Validate status transition when changing status
            if ($targetStatus !== $shipment->status && !$shipment->canTransitionTo($targetStatus)) {
                $currentLabel = ucwords(str_replace('_', ' ', $shipment->status));
                $targetLabel  = ucwords(str_replace('_', ' ', $targetStatus));

                throw ValidationException::withMessages([
                    'status' => __("Invalid status transition from :from to :to.", [
                        'from' => $currentLabel,
                        'to'   => $targetLabel,
                    ]),
                ]);
            }

            $event = TrackingEvent::create([
                'shipment_id'   => $shipment->id,
                'created_by'    => $userId ?? auth()->id(),
                'status'        => $targetStatus,
                'title'         => $data['title'],
                'description'   => $data['description'] ?? null,
                'location_name' => $data['location_name'],
                'country'       => $data['country'] ?? null,
                'latitude'      => $data['latitude'] ?? null,
                'longitude'     => $data['longitude'] ?? null,
                'event_time'    => $data['event_time'] ?? now(),
            ]);

            // Ensure shipment's status and latest coordinates match the chronologically latest valid tracking event
            $latestEvent = $shipment->trackingEvents()
                ->orderBy('event_time', 'desc')
                ->orderBy('id', 'desc')
                ->first();

            if ($latestEvent) {
                $shipment->status = $latestEvent->status;
                $shipment->current_location_name = $latestEvent->location_name;
                $shipment->current_lat = $latestEvent->latitude ?? $shipment->current_lat;
                $shipment->current_lng = $latestEvent->longitude ?? $shipment->current_lng;

                if ($latestEvent->status === Shipment::STATUS_DELIVERED && !$shipment->actual_delivery) {
                    $shipment->actual_delivery = $latestEvent->event_time;
                }
            }

            // Check delay status
            $this->etaService->evaluateDelay($shipment);
            $shipment->save();

            // Log audit
            AuditService::log(
                'tracking_event_added',
                'tracking',
                "Tracking event '{$event->title}' added to shipment {$shipment->tracking_number}.",
                ['event_id' => $event->id, 'status' => $event->status],
                $userId
            );

            // Notify customer if shipment has user_id
            if ($shipment->user_id) {
                NotificationService::send(
                    $shipment->user_id,
                    "Shipment Status Updated: {$shipment->tracking_number}",
                    "Your shipment is now: " . ucwords(str_replace('_', ' ', $shipment->status)) . " at {$event->location_name}.",
                    $shipment->status === Shipment::STATUS_DELIVERED ? 'success' : 'info',
                    $shipment->id,
                    route('shipments.show', $shipment->id)
                );
            }

            return $event;
        });
    }
}
