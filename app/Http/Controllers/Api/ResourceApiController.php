<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\ShipmentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResourceApiController extends Controller
{
    public function carriers(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data'   => Carrier::where('is_active', true)->get(),
        ]);
    }

    public function locations(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data'   => Location::orderBy('country')->orderBy('city')->get(),
        ]);
    }

    public function exceptions(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = ShipmentException::with('shipment')->latest();

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn($q) => $q->where('user_id', $user->id));
        }

        return response()->json([
            'status' => 'success',
            'data'   => $query->paginate(15),
        ]);
    }

    public function storeException(Request $request): JsonResponse
    {
        if (!$request->user()->hasRole('admin', 'operator')) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'shipment_id' => 'required|exists:shipments,id',
            'type'        => 'required|in:delayed,customs_hold,weather_delay,port_congestion,documentation_issue,damaged,misrouted,address_issue,other',
            'severity'    => 'required|in:low,medium,high',
            'description' => 'required|string',
        ]);

        $exception = ShipmentException::create([
            'shipment_id' => $validated['shipment_id'],
            'reported_by' => $request->user()->id,
            'type'        => $validated['type'],
            'severity'    => $validated['severity'],
            'status'      => 'open',
            'description' => $validated['description'],
            'reported_at' => now(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Exception logged.',
            'data'    => $exception,
        ], 201);
    }
}
