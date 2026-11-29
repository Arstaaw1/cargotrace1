<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipmentApiController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $filters = $request->only(['search', 'status', 'carrier_id', 'transport_mode']);
        $shipments = $this->shipmentService->getFilteredShipments($filters, $user, $request->get('per_page', 15));

        return response()->json([
            'status'  => 'success',
            'message' => 'Shipments retrieved successfully.',
            'data'    => $shipments,
        ]);
    }

    public function show(Request $request, Shipment $shipment): JsonResponse
    {
        $user = $request->user();
        if ($user->isCustomer() && $shipment->user_id !== $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden.'], 403);
        }

        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items', 'trackingEventsChronological', 'exceptions']);

        return response()->json([
            'status' => 'success',
            'data'   => $shipment,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (!$request->user()->hasRole('admin', 'operator')) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'tracking_number'    => 'nullable|string|unique:shipments,tracking_number|max:50',
            'reference_number'   => 'nullable|string|max:50',
            'user_id'            => 'nullable|exists:users,id',
            'carrier_id'         => 'nullable|exists:carriers,id',
            'origin_id'          => 'required|exists:locations,id',
            'destination_id'     => 'required|exists:locations,id|different:origin_id',
            'sender_name'        => 'required|string|max:255',
            'sender_phone'       => 'nullable|string|max:30',
            'receiver_name'      => 'required|string|max:255',
            'receiver_phone'     => 'nullable|string|max:30',
            'transport_mode'     => 'required|in:sea,air,land,multimodal',
            'cargo_type'         => 'required|string|max:100',
            'weight_kg'          => 'required|numeric|min:0',
            'quantity'           => 'required|integer|min:1',
            'status'             => 'required|in:pending,confirmed,picked_up,in_transit,at_port,out_for_delivery,delivered,delayed,cancelled',
            'shipping_date'      => 'nullable|date',
            'estimated_delivery' => 'nullable|date',
        ]);

        if (empty($validated['user_id'])) {
            $defaultCustomer = \App\Models\User::where('role', \App\Models\User::ROLE_CUSTOMER)->first();
            if ($defaultCustomer) {
                $validated['user_id'] = $defaultCustomer->id;
            }
        }

        $shipment = $this->shipmentService->createShipment($validated, $request->user()->id);

        return response()->json([
            'status'  => 'success',
            'message' => 'Shipment created successfully.',
            'data'    => $shipment,
        ], 201);
    }

    public function update(Request $request, Shipment $shipment): JsonResponse
    {
        if (!$request->user()->hasRole('admin', 'operator')) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'reference_number'   => 'nullable|string|max:50',
            'status'             => 'sometimes|in:pending,confirmed,picked_up,in_transit,at_port,out_for_delivery,delivered,delayed,cancelled',
            'carrier_id'         => 'nullable|exists:carriers,id',
            'weight_kg'          => 'nullable|numeric|min:0',
            'estimated_delivery' => 'nullable|date',
        ]);

        $this->shipmentService->updateShipment($shipment, $validated, $request->user()->id);

        return response()->json([
            'status'  => 'success',
            'message' => 'Shipment updated successfully.',
            'data'    => $shipment->fresh(),
        ]);
    }

    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden. Admin access required.'], 403);
        }

        $shipment->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Shipment deleted successfully.',
        ]);
    }
}
