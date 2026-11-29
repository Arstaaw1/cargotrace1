<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = ShipmentException::with(['shipment.origin', 'shipment.destination', 'reporter', 'assignee'])
            ->latest('reported_at');

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn($q) => $q->where('user_id', $user->id));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $exceptions = $query->paginate(12)->withQueryString();
        $openShipments = Shipment::whereNotIn('status', ['delivered', 'cancelled'])->orderBy('tracking_number')->get();

        return view('exceptions.index', compact('exceptions', 'openShipments'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasRole('admin', 'operator')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'shipment_id' => 'required|exists:shipments,id',
            'type'        => 'required|in:delayed,customs_hold,weather_delay,port_congestion,documentation_issue,damaged,misrouted,address_issue,other',
            'severity'    => 'required|in:low,medium,high',
            'description' => 'required|string',
        ]);

        $shipment = Shipment::findOrFail($validated['shipment_id']);

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'reported_by' => auth()->id(),
            'type'        => $validated['type'],
            'severity'    => $validated['severity'],
            'status'      => 'open',
            'description' => $validated['description'],
            'reported_at' => now(),
        ]);

        // If high severity or delayed, mark shipment
        if (in_array($validated['type'], ['delayed', 'weather_delay', 'customs_hold'])) {
            $shipment->is_delayed = true;
            $shipment->delay_severity = $validated['severity'];
            $shipment->delay_reason = "Exception: " . ucwords(str_replace('_', ' ', $validated['type']));
            $shipment->status = Shipment::STATUS_DELAYED;
            $shipment->save();
        }

        AuditService::log('exception_logged', 'exception', "Exception logged for shipment {$shipment->tracking_number}: {$exception->type}");

        if ($shipment->user_id) {
            NotificationService::send(
                $shipment->user_id,
                "Shipment Alert: {$shipment->tracking_number}",
                "An operational exception was reported: " . ucwords(str_replace('_', ' ', $exception->type)),
                'danger',
                $shipment->id,
                route('shipments.show', $shipment->id)
            );
        }

        return redirect()->back()->with('success', 'Shipment exception reported successfully.');
    }

    public function update(Request $request, ShipmentException $exception): RedirectResponse
    {
        if (!auth()->user()->hasRole('admin', 'operator')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'status'           => 'required|in:open,investigating,resolved,closed',
            'resolution_notes' => 'nullable|string',
        ]);

        if ($validated['status'] === 'resolved' && !$exception->resolved_at) {
            $validated['resolved_at'] = now();
        }

        $exception->update($validated);

        AuditService::log('exception_updated', 'exception', "Exception #{$exception->id} status changed to {$exception->status}");

        return redirect()->back()->with('success', "Exception status updated to {$exception->status}.");
    }
}
