<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

    /**
     * Public / Authenticated search tracking screen
     */
    public function index(Request $request): View
    {
        $queryNumber = trim($request->get('q', ''));
        $shipment = null;
        $error = null;

        if ($queryNumber !== '') {
            $shipment = Shipment::where('tracking_number', $queryNumber)
                ->orWhere('reference_number', $queryNumber)
                ->with(['origin', 'destination', 'carrier', 'trackingEventsChronological', 'exceptions'])
                ->first();

            if (!$shipment) {
                $error = "No shipment found matching tracking or reference number: \"{$queryNumber}\". Please verify your entry.";
            } elseif (auth()->check() && auth()->user()->isCustomer() && $shipment->user_id !== auth()->id()) {
                $shipment = null;
                $error = "You are not authorized to view this shipment record.";
            }
        }

        return view('tracking.index', compact('shipment', 'queryNumber', 'error'));
    }

    /**
     * Store new tracking event (Operators & Admins only)
     */
    public function storeEvent(Request $request, Shipment $shipment): RedirectResponse
    {
        if (!auth()->user()->hasRole('admin', 'operator')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'status'        => 'required|in:pending,confirmed,picked_up,in_transit,at_port,out_for_delivery,delivered,delayed,cancelled',
            'title'         => 'required|string|max:255',
            'description'   => 'nullable|string',
            'location_name' => 'required|string|max:255',
            'country'       => 'nullable|string|max:100',
            'latitude'      => 'nullable|numeric|between:-90,90',
            'longitude'     => 'nullable|numeric|between:-180,180',
            'event_time'    => 'required|date',
        ]);

        $this->trackingService->addEvent($shipment, $validated, $request->user()->id);

        return redirect()->back()->with('success', 'Tracking event logged successfully!');
    }
}
