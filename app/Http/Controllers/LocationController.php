<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        $locations = Location::withCount(['outboundShipments', 'inboundShipments'])->orderBy('country')->orderBy('city')->paginate(12);
        return view('locations.index', compact('locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (!auth()->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'code'         => 'nullable|string|max:20|unique:locations,code',
            'city'         => 'required|string|max:100',
            'state'        => 'nullable|string|max:100',
            'country'      => 'required|string|max:100',
            'country_code' => 'nullable|string|max:5',
            'type'         => 'required|in:port,airport,warehouse,distribution_center,transit_hub,other',
            'latitude'     => 'required|numeric|between:-90,90',
            'longitude'    => 'required|numeric|between:-180,180',
            'timezone'     => 'required|string|max:50',
        ]);

        $location = Location::create($validated);
        AuditService::log('location_created', 'location', "Location {$location->name} ({$location->city}, {$location->country}) created.");

        return redirect()->back()->with('success', "Location {$location->name} created successfully.");
    }
}
