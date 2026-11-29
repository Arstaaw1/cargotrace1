<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(): View
    {
        $carriers = Carrier::withCount('shipments')->latest()->paginate(10);
        return view('carriers.index', compact('carriers'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (!auth()->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'code'          => 'required|string|max:20|unique:carriers,code',
            'contact_email' => 'nullable|email',
            'phone'         => 'nullable|string|max:30',
            'website'       => 'nullable|url',
            'country'       => 'required|string|max:100',
            'service_type'  => 'required|in:sea,air,land,multimodal',
        ]);

        $carrier = Carrier::create($validated);
        AuditService::log('carrier_created', 'carrier', "Carrier {$carrier->name} ({$carrier->code}) created.");

        return redirect()->back()->with('success', "Carrier {$carrier->name} added successfully.");
    }
}
