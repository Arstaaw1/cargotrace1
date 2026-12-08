<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ShipmentService;
use App\Services\WeatherService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected ShipmentService $shipmentService,
        protected WeatherService $weatherService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $filters = $request->only(['search', 'status', 'carrier_id', 'transport_mode', 'origin_id', 'destination_id', 'is_delayed']);
        $shipments = $this->shipmentService->getFilteredShipments($filters, $request->user(), 10);

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('country')->orderBy('city')->get();

        return view('shipments.index', compact('shipments', 'carriers', 'locations', 'filters'));
    }

    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('country')->orderBy('city')->get();
        $customers = User::where('role', User::ROLE_CUSTOMER)->orderBy('name')->get();
        $suggestedTrackingNumber = $this->shipmentService->generateTrackingNumber();

        return view('shipments.create', compact('carriers', 'locations', 'customers', 'suggestedTrackingNumber'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Shipment::class);

        $validated = $request->validate([
            'tracking_number'    => 'nullable|string|unique:shipments,tracking_number|max:50',
            'reference_number'   => 'nullable|string|max:50',
            'user_id'            => 'nullable|exists:users,id',
            'carrier_id'         => 'nullable|exists:carriers,id',
            'origin_id'          => 'required|exists:locations,id',
            'destination_id'     => 'required|exists:locations,id|different:origin_id',
            'sender_name'        => 'required|string|max:255',
            'sender_phone'       => 'nullable|string|max:30',
            'sender_address'     => 'nullable|string|max:255',
            'receiver_name'      => 'required|string|max:255',
            'receiver_phone'     => 'nullable|string|max:30',
            'receiver_address'   => 'nullable|string|max:255',
            'transport_mode'     => 'required|in:sea,air,land,multimodal',
            'cargo_type'         => 'required|string|max:100',
            'cargo_description'  => 'nullable|string',
            'weight_kg'          => 'required|numeric|min:0',
            'volume_cbm'         => 'nullable|numeric|min:0',
            'quantity'           => 'required|integer|min:1',
            'status'             => 'required|in:pending,confirmed,picked_up,in_transit,at_port,out_for_delivery,delivered,delayed,cancelled',
            'shipping_date'      => 'nullable|date',
            'estimated_delivery' => 'nullable|date|after_or_equal:shipping_date',
            'notes'              => 'nullable|string',
        ]);

        if (empty($validated['user_id'])) {
            $defaultCustomer = User::where('role', User::ROLE_CUSTOMER)->first();
            if ($defaultCustomer) {
                $validated['user_id'] = $defaultCustomer->id;
            }
        }

        $shipment = $this->shipmentService->createShipment($validated, $request->user()->id);

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', "Shipment {$shipment->tracking_number} successfully registered!");
    }

    public function show(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEventsChronological',
            'exceptions',
        ]);

        $originWeather = $this->weatherService->getCurrentWeather(
            $shipment->origin?->latitude,
            $shipment->origin?->longitude
        );
        $destinationWeather = $this->weatherService->getCurrentWeather(
            $shipment->destination?->latitude,
            $shipment->destination?->longitude
        );

        return view('shipments.show', compact('shipment', 'originWeather', 'destinationWeather'));
    }

    public function edit(Shipment $shipment): View
    {
        $this->authorize('update', $shipment);

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('country')->orderBy('city')->get();
        $customers = User::where('role', User::ROLE_CUSTOMER)->orderBy('name')->get();

        return view('shipments.edit', compact('shipment', 'carriers', 'locations', 'customers'));
    }

    public function update(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);

        $validated = $request->validate([
            'reference_number'   => 'nullable|string|max:50',
            'user_id'            => 'nullable|exists:users,id',
            'carrier_id'         => 'nullable|exists:carriers,id',
            'origin_id'          => 'required|exists:locations,id',
            'destination_id'     => 'required|exists:locations,id|different:origin_id',
            'sender_name'        => 'required|string|max:255',
            'sender_phone'       => 'nullable|string|max:30',
            'sender_address'     => 'nullable|string|max:255',
            'receiver_name'      => 'required|string|max:255',
            'receiver_phone'     => 'nullable|string|max:30',
            'receiver_address'   => 'nullable|string|max:255',
            'transport_mode'     => 'required|in:sea,air,land,multimodal',
            'cargo_type'         => 'required|string|max:100',
            'cargo_description'  => 'nullable|string',
            'weight_kg'          => 'required|numeric|min:0',
            'volume_cbm'         => 'nullable|numeric|min:0',
            'quantity'           => 'required|integer|min:1',
            'status'             => 'required|in:pending,confirmed,picked_up,in_transit,at_port,out_for_delivery,delivered,delayed,cancelled',
            'shipping_date'      => 'nullable|date',
            'estimated_delivery' => 'nullable|date',
            'actual_delivery'    => 'nullable|date',
            'delay_reason'       => 'nullable|string',
            'notes'              => 'nullable|string',
        ]);

        $this->shipmentService->updateShipment($shipment, $validated, $request->user()->id);

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', "Shipment {$shipment->tracking_number} updated successfully!");
    }

    public function destroy(Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $trackingNum = $shipment->tracking_number;
        $shipment->delete();

        AuditService::log('shipment_deleted', 'shipment', "Shipment {$trackingNum} was deleted.");

        return redirect()->route('shipments.index')
            ->with('success', "Shipment {$trackingNum} has been deleted.");
    }
}
