@extends('layouts.app')

@section('title', __('Shipment') . ' ' . $shipment->tracking_number . ' — CargoTrace')
@section('page-title', __('Shipment Manifest & Trajectory'))

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    #route-map { height: 380px; width: 100%; border-radius: 1rem; z-index: 10; }
    .vessel-icon-marker {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #0284C7;
        border: 2px solid #FFFFFF;
        box-shadow: 0 3px 8px rgba(2, 132, 199, 0.5);
        color: #FFFFFF;
        font-size: 15px;
        cursor: pointer;
    }
    .plane-icon-marker {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #6366F1;
        border: 2px solid #FFFFFF;
        box-shadow: 0 3px 8px rgba(99, 102, 241, 0.5);
        color: #FFFFFF;
        font-size: 15px;
        cursor: pointer;
    }
    .marker-pulse-sea {
        animation: pulse-sea 2s infinite;
    }
    .marker-pulse-air {
        animation: pulse-air 2s infinite;
    }
    .marker-pulse-delayed {
        background: #DC2626 !important;
        box-shadow: 0 3px 8px rgba(220, 38, 38, 0.6) !important;
        animation: pulse-red 2s infinite !important;
    }
    @keyframes pulse-sea {
        0% { box-shadow: 0 0 0 0 rgba(2, 132, 199, 0.6); }
        70% { box-shadow: 0 0 0 10px rgba(2, 132, 199, 0); }
        100% { box-shadow: 0 0 0 0 rgba(2, 132, 199, 0); }
    }
    @keyframes pulse-air {
        0% { box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.6); }
        70% { box-shadow: 0 0 0 10px rgba(99, 102, 241, 0); }
        100% { box-shadow: 0 0 0 0 rgba(99, 102, 241, 0); }
    }
    @keyframes pulse-red {
        0% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(220, 38, 38, 0); }
        100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
    }
</style>
@endpush

