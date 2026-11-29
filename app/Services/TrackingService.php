<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Support\Facades\DB;

class TrackingService
{
    public function __construct(
        protected EtaService $etaService
    ) {}

    /**
     * Add tracking event and automatically update shipment location & status.
     */
    public function addEvent(Shipment $shipment, array $data, ?int $userId = null): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $userId) {
            $event = TrackingEvent::create([
                'shipment_id'   => $shipment->id,
                'created_by'    => $userId ?? auth()->id(),
                'status'        => $data['status'] ?? $shipment->status,
                'title'         => $data['title'],
                'description'   => $data['description'] ?? null,
                'location_name' => $data['location_name'],
                'country'       => $data['country'] ?? null,
                'latitude'      => $data['latitude'] ?? null,
                'longitude'     => $data['longitude'] ?? null,
                'event_time'    => $data['event_time'] ?? now(),
            ]);

            // Update shipment's current coordinate and location
            $shipment->current_lat = $event->latitude ?? $shipment->current_lat;
            $shipment->current_lng = $event->longitude ?? $shipment->current_lng;
            $shipment->current_location_name = $event->location_name;

            // Update status if provided
            if (!empty($data['status'])) {
                $shipment->status = $data['status'];
                if ($data['status'] === Shipment::STATUS_DELIVERED && !$shipment->actual_delivery) {
                    $shipment->actual_delivery = $event->event_time;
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
