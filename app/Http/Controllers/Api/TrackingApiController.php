<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingApiController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

    public function track(Request $request, string $trackingNumber): JsonResponse
    {
        $shipment = Shipment::where('tracking_number', $trackingNumber)
            ->orWhere('reference_number', $trackingNumber)
            ->with(['origin', 'destination', 'carrier', 'trackingEventsChronological'])
            ->first();

        if (!$shipment) {
            return response()->json([
                'status'  => 'error',
                'message' => "Shipment not found for tracking number: {$trackingNumber}",
            ], 404);
        }

        // If authenticated as customer, verify access
        if ($request->user() && $request->user()->isCustomer() && $shipment->user_id !== $request->user()->id) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden.'], 403);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'tracking_number'       => $shipment->tracking_number,
                'status'                => $shipment->status,
                'transport_mode'        => $shipment->transport_mode,
                'carrier'               => $shipment->carrier?->name,
                'origin'                => $shipment->origin->formatted_location,
                'destination'           => $shipment->destination->formatted_location,
                'shipping_date'         => $shipment->shipping_date?->toISOString(),
                'estimated_delivery'    => $shipment->estimated_delivery?->toISOString(),
                'is_delayed'            => $shipment->is_delayed,
                'delay_hours'           => $shipment->delay_hours,
                'current_location_name' => $shipment->current_location_name,
                'timeline'              => $shipment->trackingEventsChronological,
            ],
        ]);
    }

    public function storeEvent(Request $request, Shipment $shipment): JsonResponse
    {
        if (!$request->user()->hasRole('admin', 'operator')) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'status'        => 'required|in:pending,confirmed,picked_up,in_transit,at_port,out_for_delivery,delivered,delayed,cancelled',
            'title'         => 'required|string|max:255',
            'description'   => 'nullable|string',
            'location_name' => 'required|string|max:255',
            'country'       => 'nullable|string|max:100',
            'latitude'      => 'nullable|numeric|between:-90,90',
            'longitude'     => 'nullable|numeric|between:-180,180',
            'event_time'    => 'nullable|date',
        ]);

        $event = $this->trackingService->addEvent($shipment, $validated, $request->user()->id);

        return response()->json([
            'status'  => 'success',
            'message' => 'Tracking event logged.',
            'data'    => $event,
        ], 201);
    }
}
