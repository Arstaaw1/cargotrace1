<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipmentService
{
    public function __construct(
        protected EtaService $etaService,
        protected TrackingService $trackingService
    ) {}

    public function generateTrackingNumber(): string
    {
        do {
            $number = 'CT-' . strtoupper(Str::random(4)) . '-' . rand(1000, 9999);
        } while (Shipment::where('tracking_number', $number)->exists());

        return $number;
    }

    public function getFilteredShipments(array $filters, ?User $user = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination', 'activeExceptions'])
            ->latest('id');

        // Customer scope: only own shipments
        if ($user && $user->isCustomer()) {
            $query->where('user_id', $user->id);
        }

        // Search tracking number or reference
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('sender_name', 'like', "%{$search}%")
                  ->orWhere('receiver_name', 'like', "%{$search}%");
            });
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Carrier filter
        if (!empty($filters['carrier_id'])) {
            $query->where('carrier_id', $filters['carrier_id']);
        }

        // Transport mode filter
        if (!empty($filters['transport_mode'])) {
            $query->where('transport_mode', $filters['transport_mode']);
        }

        // Origin filter
        if (!empty($filters['origin_id'])) {
            $query->where('origin_id', $filters['origin_id']);
        }

        // Destination filter
        if (!empty($filters['destination_id'])) {
            $query->where('destination_id', $filters['destination_id']);
        }

        // Delay filter
        if (isset($filters['is_delayed']) && $filters['is_delayed'] !== '') {
            $query->where('is_delayed', (bool)$filters['is_delayed']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function createShipment(array $data, ?int $creatorId = null): Shipment
    {
        return DB::transaction(function () use ($data, $creatorId) {
            if (empty($data['tracking_number'])) {
                $data['tracking_number'] = $this->generateTrackingNumber();
            }

            $shipment = Shipment::create($data);

            // Re-evaluate delay
            $this->etaService->evaluateDelay($shipment);
            $shipment->save();

            // Create initial tracking event: Created / Picked Up
            $this->trackingService->addEvent($shipment, [
                'status'        => $shipment->status,
                'title'         => 'Shipment Created',
                'description'   => 'Shipment record was registered into CargoTrace visibility system.',
                'location_name' => $shipment->origin->city ?? 'Origin Facility',
                'country'       => $shipment->origin->country ?? 'Global',
                'latitude'      => $shipment->origin->latitude ?? null,
                'longitude'     => $shipment->origin->longitude ?? null,
                'event_time'    => $shipment->shipping_date ?? now(),
            ], $creatorId);

            AuditService::log(
                'shipment_created',
                'shipment',
                "Shipment {$shipment->tracking_number} created.",
                ['id' => $shipment->id],
                $creatorId
            );

            return $shipment;
        });
    }

    public function updateShipment(Shipment $shipment, array $data, ?int $updaterId = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $updaterId) {
            $shipment = Shipment::lockForUpdate()->findOrFail($shipment->id);
            $oldStatus = $shipment->status;
            $newStatus = $data['status'] ?? $oldStatus;

            // Validate status transition BEFORE updating
            if ($newStatus !== $oldStatus && !$shipment->canTransitionTo($newStatus)) {
                $currentLabel = ucwords(str_replace('_', ' ', $oldStatus));
                $targetLabel  = ucwords(str_replace('_', ' ', $newStatus));

                throw \Illuminate\Validation\ValidationException::withMessages([
                    'status' => __("Invalid status transition from :from to :to.", [
                        'from' => $currentLabel,
                        'to'   => $targetLabel,
                    ]),
                ]);
            }

            // Update non-status fields first; status change is synchronized through TrackingService::addEvent
            $nonStatusData = $data;
            unset($nonStatusData['status']);
            $shipment->update($nonStatusData);

            // If status changed manually, record tracking event which also syncs shipment->status & evaluates delay
            if ($newStatus !== $oldStatus) {
                $this->trackingService->addEvent($shipment, [
                    'status'        => $newStatus,
                    'title'         => 'Status Changed to ' . ucwords(str_replace('_', ' ', $newStatus)),
                    'description'   => "Operational status manually updated by operator.",
                    'location_name' => $shipment->current_location_name ?? ($shipment->origin->city ?? 'In Transit Hub'),
                    'country'       => $shipment->origin->country ?? null,
                    'latitude'      => $shipment->current_lat,
                    'longitude'     => $shipment->current_lng,
                    'event_time'    => now(),
                ], $updaterId);

                $shipment->refresh();
            } else {
                $this->etaService->evaluateDelay($shipment);
                $shipment->save();
            }

            AuditService::log(
                'shipment_updated',
                'shipment',
                "Shipment {$shipment->tracking_number} updated.",
                ['changes' => $shipment->getChanges()],
                $updaterId
            );

            return $shipment;
        });
    }
}