@section('content')
<div class="space-y-6">

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- 1. SHIPMENT HEADER BANNER                                            --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            
            {{-- Primary Identifiers & Badges --}}
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-2xl font-black font-mono tracking-tight text-slate-900">{{ $shipment->tracking_number }}</span>
                    <span class="badge badge-{{ $shipment->status }} text-xs px-3 py-1 font-bold">
                        {{ $shipment->status_label }}
                    </span>
                    @if($shipment->is_delayed)
                        <span class="inline-flex items-center px-2.5 py-1 bg-red-100 text-red-700 font-bold text-xs rounded-full border border-red-200">
                            <span class="w-2 h-2 rounded-full bg-red-600 mr-1.5 animate-pulse"></span>
                            {{ __('DELAYED') }} (+{{ $shipment->delay_hours }}h • {{ strtoupper(__($shipment->delay_severity ?? 'MEDIUM')) }})
                        </span>
                    @endif
                    <span class="px-2.5 py-1 bg-slate-100 text-slate-600 font-semibold text-xs rounded-lg uppercase tracking-wider">
                        {{ __($shipment->transport_mode) }} {{ __('Freight') }}
                    </span>
                </div>

                {{-- Cargo title & Quick metadata --}}
                <div class="flex flex-wrap items-center text-xs text-slate-500 gap-y-1 gap-x-4">
                    <span class="font-bold text-slate-800 text-sm">📦 {{ $shipment->cargo_type }}</span>
                    <span>•</span>
                    <span>{{ __('Ref:') }} <strong class="text-slate-800">{{ $shipment->reference_number ?? __('Direct Booking') }}</strong></span>
                    <span>•</span>
                    <span>{{ __('Registered:') }} <strong class="text-slate-700">{{ $shipment->created_at->format('M d, Y - H:i') }}</strong></span>
                </div>
            </div>

            {{-- Action Controls --}}
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('shipments.index') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                    &larr; {{ __('Back to Manifest') }}
                </a>
                @if(auth()->user()->hasRole('admin', 'operator'))
                <a href="{{ route('shipments.edit', $shipment->id) }}" class="px-3.5 py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold rounded-xl transition">
                    {{ __('Edit Shipment') }}
                </a>
                <button onclick="document.getElementById('eventModal').classList.remove('hidden')" class="btn-primary text-xs font-bold px-4 py-2 rounded-xl shadow-xs transition flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>{{ __('Add Checkpoint') }}</span>
                </button>
                @endif
            </div>

        </div>

        {{-- Highlight Bar: Current Location & Estimated Arrival --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-xs">
            <div class="p-3 bg-slate-50/80 rounded-xl border border-slate-100 flex items-start space-x-2.5">
                <span class="text-base text-teal-600 mt-0.5">📍</span>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Current Telemetry Location') }}</span>
                    <span class="font-extrabold text-slate-900 text-xs sm:text-sm">
                        {{ $shipment->current_location_name ?? __('In Transit') }}
                    </span>
                    <p class="text-[10px] text-slate-400 mt-0.5 font-mono">
                        {{ number_format($shipment->current_lat ?? $shipment->origin->latitude, 4) }}, {{ number_format($shipment->current_lng ?? $shipment->origin->longitude, 4) }}
                    </p>
                </div>
            </div>

            <div class="p-3 bg-blue-50/60 rounded-xl border border-blue-100 flex items-start space-x-2.5">
                <span class="text-base text-blue-600 mt-0.5">⏱️</span>
                <div>
                    <span class="text-[10px] uppercase font-bold text-blue-500 block">{{ __('Estimated Arrival (ETA)') }}</span>
                    <span class="font-extrabold text-blue-700 text-xs sm:text-sm">
                        {{ $shipment->estimated_delivery?->format('M d, Y - H:i') ?? 'TBD' }}
                    </span>
                    <p class="text-[10px] text-blue-500 mt-0.5">
                        {{ $shipment->estimated_delivery ? $shipment->estimated_delivery->diffForHumans() : 'Under Calculation' }}
                    </p>
                </div>
            </div>

            <div class="p-3 bg-slate-50/80 rounded-xl border border-slate-100 flex items-start space-x-2.5">
                <span class="text-base text-indigo-600 mt-0.5">🚢</span>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Carrier Partner') }}</span>
                    <span class="font-extrabold text-slate-900 text-xs sm:text-sm">
                        {{ $shipment->carrier->name ?? __('Direct Carrier') }}
                    </span>
                    <p class="text-[10px] text-slate-500 mt-0.5">
                        Code: {{ $shipment->carrier->code ?? 'N/A' }} • {{ strtoupper(__($shipment->transport_mode)) }}
                    </p>
                </div>
            </div>
        </div>

    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- 2. ROUTE & INTERACTIVE LEAFLET MAP SECTION                           --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Route Overview Specifications (1 col) --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide border-b border-slate-100 pb-2">
                {{ __('Origin & Destination Corridor') }}
            </h3>

            <div class="space-y-4 text-xs">
                
                {{-- Origin Hub --}}
                <div class="p-3 bg-blue-50/50 rounded-xl border border-blue-100">
                    <div class="flex items-center space-x-1.5 text-blue-700 font-bold text-[10px] uppercase mb-1">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600 inline-block"></span>
                        <span>{{ __('Origin Port / Hub') }}</span>
                    </div>
                    <div class="font-extrabold text-slate-900 text-sm">{{ $shipment->origin->name }}</div>
                    <p class="text-slate-600 mt-0.5">{{ $shipment->origin->city }}, {{ $shipment->origin->country }}</p>
                    <div class="mt-1 flex items-center space-x-2 text-[10px] text-slate-400 font-mono">
                        <span>UN/LOCODE: {{ $shipment->origin->code }}</span>
                        <span>•</span>
                        <span>{{ number_format($shipment->origin->latitude, 3) }}, {{ number_format($shipment->origin->longitude, 3) }}</span>
                    </div>
                </div>

                {{-- Destination Hub --}}
                <div class="p-3 bg-emerald-50/50 rounded-xl border border-emerald-100">
                    <div class="flex items-center space-x-1.5 text-emerald-700 font-bold text-[10px] uppercase mb-1">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-600 inline-block"></span>
                        <span>{{ __('Destination Port / Hub') }}</span>
                    </div>
                    <div class="font-extrabold text-slate-900 text-sm">{{ $shipment->destination->name }}</div>
                    <p class="text-slate-600 mt-0.5">{{ $shipment->destination->city }}, {{ $shipment->destination->country }}</p>
                    <div class="mt-1 flex items-center space-x-2 text-[10px] text-slate-400 font-mono">
                        <span>UN/LOCODE: {{ $shipment->destination->code }}</span>
                        <span>•</span>
                        <span>{{ number_format($shipment->destination->latitude, 3) }}, {{ number_format($shipment->destination->longitude, 3) }}</span>
                    </div>
                </div>

                {{-- Departure & Transit Summary --}}
                <div class="pt-2 border-t border-slate-100 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400 text-[11px]">{{ __('Departure Date') }}</span>
                        <span class="font-bold text-slate-800">{{ $shipment->shipping_date?->format('M d, Y') ?? 'Immediate' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400 text-[11px]">{{ __('Transit Days Elapsed') }}</span>
                        <span class="font-bold text-slate-800">
                            {{ $shipment->shipping_date ? abs(round($shipment->shipping_date->diffInDays(now(), false))) . ' days' : '1 day' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400 text-[11px]">{{ __('Lifecycle Progress') }}</span>
                        <span class="font-bold text-blue-600 uppercase">{{ $shipment->status_label }}</span>
                    </div>
                </div>

            </div>
        </div>

        {{-- Leaflet Interactive Route Trajectory (2 cols) --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">{{ __('Live Route Trajectory') }}</h3>
                    <p class="text-[11px] text-slate-500">{{ __('Visualisasi rute telemetri posisi aktif dan koridor transportasi') }}</p>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-full {{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }} uppercase">
                        {{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? '🚢 ' . __('Jalur Kapal (Laut)') : '✈️ ' . __('Jalur Pesawat (Udara)') }}
                    </span>
                    <button type="button" onclick="window.fitShipmentBounds()" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold rounded-lg transition">
                        {{ __('Pusat Peta') }}
                    </button>
                </div>
            </div>

            {{-- Map Canvas --}}
            <div id="route-map"></div>

            {{-- Map Legend & Telemetry Disclaimer --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between text-[11px] text-slate-500 pt-2 border-t border-slate-100 gap-2">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="flex items-center space-x-1.5">
                        <span class="w-2.5 h-2.5 rounded-full {{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? 'bg-sky-600' : 'bg-indigo-600' }} inline-block"></span>
                        <span>{{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? __('Pelabuhan Asal') : __('Bandara Asal') }}</span>
                    </span>
                    <span class="flex items-center space-x-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-600 inline-block"></span>
                        <span>{{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? __('Pelabuhan Tujuan') : __('Bandara Tujuan') }}</span>
                    </span>
                    <span class="flex items-center space-x-1.5">
                        <span class="w-2.5 h-2.5 rounded-full {{ $shipment->is_delayed ? 'bg-red-600' : ($shipment->status === 'delivered' ? 'bg-emerald-600' : (($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? 'bg-sky-600' : 'bg-indigo-600')) }} inline-block"></span>
                        <span>{{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? __('Posisi Kapal') : __('Posisi Pesawat') }}</span>
                    </span>
                    <span class="flex items-center space-x-1.5">
                        <span class="w-4 h-0.5 border-b-2 border-dashed {{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? 'border-sky-500' : 'border-indigo-500' }} inline-block"></span>
                        <span>{{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? __('Lintasan Jalur Kapal') : __('Lintasan Jalur Pesawat') }}</span>
                    </span>
                </div>
                <p class="text-slate-400 italic text-[10px]">
                    * GNSS / Satellite AIS Telemetry — Educational Global Tracking Platform.
                </p>
            </div>
        </div>

    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- 3. SHIPMENT OVERVIEW: PARTIES, CARGO, & MANIFEST SPECS               --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

        {{-- Shipper & Consignee Parties --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4 text-xs">
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide border-b border-slate-100 pb-2">
                {{ __('Supply Chain Parties') }}
            </h3>

            {{-- Sender --}}
            <div class="space-y-1">
                <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Shipper / Exporter') }}</span>
                <span class="font-extrabold text-slate-900 text-sm">{{ $shipment->sender_name }}</span>
                <p class="text-slate-500 text-[11px] leading-relaxed">{{ $shipment->sender_address ?? __('Port of Origin Area') }}</p>
                @if($shipment->sender_phone)
                    <p class="text-slate-400 text-[10px]">📞 {{ $shipment->sender_phone }}</p>
                @endif
            </div>

            {{-- Receiver --}}
            <div class="pt-3 border-t border-slate-100 space-y-1">
                <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Consignee / Importer') }}</span>
                <span class="font-extrabold text-slate-900 text-sm">{{ $shipment->receiver_name }}</span>
                <p class="text-slate-500 text-[11px] leading-relaxed">{{ $shipment->receiver_address ?? __('Consignee Delivery Yard') }}</p>
                @if($shipment->receiver_phone)
                    <p class="text-slate-400 text-[10px]">📞 {{ $shipment->receiver_phone }}</p>
                @endif
            </div>

            {{-- Client Account --}}
            <div class="pt-3 border-t border-slate-100">
                <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Managed Client Account') }}</span>
                <span class="font-bold text-slate-900">{{ $shipment->customer->name ?? __('Walk-in Commercial Customer') }}</span>
                <p class="text-slate-400 text-[11px]">{{ $shipment->customer->company ?? __('Commercial Freight') }}</p>
            </div>
        </div>

        {{-- Cargo Manifest Specifications --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4 text-xs">
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide border-b border-slate-100 pb-2">
                {{ __('Cargo Manifest Specifications') }}
            </h3>

            <div class="grid grid-cols-2 gap-3">
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="text-[10px] text-slate-400 uppercase font-bold block">{{ __('Declared Cargo') }}</span>
                    <span class="font-extrabold text-slate-900">{{ $shipment->cargo_type }}</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="text-[10px] text-slate-400 uppercase font-bold block">{{ __('Gross Weight') }}</span>
                    <span class="font-extrabold text-slate-900">{{ number_format($shipment->weight_kg, 2) }} kg</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="text-[10px] text-slate-400 uppercase font-bold block">{{ __('Cargo Volume') }}</span>
                    <span class="font-extrabold text-slate-900">{{ $shipment->volume_cbm ?? '—' }} CBM</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="text-[10px] text-slate-400 uppercase font-bold block">{{ __('Package Quantity') }}</span>
                    <span class="font-extrabold text-slate-900">{{ $shipment->quantity }} {{ __('Units') }}</span>
                </div>
            </div>

            @if($shipment->cargo_description)
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                <span class="text-[10px] uppercase font-bold text-slate-400 block mb-1">{{ __('Manifest Notes') }}</span>
                <p class="text-slate-600 text-[11px] leading-relaxed">{{ $shipment->cargo_description }}</p>
            </div>
            @endif

            {{-- Line Items --}}
            @if($shipment->items->count() > 0)
            <div class="space-y-1.5 pt-2 border-t border-slate-100">
                <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Itemized Manifest Details') }}</span>
                @foreach($shipment->items as $item)
                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50 text-[11px]">
                    <span class="font-semibold text-slate-800">{{ $item->item_name }}</span>
                    <span class="font-mono text-slate-500">{{ $item->quantity }} pcs • ${{ number_format($item->declared_value ?? 0) }}</span>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- 4. DELIVERY INFORMATION & EXCEPTION INTELLIGENCE (Section 5)        --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4 text-xs">
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide border-b border-slate-100 pb-2">
                {{ __('Delivery & Exception Intelligence') }}
            </h3>

            {{-- ETA vs Actual Delivery --}}
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-slate-400 font-semibold">{{ __('Estimated Arrival (ETA):') }}</span>
                    <span class="font-bold text-blue-600 font-mono">{{ $shipment->estimated_delivery?->format('M d, Y - H:i') ?? 'TBD' }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-400 font-semibold">{{ __('Actual Delivery:') }}</span>
                    @if($shipment->actual_delivery)
                        <span class="font-bold text-emerald-600 font-mono">{{ $shipment->actual_delivery->format('M d, Y - H:i') }}</span>
                    @else
                        <span class="text-slate-400 italic">{{ __('Pending Arrival') }}</span>
                    @endif
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-400 font-semibold">{{ __('Delay Duration:') }}</span>
                    @if($shipment->is_delayed)
                        <span class="px-2 py-0.5 rounded bg-red-100 text-red-700 font-bold font-mono">
                            +{{ $shipment->delay_hours }} {{ __('Hours') }}
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold">
                            {{ __('On Schedule (0h)') }}
                        </span>
                    @endif
                </div>
                @if($shipment->is_delayed && $shipment->delay_reason)
                <div class="p-3 bg-red-50 rounded-xl border border-red-200 text-red-700">
                    <span class="font-bold block text-[11px]">{{ __('Delay Assessment Reason:') }}</span>
                    <p class="text-[11px] mt-0.5 leading-relaxed">{{ $shipment->delay_reason }}</p>
                </div>
                @endif
            </div>

            {{-- Exception Incidents --}}
            <div class="pt-3 border-t border-slate-100 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase font-bold text-slate-400">{{ __('Exception Incidents') }}</span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $shipment->exceptions->count() > 0 ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $shipment->exceptions->count() }} {{ __('Recorded') }}
                    </span>
                </div>

                @forelse($shipment->exceptions as $exc)
                <div class="p-2.5 rounded-xl border border-amber-200 bg-amber-50/70 space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-amber-900 uppercase text-[10px]">{{ str_replace('_', ' ', $exc->type) }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase {{ $exc->severity === 'high' ? 'bg-red-200 text-red-800' : 'bg-amber-200 text-amber-800' }}">
                            {{ $exc->severity_label }}
                        </span>
                    </div>
                    <p class="text-amber-800 text-[11px] leading-relaxed">{{ $exc->description }}</p>
                    <div class="text-[9px] text-amber-600 font-mono">{{ __('Status') }}: <strong>{{ $exc->status_label }}</strong> • {{ __('Reported') }} {{ $exc->reported_at?->format('M d, H:i') }}</div>
                </div>
                @empty
                <p class="text-slate-400 italic text-[11px] py-2">{{ __('No active or historical exceptions recorded for this shipment.') }}</p>
                @endforelse
            </div>

        </div>

    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- 4B. LIVE PORT / HUB WEATHER INTELLIGENCE (OPEN-METEO API)            --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    @php
        $weatherHubs = [
            ['title' => __('Origin Hub Weather'), 'hub' => $shipment->origin, 'weather' => $originWeather ?? null],
            ['title' => __('Destination Hub Weather'), 'hub' => $shipment->destination, 'weather' => $destinationWeather ?? null],
        ];
    @endphp
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-slate-100 pb-2.5 gap-1">
            <div>
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">{{ __('Live Hub Weather Conditions') }}</h3>
                <p class="text-[11px] text-slate-500">{{ __('Real-time meteorological telemetry at origin and destination hubs') }}</p>
            </div>
            <span class="text-[10px] font-semibold text-sky-700 bg-sky-50 border border-sky-200 px-2.5 py-0.5 rounded-full w-fit">
                Open-Meteo API
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            @foreach($weatherHubs as $item)
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-4">
                <div class="space-y-1 min-w-0">
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ $item['title'] }}</span>
                    <div class="font-extrabold text-slate-900 truncate">
                        {{ $item['hub']->city ?? '—' }}, {{ $item['hub']->country ?? '' }}
                    </div>
                    <p class="text-[11px] text-slate-500 truncate">{{ $item['hub']->name ?? '' }}</p>
                </div>

                @if($item['weather'])
                <div class="text-right flex-shrink-0">
                    <div class="flex items-center justify-end space-x-1.5">
                        <span class="text-xl leading-none">{{ $item['weather']['icon'] }}</span>
                        <span class="text-lg font-black text-slate-900 font-mono">{{ $item['weather']['temperature'] }}°C</span>
                    </div>
                    <div class="text-[11px] font-bold text-sky-700">{{ __($item['weather']['condition']) }}</div>
                    <div class="text-[10px] text-slate-400 font-mono">
                        {{ __('Wind') }}: {{ $item['weather']['wind_speed'] ?? '—' }} km/h
                        @if(!is_null($item['weather']['humidity']))
                            • RH {{ $item['weather']['humidity'] }}%
                        @endif
                    </div>
                </div>
                @else
                <div class="text-right flex-shrink-0">
                    <span class="text-[11px] text-slate-400 italic">{{ __('Weather data unavailable') }}</span>
                </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- 5. HISTORICAL TRACKING TIMELINE                                      --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-5">
        
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-slate-100 gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wide">{{ __('Historical Tracking Timeline') }}</h3>
                <p class="text-xs text-slate-500">{{ __('Chronological verification checkpoints logged along the journey from booking to destination') }}</p>
            </div>
            <span class="text-xs font-bold text-slate-700 bg-slate-100 px-3 py-1 rounded-xl w-fit">
                {{ $shipment->trackingEventsChronological->count() }} {{ __('Checkpoints Logged') }}
            </span>
        </div>

        {{-- Visual Process Steps Indicator --}}
        @php
            $stages = [
                ['key' => 'confirmed',        'label' => __('Confirmed')],
                ['key' => 'picked_up',        'label' => __('Picked Up')],
                ['key' => 'in_transit',       'label' => __('In Transit')],
                ['key' => 'at_port',          'label' => __('At Port / Customs')],
                ['key' => 'out_for_delivery', 'label' => __('Out for Delivery')],
                ['key' => 'delivered',        'label' => __('Delivered')],
            ];
            $currentStatus = $shipment->status;
            $passed = true;
        @endphp
        <div class="overflow-x-auto pb-2">
            <div class="flex items-center min-w-[620px] justify-between text-xs py-2 px-1">
                @foreach($stages as $st)
                @php
                    $isDelivered = $currentStatus === 'delivered';
                    $isMatch = $currentStatus === $st['key'];
                    $hasPassed = $shipment->trackingEventsChronological->contains('status', $st['key']);
                @endphp
                <div class="flex-1 flex flex-col items-center relative">
                    <div class="w-7 h-7 rounded-full flex items-center justify-center font-bold text-[11px] mb-1.5 transition-all
                        {{ $isMatch ? 'bg-blue-600 text-white ring-4 ring-blue-100 scale-110 shadow-md' : ($hasPassed ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-500') }}">
                        @if($hasPassed && !$isMatch)
                            ✓
                        @else
                            {{ $loop->iteration }}
                        @endif
                    </div>
                    <span class="text-[11px] font-semibold text-center {{ $isMatch ? 'text-blue-600 font-bold' : ($hasPassed ? 'text-slate-800' : 'text-slate-400') }}">
                        {{ $st['label'] }}
                    </span>
                </div>
                @if(!$loop->last)
                <div class="flex-1 h-0.5 bg-slate-200 relative -top-3">
                    <div class="h-full {{ $hasPassed ? 'bg-emerald-400' : 'bg-slate-200' }}"></div>
                </div>
                @endif
                @endforeach
            </div>
        </div>

        {{-- Detailed Chronological Timeline Cards --}}
        <div class="relative pl-6 space-y-6 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
            @forelse($shipment->trackingEventsChronological as $index => $event)
            <div class="relative text-xs">
                {{-- Dot indicator --}}
                <div class="absolute -left-6 top-1 w-5 h-5 rounded-full border-2 border-white {{ $loop->last ? 'bg-blue-600 ring-4 ring-blue-100' : 'bg-slate-400' }}"></div>
                
                <div class="bg-slate-50/60 p-4 rounded-xl border border-slate-100 hover:bg-slate-50 transition space-y-1">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                        <span class="font-extrabold text-slate-900 text-sm flex items-center space-x-2">
                            <span>{{ $event->title }}</span>
                            <span class="badge badge-{{ $event->status }} text-[10px] px-2 py-0.5">{{ __(ucwords(str_replace('_', ' ', $event->status))) }}</span>
                        </span>
                        <span class="text-[11px] text-slate-400 font-mono">{{ $event->event_time->format('M d, Y - H:i') }} UTC</span>
                    </div>
                    <p class="font-semibold text-blue-700">📍 {{ $event->location_name }} {{ $event->country ? '(' . $event->country . ')' : '' }}</p>
                    @if($event->description)
                        <p class="text-slate-600 pt-1 text-[11px] leading-relaxed border-t border-slate-100 mt-2">
                            {{ $event->description }}
                        </p>
                    @endif
                </div>
            </div>
            @empty
            <p class="text-xs text-slate-400 py-8 text-center">{{ __('No tracking events recorded yet for this manifest.') }}</p>
            @endforelse
        </div>

    </div>

</div>

{{-- Modal Add Tracking Event (Admin & Operator) --}}
@if(auth()->user()->hasRole('admin', 'operator'))
<div id="eventModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-sm font-bold text-slate-900 uppercase">{{ __('Log Tracking Checkpoint') }}</h3>
            <button onclick="document.getElementById('eventModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>

        <form method="POST" action="{{ route('tracking.store', $shipment->id) }}" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Status Transition') }}</label>
                <select name="status" class="form-input text-xs" required>
                    @foreach($shipment->allowedNextStatuses() as $st)
                        <option value="{{ $st }}" {{ $shipment->status === $st ? 'selected' : '' }}>
                            {{ __(ucwords(str_replace('_', ' ', $st))) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Event Checkpoint Title') }} *</label>
                <input type="text" name="title" required placeholder="{{ __('e.g. Departed Singapore Transshipment Hub') }}" class="form-input text-xs">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Location Facility Name') }} *</label>
                <input type="text" name="location_name" required placeholder="{{ __('e.g. Port of Singapore Terminal 3') }}" class="form-input text-xs">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Latitude') }}</label>
                    <input type="number" step="any" name="latitude" placeholder="1.2644" value="{{ $shipment->current_lat }}" class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Longitude') }}</label>
                    <input type="number" step="any" name="longitude" placeholder="103.8400" value="{{ $shipment->current_lng }}" class="form-input text-xs">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Event Timestamp') }} *</label>
                <input type="datetime-local" name="event_time" value="{{ now()->format('Y-m-d\TH:i') }}" required class="form-input text-xs">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Operational Description') }}</label>
                <textarea name="description" rows="2" class="form-input text-xs" placeholder="{{ __('Checkpoint inspection notes...') }}"></textarea>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('eventModal').classList.add('hidden')" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">{{ __('Cancel') }}</button>
                <button type="submit" class="btn-primary text-xs font-bold px-4 py-2 rounded-xl">{{ __('Save Checkpoint') }}</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const originLat = {{ $shipment->origin->latitude }};
    const originLng = {{ $shipment->origin->longitude }};
    const destLat   = {{ $shipment->destination->latitude }};
    const destLng   = {{ $shipment->destination->longitude }};
    const currLat   = {{ $shipment->current_lat ?? $shipment->origin->latitude }};
    const currLng   = {{ $shipment->current_lng ?? $shipment->origin->longitude }};
    const trackingNumber = '{{ $shipment->tracking_number }}';
    const isSea = ('{{ $shipment->transport_mode }}' === 'sea' || '{{ $shipment->transport_mode }}' === 'multimodal');
    const isDelayed = {{ $shipment->is_delayed ? 'true' : 'false' }};
    const isDelivered = '{{ $shipment->status }}' === 'delivered';
    const modeColor = isSea ? '#0284C7' : '#6366F1';

    const MARITIME_ROUTES = {
        'CT-JKT-1001': [
            [-6.1039, 106.8828], [-4.8000, 106.8500], [-3.0000, 106.9000],
            [-1.2000, 105.8000], [0.5000, 104.5000], [1.2500, 103.8000], [1.2644, 103.8400]
        ],
        'CT-SUB-2002': [
            [-7.1982, 112.7339], [-6.2000, 114.5000], [-4.5000, 117.2000],
            [-1.0000, 118.8000], [1.5000, 120.5000], [4.0000, 123.0000],
            [10.0000, 126.5000], [20.0000, 132.0000], [28.0000, 136.0000],
            [34.5000, 139.5000], [35.6190, 139.7960]
        ],
        'CT-SIN-3003': [
            [1.2644, 103.8400], [2.5000, 101.5000], [5.5000, 97.5000],
            [6.0000, 90.0000], [6.0000, 75.0000], [10.0000, 58.0000],
            [12.5000, 47.0000], [12.5000, 43.5000], [18.0000, 39.5000],
            [27.5000, 34.0000], [29.9000, 32.5000], [34.0000, 20.0000],
            [37.0000, 11.5000], [36.1400, -5.3500], [42.0000, -9.5000],
            [46.0000, -6.0000], [50.0000, -1.0000], [51.9054, 4.4666]
        ],
        'CT-SHA-4004': [
            [31.2304, 121.4737], [28.0000, 123.0000], [24.0000, 119.5000],
            [18.0000, 115.0000], [10.0000, 111.0000], [3.0000, 108.0000],
            [-1.5000, 108.5000], [-4.5000, 107.5000], [-6.1039, 106.8828]
        ],
        'CT-LAX-6006': [
            [-6.1039, 106.8828], [-4.5000, 112.0000], [-1.0000, 118.8000],
            [3.5000, 124.0000], [12.0000, 135.0000], [18.0000, 150.0000],
            [22.0000, 168.0000], [25.0000, -175.0000], [28.0000, -155.0000],
            [31.0000, -135.0000], [33.7430, -118.2670]
        ],
        'CT-DXB-7007': [
            [25.0113, 55.0617], [26.3000, 56.4000], [24.5000, 58.5000],
            [17.0000, 56.0000], [12.5000, 47.0000], [12.5000, 43.5000],
            [20.0000, 38.5000], [29.9000, 32.5000], [34.0000, 20.0000],
            [37.0000, 11.5000], [36.1400, -5.3500], [43.0000, -9.5000],
            [48.0000, -5.0000], [51.0000, 1.5000], [53.8000, 8.5000],
            [53.5323, 9.9678]
        ],
        'CT-HKG-8008': [
            [22.3526, 114.1127], [17.0000, 116.0000], [9.5000, 119.5000],
            [3.0000, 123.5000], [-3.0000, 127.0000], [-8.5000, 130.0000],
            [-10.2000, 136.5000], [-10.5000, 142.2000], [-14.0000, 148.0000],
            [-22.0000, 153.0000], [-30.0000, 154.0000], [-33.9712, 151.2173]
        ],
        'CT-PKG-9009': [
            [2.9999, 101.3924], [1.8000, 102.8000], [1.2000, 103.8000],
            [-0.5000, 104.8000], [-2.5000, 106.0000], [-4.5000, 106.5000],
            [-6.1039, 106.8828]
        ],
        'CT-SUB-1111': [
            [-7.1982, 112.7339], [-5.8000, 108.5000], [-6.0000, 105.2000],
            [-5.0000, 95.0000], [2.0000, 75.0000], [10.0000, 60.0000],
            [12.5000, 43.5000], [20.0000, 38.5000], [29.9000, 32.5000],
            [36.0000, 15.0000], [36.0000, -5.5000], [45.0000, -7.0000],
            [50.0000, -1.0000], [51.9054, 4.4666]
        ],
        'CT-SHA-1212': [
            [31.2304, 121.4737], [26.0000, 124.0000], [24.5000, 126.0000],
            [15.0000, 130.0000], [5.0000, 138.0000], [-5.2000, 145.8000],
            [-10.0000, 151.0000], [-18.0000, 155.0000], [-28.0000, 154.5000],
            [-33.9712, 151.2173]
        ]
    };

    function buildFlightArc(origin, dest) {
        const pts = [];
        const numPoints = 20;
        const dLat = dest[0] - origin[0];
        const dLng = dest[1] - origin[1];
        const dist = Math.sqrt(dLat * dLat + dLng * dLng);
        const arcHeight = Math.min(dist * 0.12, 8);

        for (let i = 0; i <= numPoints; i++) {
            const t = i / numPoints;
            const lat = (1 - t) * origin[0] + t * dest[0] + Math.sin(t * Math.PI) * arcHeight;
            const lng = (1 - t) * origin[1] + t * dest[1];
            pts.push([lat, lng]);
        }
        return pts;
    }

    const map = L.map('route-map', {
        scrollWheelZoom: false
    }).setView([currLat, currLng], 4);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors | CargoTrace ' + (isSea ? 'Maritime AIS' : 'Aviation ADS-B'),
        maxZoom: 18
    }).addTo(map);

    // Custom Origin Marker
    const originMarker = L.circleMarker([originLat, originLng], { 
        color: modeColor, 
        fillColor: modeColor, 
        fillOpacity: 0.9, 
        radius: 9,
        weight: 2
    }).addTo(map).bindPopup(`
        <div class="text-xs space-y-1 p-1">
            <span class="font-bold uppercase text-[10px] block" style="color:${modeColor};">
                ${isSea ? '⚓ {{ __("Pelabuhan Asal:") }}' : '🛫 {{ __("Bandara Asal:") }}'}
            </span>
            <strong class="text-slate-900 block text-sm">{{ $shipment->origin->name }}</strong>
            <p class="text-slate-500">{{ $shipment->origin->city }}, {{ $shipment->origin->country }} ({{ $shipment->origin->code }})</p>
        </div>
    `);

    // Custom Destination Marker (Emerald Green)
    const destMarker = L.circleMarker([destLat, destLng], { 
        color: '#059669', 
        fillColor: '#10B981', 
        fillOpacity: 0.9, 
        radius: 9,
        weight: 2
    }).addTo(map).bindPopup(`
        <div class="text-xs space-y-1 p-1">
            <span class="font-bold text-emerald-700 uppercase text-[10px] block">
                ${isSea ? '⚓ {{ __("Pelabuhan Tujuan:") }}' : '🛬 {{ __("Bandara Tujuan:") }}'}
            </span>
            <strong class="text-slate-900 block text-sm">{{ $shipment->destination->name }}</strong>
            <p class="text-slate-500">{{ $shipment->destination->city }}, {{ $shipment->destination->country }} ({{ $shipment->destination->code }})</p>
        </div>
    `);

    // Trajectory Polyline
    let trajectory = [];
    if (isSea) {
        trajectory = MARITIME_ROUTES[trackingNumber] || [
            [originLat, originLng],
            [currLat, currLng],
            [destLat, destLng]
        ];
    } else {
        trajectory = buildFlightArc([originLat, originLng], [destLat, destLng]);
    }

    const polyline = L.polyline(trajectory, { 
        color: modeColor, 
        weight: isSea ? 3 : 2.5, 
        dashArray: isSea ? '6, 6' : '3, 6', 
        opacity: 0.8 
    }).addTo(map);

    // Current Waypoint Marker (Vessel / Aircraft DivIcon)
    const markerClass = isSea ? 'vessel-icon-marker' : 'plane-icon-marker';
    const pulseClass = isDelayed ? 'marker-pulse-delayed' : (isSea ? 'marker-pulse-sea' : 'marker-pulse-air');
    const iconSymbol = isSea ? '🚢' : '✈️';

    const customIcon = L.divIcon({
        className: 'custom-shipment-icon',
        html: `<div class="${markerClass} ${pulseClass}">${iconSymbol}</div>`,
        iconSize: [32, 32],
        iconAnchor: [16, 16],
        popupAnchor: [0, -18]
    });

    const currMarker = L.marker([currLat, currLng], { icon: customIcon }).addTo(map).bindPopup(`
        <div class="text-xs space-y-1 p-1">
            <span class="font-bold uppercase text-[10px] block ${isDelayed ? 'text-red-600' : 'text-teal-700'}">
                ${isSea ? '🚢 {{ __("Posisi Kapal (Sea Freight)") }}' : '✈️ {{ __("Posisi Pesawat (Air Cargo)") }}'}
            </span>
            <strong class="text-slate-900 block text-sm">{{ $shipment->current_location_name ?? 'In Transit' }}</strong>
            <p class="text-slate-600 font-semibold">Status: <span class="badge badge-{{ $shipment->status }}">{{ $shipment->status_label }}</span></p>
            <p class="text-slate-400 font-mono text-[10px]">${currLat.toFixed(4)}, ${currLng.toFixed(4)}</p>
            ${isDelayed ? '<p class="text-red-600 font-bold text-[10px]">{{ __("Delay assessment active") }}</p>' : ''}
        </div>
    `).openPopup();

    window.fitShipmentBounds = function() {
        map.fitBounds(polyline.getBounds().pad(0.2));
    };

    window.fitShipmentBounds();
});
</script>
@endpush
@endsection
