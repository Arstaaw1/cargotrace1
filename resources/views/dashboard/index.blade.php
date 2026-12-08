@extends('layouts.app')

@section('title', __('Global Operations Dashboard'))
@section('page-title', __('Global Operations Dashboard'))

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    #global-map { height: 460px; width: 100%; border-radius: 1rem; z-index: 10; }
    .map-chip {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.28rem 0.65rem;
        border-radius: 0.65rem;
        cursor: pointer;
        transition: all 0.15s ease;
        border: 1px solid #E2E8F0;
        background: #FFFFFF;
        color: #475569;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }
    .map-chip:hover {
        background: #F8FAFC;
        border-color: #CBD5E1;
    }
    .map-chip.active {
        background: #0F172A;
        color: #FFFFFF;
        border-color: #0F172A;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.25);
    }
    .map-chip.active-sea {
        background: #0284C7 !important;
        color: #FFFFFF !important;
        border-color: #0284C7 !important;
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.35) !important;
    }
    .map-chip.active-air {
        background: #6366F1 !important;
        color: #FFFFFF !important;
        border-color: #6366F1 !important;
        box-shadow: 0 2px 6px rgba(99, 102, 241, 0.35) !important;
    }
    .vessel-icon-marker {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #0284C7;
        border: 2px solid #FFFFFF;
        box-shadow: 0 3px 8px rgba(2, 132, 199, 0.5);
        color: #FFFFFF;
        font-size: 14px;
        cursor: pointer;
    }
    .plane-icon-marker {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #6366F1;
        border: 2px solid #FFFFFF;
        box-shadow: 0 3px 8px rgba(99, 102, 241, 0.5);
        color: #FFFFFF;
        font-size: 14px;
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
    .leaflet-popup-content-wrapper {
        border-radius: 0.75rem;
        box-shadow: 0 10px 25px rgba(16, 28, 44, 0.15);
    }
</style>
@endpush

@section('content')
<div class="space-y-6">

    {{-- 1. Modern Operations Hero Banner --}}
    <div class="rounded-2xl p-5 lg:p-7 text-white relative overflow-hidden shadow-md"
         style="background: linear-gradient(135deg, #0F172A 0%, #1E293B 55%, #1E40AF 100%);">
        
        {{-- Decorative background glow --}}
        <div class="absolute -top-20 -right-20 w-72 h-72 rounded-full bg-blue-500/15 blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-20 -left-20 w-72 h-72 rounded-full bg-teal-500/15 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase bg-white/10 text-blue-200 border border-white/15">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-ping"></span>
                        {{ __('CargoTrace Visibility Active') }}
                    </span>
                    <span class="text-xs text-white/70">{{ __('Global Multimodal Network') }}</span>
                </div>
                <h1 class="text-xl lg:text-2xl font-extrabold tracking-tight">
                    {{ \App\Services\GreetingService::getGreeting($user) }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 max-w-2xl leading-relaxed font-normal">
                    {{ \App\Services\GreetingService::getRoleTagline($user) }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
                @if($user->isAdmin())
                    <a href="{{ route('reports.index') }}"
                       class="px-3.5 py-2 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-semibold border border-white/20 transition flex items-center space-x-2 backdrop-blur-sm shadow-xs">
                        <svg class="w-4 h-4 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <span>{{ __('View Reports') }}</span>
                    </a>
                    <a href="{{ route('shipments.index') }}"
                       class="btn-primary text-xs font-semibold px-4 py-2 rounded-xl shadow-md flex items-center space-x-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        <span>{{ __('Operations Manifest') }}</span>
                    </a>
                @elseif($user->isOperator())
                    <a href="{{ route('shipments.create') }}"
                       class="btn-primary text-xs font-semibold px-4 py-2 rounded-xl shadow-md flex items-center space-x-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>{{ __('Register Shipment') }}</span>
                    </a>
                    <a href="{{ route('shipments.index') }}"
                       class="px-3.5 py-2 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-semibold border border-white/20 transition flex items-center space-x-2 backdrop-blur-sm shadow-xs">
                        <svg class="w-4 h-4 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                        </svg>
                        <span>{{ __('Manage Shipments') }}</span>
                    </a>
                @else
                    <a href="{{ route('tracking.index') }}"
                       class="px-3.5 py-2 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-semibold border border-white/20 transition flex items-center space-x-2 backdrop-blur-sm shadow-xs">
                        <svg class="w-4 h-4 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>{{ __('Track Cargo') }}</span>
                    </a>
                    <a href="{{ route('shipments.index') }}"
                       class="btn-primary text-xs font-semibold px-4 py-2 rounded-xl shadow-md flex items-center space-x-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                        <span>{{ __('My Shipments') }}</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- 2. Enterprise KPI Metrics Grid --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        
        <div class="stat-card">
            <div class="flex items-center justify-between text-slate-400 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">{{ __('Total Shipments') }}</span>
                <span class="text-blue-500">📦</span>
            </div>
            <p class="text-2xl font-black text-slate-900">{{ number_format($stats['total_shipments']) }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">{{ __('Active manifest') }}</p>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between text-slate-400 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">{{ __('In Transit') }}</span>
                <span class="text-blue-600">🚢</span>
            </div>
            <p class="text-2xl font-black text-blue-600">{{ number_format($stats['in_transit']) }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">{{ __('En route to hub') }}</p>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between text-slate-400 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">{{ __('Delivered') }}</span>
                <span class="text-emerald-500">✅</span>
            </div>
            <p class="text-2xl font-black text-emerald-600">{{ number_format($stats['delivered']) }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">{{ __('Completed') }}</p>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between text-slate-400 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">{{ __('Pending') }}</span>
                <span class="text-slate-500">⏳</span>
            </div>
            <p class="text-2xl font-black text-slate-700">{{ number_format($stats['pending']) }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">{{ __('Awaiting dispatch') }}</p>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between text-slate-400 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">{{ __('Delayed') }}</span>
                <span class="text-red-500">⚠️</span>
            </div>
            <p class="text-2xl font-black text-red-600">{{ number_format($stats['delayed']) }}</p>
            <p class="text-[10px] text-red-500/80 mt-0.5 font-semibold">{{ __('Rate') }}: {{ $stats['delay_rate'] }}%</p>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between text-slate-400 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">{{ __('Exceptions') }}</span>
                <span class="text-amber-500">🚨</span>
            </div>
            <p class="text-2xl font-black text-amber-600">{{ number_format($stats['active_exceptions']) }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">{{ __('Open incidents') }}</p>
        </div>

    </div>

    {{-- 3. Advanced Global Visibility Map & Filters --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <div class="flex items-center space-x-2">
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">{{ __('Interactive Global Visibility Map') }}</h2>
                    <span id="map-active-count" class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[10px] font-bold">
                        {{ count($mapShipments) }} {{ __('Active Waypoints') }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ __('Peta jalur maritim laut & koridor penerbangan udara internasional ditenagai Leaflet.js.') }}
                </p>
            </div>

            {{-- Interactive Filters: Mode & Status --}}
            <div class="flex flex-wrap items-center gap-2">
                {{-- Selector Jalur / Moda Transportasi --}}
                <div class="flex items-center p-1 bg-slate-100 rounded-xl space-x-1">
                    <span class="text-[10px] font-bold uppercase text-slate-400 px-1.5">{{ __('Pilih Jalur:') }}</span>
                    <button type="button" class="map-chip active" data-filter-group="mode" data-mode="all" onclick="filterMode('all', this)">
                        🌐 {{ __('Semua') }}
                    </button>
                    <button type="button" class="map-chip" data-filter-group="mode" data-mode="sea" onclick="filterMode('sea', this)">
                        🚢 {{ __('Jalur Kapal') }}
                    </button>
                    <button type="button" class="map-chip" data-filter-group="mode" data-mode="air" onclick="filterMode('air', this)">
                        ✈️ {{ __('Jalur Pesawat') }}
                    </button>
                </div>

                {{-- Status Filter --}}
                <div class="flex items-center p-1 bg-slate-100 rounded-xl space-x-1">
                    <span class="text-[10px] font-bold uppercase text-slate-400 px-1.5">Status:</span>
                    <button type="button" class="map-chip active" data-filter-group="status" data-status="all" onclick="filterStatus('all', this)">{{ __('Semua') }}</button>
                    <button type="button" class="map-chip" data-filter-group="status" data-status="in_transit" onclick="filterStatus('in_transit', this)">{{ __('Dalam Perjalanan') }}</button>
                    <button type="button" class="map-chip" data-filter-group="status" data-status="delayed" onclick="filterStatus('delayed', this)">{{ __('Tertunda') }}</button>
                    <button type="button" class="map-chip" data-filter-group="status" data-status="delivered" onclick="filterStatus('delivered', this)">{{ __('Terkirim') }}</button>
                </div>

                <button type="button" class="px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 hover:bg-slate-50 rounded-xl shadow-xs transition" onclick="resetMapBounds()">
                    {{ __('Pusat Peta') }}
                </button>
            </div>
        </div>

        {{-- Map Container --}}
        <div id="global-map"></div>

        {{-- Map Legend & Notice --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between text-[11px] text-slate-500 pt-1 border-t border-slate-100 gap-2">
            <div class="flex flex-wrap items-center gap-3">
                <span class="flex items-center space-x-1.5 font-medium">
                    <span class="w-3.5 h-0.5 border-b-2 border-dashed border-[#0284C7] inline-block"></span>
                    <span>🚢 {{ __('Lintasan Jalur Kapal') }}</span>
                </span>
                <span class="flex items-center space-x-1.5 font-medium">
                    <span class="w-3.5 h-0.5 border-b-2 border-dashed border-[#6366F1] inline-block"></span>
                    <span>✈️ {{ __('Lintasan Jalur Pesawat') }}</span>
                </span>
                <span class="flex items-center space-x-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600 inline-block"></span>
                    <span>{{ __('In Transit') }}</span>
                </span>
                <span class="flex items-center space-x-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-red-600 inline-block"></span>
                    <span>{{ __('Delayed Hold') }}</span>
                </span>
                <span class="flex items-center space-x-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
                    <span>{{ __('Delivered') }}</span>
                </span>
            </div>
            <p class="text-slate-400 italic">
                * {{ __('Simulated AIS & GNSS Telemetry — CargoTrace Logistics Platform.') }}
            </p>
        </div>

    </div>

    {{-- 4. Analytics Grid: Status Distribution & Monthly Trends --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Doughnut: Operational Status --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">{{ __('Status Distribution') }}</h3>
                <span class="text-[10px] font-semibold text-slate-400">Total: {{ $stats['total_shipments'] }}</span>
            </div>
            <p class="text-xs text-slate-500 mb-4">{{ __('Breakdown by current lifecycle stage') }}</p>
            <div class="relative flex items-center justify-center" style="height: 220px;">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        {{-- Line/Bar Chart: Monthly Shipment Trends --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">{{ __('Monthly Shipment Volume Trends') }}</h3>
                <span class="text-xs font-bold text-blue-600">{{ __('6 Months Historical') }}</span>
            </div>
            <p class="text-xs text-slate-500 mb-4">{{ __('Total registered international cargo shipments per month') }}</p>
            <div class="relative" style="height: 220px;">
                <canvas id="trendsChart"></canvas>
            </div>
        </div>

    </div>

    {{-- 5. Carrier Performance & Recent Operational Tracking --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Carrier Performance Summary (2 cols) --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">{{ __('Carrier Operational Reliability') }}</h3>
                    <p class="text-xs text-slate-500">{{ __('Delivery success and transit delay rates across contracted partners') }}</p>
                </div>
                <a href="{{ route('carriers.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800">
                    {{ __('All Carriers →') }}
                </a>
            </div>

            <div class="space-y-3">
                @forelse($carrierStats as $c)
                @php
                    $rate = $c->shipments_count > 0 ? round((($c->delivered_count) / $c->shipments_count) * 100, 1) : 0;
                @endphp
                <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50 transition">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-[#101C2C] text-white font-mono font-bold flex items-center justify-center text-xs flex-shrink-0 shadow-xs">
                            {{ $c->code }}
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-900">{{ $c->name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $c->country }} • {{ __('Service') }}: <span class="font-bold text-teal-700 uppercase">{{ strtoupper(__($c->service_type)) }}</span></p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-6 text-xs">
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase font-bold">{{ __('Shipments') }}</span>
                            <span class="font-bold text-slate-800">{{ $c->shipments_count }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase font-bold">{{ __('Delivered') }}</span>
                            <span class="font-bold text-emerald-600">{{ $c->delivered_count }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase font-bold">{{ __('Delayed') }}</span>
                            <span class="font-bold text-red-600">{{ $c->delayed_count }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase font-bold">{{ __('Success') }}</span>
                            <span class="font-extrabold text-blue-600">{{ $rate }}%</span>
                        </div>
                    </div>
                </div>
                @empty
                <p class="text-xs text-slate-400 py-6 text-center">{{ __('No carrier performance data available.') }}</p>
                @endforelse
            </div>
        </div>

        {{-- Live Activity Feed (1 col) --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <div>
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">{{ __('Live Checkpoint Feed') }}</h3>
                <p class="text-xs text-slate-500">{{ __('Real-time waypoint check-ins') }}</p>
            </div>

            <div class="space-y-3.5">
                @forelse($recentActivities as $act)
                <div class="flex items-start space-x-3 text-xs">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold flex-shrink-0 mt-0.5 border border-blue-100">
                        📍
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-900 truncate">{{ $act->title }}</span>
                            <span class="text-[10px] text-slate-400 flex-shrink-0 ml-1">{{ $act->event_time->diffForHumans() }}</span>
                        </div>
                        <p class="text-slate-600 text-[11px] mt-0.5 truncate">{{ $act->location_name }}</p>
                        @if($act->shipment)
                        <a href="{{ route('shipments.show', $act->shipment_id) }}" class="text-[10px] font-bold text-blue-600 hover:underline">
                            {{ $act->shipment->tracking_number }} &rarr;
                        </a>
                        @endif
                    </div>
                </div>
                @empty
                <p class="text-xs text-slate-400 py-8 text-center">{{ __('No recent checkpoint activities.') }}</p>
                @endforelse
            </div>
        </div>

    </div>

    {{-- 6. Recent Shipments Table / Customer Empty State --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 lg:p-6 shadow-xs space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">{{ __('Recent Registered Cargo Shipments') }}</h3>
                <p class="text-xs text-slate-500">{{ __('Latest active global shipments across the network') }}</p>
            </div>
            @if($recentShipments->isNotEmpty())
            <a href="{{ route('shipments.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition">
                {{ __('View All Shipments →') }}
            </a>
            @endif
        </div>

        @if($recentShipments->isEmpty())
            {{-- Professional Logistics Empty State --}}
            <div class="py-12 px-6 text-center rounded-xl bg-slate-50/70 border border-dashed border-slate-200 my-2">
                {{-- Logistics Box Illustration / Icon --}}
                <div class="relative w-20 h-20 mx-auto mb-4 flex items-center justify-center">
                    <div class="absolute inset-0 rounded-2xl bg-blue-100/60 blur-xs"></div>
                    <div class="relative w-16 h-16 rounded-2xl bg-gradient-to-br from-blue-500 to-blue-700 text-white flex items-center justify-center shadow-md shadow-blue-500/20 border-2 border-white">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </div>
                    <span class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-emerald-500 text-white text-[11px] font-bold flex items-center justify-center border-2 border-white shadow-xs">
                        ✓
                    </span>
                </div>

                <h4 class="text-sm font-extrabold text-slate-900 mb-1.5">
                    {{ __('No Shipments Yet') }}
                </h4>
                <p class="text-xs sm:text-sm text-slate-500 max-w-lg mx-auto leading-relaxed">
                    {{ __("You don't have any shipments yet. Your shipment information will appear here once it has been registered.") }}
                </p>

                @if($user->isCustomer())
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ route('tracking.index') }}"
                       class="btn-primary text-xs font-semibold px-4 py-2 rounded-xl shadow-xs inline-flex items-center space-x-2 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>{{ __('Track Cargo') }}</span>
                    </a>
                </div>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-400 uppercase text-[10px] tracking-wider border-y border-slate-200">
                        <tr>
                            <th class="py-3 px-3">{{ __('Tracking #') }}</th>
                            <th class="py-3 px-3">{{ __('Route (Origin → Dest)') }}</th>
                            <th class="py-3 px-3">{{ __('Carrier / Mode') }}</th>
                            <th class="py-3 px-3">{{ __('Status') }}</th>
                            <th class="py-3 px-3">{{ __('ETA Schedule') }}</th>
                            <th class="py-3 px-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($recentShipments as $s)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-3 font-mono font-bold text-slate-900">
                                <a href="{{ route('shipments.show', $s->id) }}" class="hover:text-blue-600">
                                    {{ $s->tracking_number }}
                                </a>
                                @if($s->is_delayed)
                                    <span class="ml-1 text-[9px] font-bold px-1.5 py-0.2 rounded bg-red-100 text-red-600">{{ __('Delayed') }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <span class="font-bold text-slate-800">{{ $s->origin->city ?? __('Origin') }}</span>
                                <span class="text-slate-400 font-normal">&rarr;</span>
                                <span class="font-bold text-slate-800">{{ $s->destination->city ?? __('Destination') }}</span>
                            </td>
                            <td class="py-3 px-3 font-medium text-slate-700">
                                <div>{{ $s->carrier->name ?? __('Unassigned') }}</div>
                                <span class="text-[10px] font-bold text-blue-600 uppercase">{{ strtoupper(__($s->transport_mode)) }}</span>
                            </td>
                            <td class="py-3 px-3">
                                <span class="badge badge-{{ $s->status }}">
                                    {{ $s->status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-slate-600">
                                {{ $s->estimated_delivery?->format('M d, Y - H:i') ?? 'N/A' }}
                            </td>
                            <td class="py-3 px-3 text-right">
                                <a href="{{ route('shipments.show', $s->id) }}"
                                   class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-lg transition">
                                    {{ __('View') }}
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
let globalLeafletMap = null;
let allMapLayers = [];
let mapShipmentsData = @json($mapShipments);

document.addEventListener('DOMContentLoaded', function () {

    // ── 1. Status Distribution Doughnut Chart ──
    const statusData = @json($statusDistribution);
    const statusLabels = Object.keys(statusData).map(k => k.replace(/_/g, ' ').toUpperCase());
    const statusValues = Object.values(statusData);

    const ctxStatus = document.getElementById('statusChart').getContext('2d');
    new Chart(ctxStatus, {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusValues,
                backgroundColor: [
                    '#2563EB', '#16A34A', '#0D9488', '#F59E0B', '#DC2626', '#8B5CF6', '#64748B'
                ],
                borderWidth: 2,
                borderColor: '#ffffff',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
            },
            cutout: '70%'
        }
    });

    // ── 2. Monthly Trends Line Chart ──
    const trendsData = @json($trendsData);
    const trendLabels = Object.keys(trendsData);
    const trendValues = Object.values(trendsData);

    const ctxTrends = document.getElementById('trendsChart').getContext('2d');
    new Chart(ctxTrends, {
        type: 'line',
        data: {
            labels: trendLabels,
            datasets: [{
                label: 'Shipments Registered',
                data: trendValues,
                borderColor: '#2563EB',
                backgroundColor: 'rgba(37, 99, 235, 0.08)',
                fill: true,
                tension: 0.35,
                borderWidth: 2.5,
                pointBackgroundColor: '#2563EB',
                pointRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } },
                x: { ticks: { font: { size: 10 } } }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });

    // ── 3. Interactive Leaflet Global Map ──
    initGlobalMap();
});

function initGlobalMap() {
    globalLeafletMap = L.map('global-map', {
        worldCopyJump: true
    }).setView([5.0, 115.0], 4);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> | CargoTrace Maritime & Flight AIS'
    }).addTo(globalLeafletMap);

    renderMapShipments();
}

// ── Realistic Maritime Shipping Lanes & International Straits ──
const MARITIME_ROUTES = {
    // Jakarta -> Singapore (via Java Sea, Bangka & Singapore Strait)
    'CT-JKT-1001': [
        [-6.1039, 106.8828], [-4.8000, 106.8500], [-3.0000, 106.9000],
        [-1.2000, 105.8000], [0.5000, 104.5000], [1.2500, 103.8000], [1.2644, 103.8400]
    ],
    // Surabaya -> Tokyo (via Java Sea, Makassar Strait, Celebes Sea, Philippine Sea, Tokyo Bay)
    'CT-SUB-2002': [
        [-7.1982, 112.7339], [-6.2000, 114.5000], [-4.5000, 117.2000],
        [-1.0000, 118.8000], [1.5000, 120.5000], [4.0000, 123.0000],
        [10.0000, 126.5000], [20.0000, 132.0000], [28.0000, 136.0000],
        [34.5000, 139.5000], [35.6190, 139.7960]
    ],
    // Singapore -> Rotterdam (via Malacca Strait, Indian Ocean, Gulf of Aden, Red Sea, Suez Canal, Gibraltar, English Channel)
    'CT-SIN-3003': [
        [1.2644, 103.8400], [2.5000, 101.5000], [5.5000, 97.5000],
        [6.0000, 90.0000], [6.0000, 75.0000], [10.0000, 58.0000],
        [12.5000, 47.0000], [12.5000, 43.5000], [18.0000, 39.5000],
        [27.5000, 34.0000], [29.9000, 32.5000], [34.0000, 20.0000],
        [37.0000, 11.5000], [36.1400, -5.3500], [42.0000, -9.5000],
        [46.0000, -6.0000], [50.0000, -1.0000], [51.9054, 4.4666]
    ],
    // Shanghai -> Jakarta (via East China Sea, Taiwan Strait, South China Sea, Karimata Strait, Java Sea)
    'CT-SHA-4004': [
        [31.2304, 121.4737], [28.0000, 123.0000], [24.0000, 119.5000],
        [18.0000, 115.0000], [10.0000, 111.0000], [3.0000, 108.0000],
        [-1.5000, 108.5000], [-4.5000, 107.5000], [-6.1039, 106.8828]
    ],
    // Jakarta -> Los Angeles (Trans-Pacific via Makassar Strait & Mid-Pacific corridor)
    'CT-LAX-6006': [
        [-6.1039, 106.8828], [-4.5000, 112.0000], [-1.0000, 118.8000],
        [3.5000, 124.0000], [12.0000, 135.0000], [18.0000, 150.0000],
        [22.0000, 168.0000], [25.0000, -175.0000], [28.0000, -155.0000],
        [31.0000, -135.0000], [33.7430, -118.2670]
    ],
    // Dubai -> Hamburg (via Persian Gulf, Strait of Hormuz, Arabian Sea, Red Sea, Suez, Gibraltar, North Sea)
    'CT-DXB-7007': [
        [25.0113, 55.0617], [26.3000, 56.4000], [24.5000, 58.5000],
        [17.0000, 56.0000], [12.5000, 47.0000], [12.5000, 43.5000],
        [20.0000, 38.5000], [29.9000, 32.5000], [34.0000, 20.0000],
        [37.0000, 11.5000], [36.1400, -5.3500], [43.0000, -9.5000],
        [48.0000, -5.0000], [51.0000, 1.5000], [53.8000, 8.5000],
        [53.5323, 9.9678]
    ],
    // Hong Kong -> Sydney (via South China Sea, Sulu Sea, Celebes, Banda, Timor Sea, Torres Strait, Coral Sea)
    'CT-HKG-8008': [
        [22.3526, 114.1127], [17.0000, 116.0000], [9.5000, 119.5000],
        [3.0000, 123.5000], [-3.0000, 127.0000], [-8.5000, 130.0000],
        [-10.2000, 136.5000], [-10.5000, 142.2000], [-14.0000, 148.0000],
        [-22.0000, 153.0000], [-30.0000, 154.0000], [-33.9712, 151.2173]
    ],
    // Port Klang -> Jakarta (via Malacca Strait, Singapore Strait, Riau & Bangka Strait)
    'CT-PKG-9009': [
        [2.9999, 101.3924], [1.8000, 102.8000], [1.2000, 103.8000],
        [-0.5000, 104.8000], [-2.5000, 106.0000], [-4.5000, 106.5000],
        [-6.1039, 106.8828]
    ],
    // Surabaya -> Rotterdam (via Java Sea, Sunda Strait, Indian Ocean, Bab-el-Mandeb, Suez, Gibraltar)
    'CT-SUB-1111': [
        [-7.1982, 112.7339], [-5.8000, 108.5000], [-6.0000, 105.2000],
        [-5.0000, 95.0000], [2.0000, 75.0000], [10.0000, 60.0000],
        [12.5000, 43.5000], [20.0000, 38.5000], [29.9000, 32.5000],
        [36.0000, 15.0000], [36.0000, -5.5000], [45.0000, -7.0000],
        [50.0000, -1.0000], [51.9054, 4.4666]
    ],
    // Shanghai -> Sydney (via East China Sea, Philippine Sea, Bismarck Sea, Solomon Sea, Coral Sea)
    'CT-SHA-1212': [
        [31.2304, 121.4737], [26.0000, 124.0000], [24.5000, 126.0000],
        [15.0000, 130.0000], [5.0000, 138.0000], [-5.2000, 145.8000],
        [-10.0000, 151.0000], [-18.0000, 155.0000], [-28.0000, 154.5000],
        [-33.9712, 151.2173]
    ]
};

// ── Great-Circle Aviation Curved Flight Path Generator ──
function buildFlightArc(origin, dest, waypoint) {
    const pts = [];
    const numPoints = 20;
    // Calculate mid curvature
    const midLat = (origin[0] + dest[0]) / 2;
    const midLng = (origin[1] + dest[1]) / 2;
    const dLat = dest[0] - origin[0];
    const dLng = dest[1] - origin[1];
    const dist = Math.sqrt(dLat * dLat + dLng * dLng);
    const arcHeight = Math.min(dist * 0.12, 8); // subtle arc height

    for (let i = 0; i <= numPoints; i++) {
        const t = i / numPoints;
        const lat = (1 - t) * origin[0] + t * dest[0] + Math.sin(t * Math.PI) * arcHeight;
        const lng = (1 - t) * origin[1] + t * dest[1];
        pts.push([lat, lng]);
    }
    return pts;
}

let activeModeFilter = 'all';     // 'all', 'sea', 'air'
let activeStatusFilter = 'all';   // 'all', 'in_transit', 'delayed', 'delivered'

function renderMapShipments() {
    // Clear previous layers
    allMapLayers.forEach(l => globalLeafletMap.removeLayer(l));
    allMapLayers = [];

    const bounds = L.latLngBounds();
    let renderedCount = 0;

    mapShipmentsData.forEach(s => {
        if (!s.current_lat || !s.current_lng) return;

        const isSea = (s.transport_mode === 'sea' || s.transport_mode === 'multimodal');
        const isAir = (s.transport_mode === 'air');

        // 1. Filter by Mode (Jalur Kapal vs Jalur Pesawat)
        if (activeModeFilter === 'sea' && !isSea) return;
        if (activeModeFilter === 'air' && !isAir) return;

        // 2. Filter by Status
        if (activeStatusFilter === 'in_transit' && s.status !== 'in_transit') return;
        if (activeStatusFilter === 'delayed' && !s.is_delayed) return;
        if (activeStatusFilter === 'delivered' && s.status !== 'delivered') return;

        renderedCount++;

        // Visual styling per Mode
        const modeColor = isSea ? '#0284C7' : '#6366F1';
        const statusColor = s.is_delayed ? '#DC2626' : (s.status === 'delivered' ? '#16A34A' : modeColor);
        const modeBadgeLabel = isSea ? '🚢 JALUR KAPAL (SEA)' : '✈️ JALUR PESAWAT (AIR)';

        // ── Draw Trajectory Line ──
        if (s.origin_lat && s.origin_lng && s.dest_lat && s.dest_lng) {
            let routePoints = [];

            if (isSea) {
                // Maritime shipping lane
                if (MARITIME_ROUTES[s.tracking_number]) {
                    routePoints = MARITIME_ROUTES[s.tracking_number];
                } else {
                    routePoints = [
                        [s.origin_lat, s.origin_lng],
                        [s.current_lat, s.current_lng],
                        [s.dest_lat, s.dest_lng]
                    ];
                }
            } else {
                // Great-Circle flight corridor arc
                routePoints = buildFlightArc(
                    [s.origin_lat, s.origin_lng],
                    [s.dest_lat, s.dest_lng],
                    [s.current_lat, s.current_lng]
                );
            }

            // Draw Route Polyline
            const line = L.polyline(routePoints, {
                color: modeColor,
                weight: isSea ? 2.5 : 2.2,
                dashArray: isSea ? '6, 6' : '3, 6',
                opacity: 0.75
            }).addTo(globalLeafletMap);
            allMapLayers.push(line);

            // Origin Port/Airport Dot
            const originMarker = L.circleMarker([s.origin_lat, s.origin_lng], {
                radius: 5,
                fillColor: isSea ? '#0284C7' : '#6366F1',
                color: '#FFFFFF',
                weight: 1.5,
                fillOpacity: 0.9
            }).addTo(globalLeafletMap).bindPopup(`
                <div style="font-size:11px;font-weight:700;">
                    ${isSea ? '⚓ Pelabuhan Asal:' : '🛫 Bandara Asal:'} ${s.origin_city} (${s.origin_name})
                </div>
            `);
            allMapLayers.push(originMarker);

            // Destination Port/Airport Dot
            const destMarker = L.circleMarker([s.dest_lat, s.dest_lng], {
                radius: 5,
                fillColor: '#16A34A',
                color: '#FFFFFF',
                weight: 1.5,
                fillOpacity: 0.9
            }).addTo(globalLeafletMap).bindPopup(`
                <div style="font-size:11px;font-weight:700;">
                    ${isSea ? '⚓ Pelabuhan Tujuan:' : '🛬 Bandara Tujuan:'} ${s.dest_city} (${s.dest_name})
                </div>
            `);
            allMapLayers.push(destMarker);

            routePoints.forEach(pt => bounds.extend(pt));
        }

        // ── Waypoint / Live Telemetry Vessel/Aircraft Marker ──
        const markerClass = isSea ? 'vessel-icon-marker' : 'plane-icon-marker';
        const pulseClass = s.is_delayed ? 'marker-pulse-delayed' : (isSea ? 'marker-pulse-sea' : 'marker-pulse-air');
        const iconSymbol = isSea ? '🚢' : '✈️';

        const customIcon = L.divIcon({
            className: 'custom-map-icon',
            html: `<div class="${markerClass} ${pulseClass}">${iconSymbol}</div>`,
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -16]
        });

        const liveMarker = L.marker([s.current_lat, s.current_lng], { icon: customIcon }).addTo(globalLeafletMap);

        liveMarker.bindPopup(`
            <div style="font-family:Inter,sans-serif;font-size:12px;line-height:1.5;min-width:210px;padding:2px;">
                <div style="border-bottom:1px solid #E2E8F0;padding-bottom:5px;margin-bottom:6px;display:flex;align-items:center;justify-content:space-between;">
                    <strong style="color:#0F172A;font-size:13px;font-family:monospace;">${s.tracking_number}</strong>
                    <span style="font-size:9px;font-weight:700;color:${statusColor};text-transform:uppercase;padding:1px 6px;border-radius:4px;background:#F1F5F9;">
                        ${s.status_label}
                    </span>
                </div>
                <div style="display:inline-block;font-size:9px;font-weight:800;color:${modeColor};margin-bottom:4px;background:${isSea ? '#F0F9FF' : '#EEF2FF'};padding:2px 6px;border-radius:4px;border:1px solid ${modeColor}33;">
                    ${modeBadgeLabel}
                </div>
                <div><strong>Rute:</strong> ${s.origin_city} &rarr; ${s.dest_city}</div>
                <div><strong>Mitra:</strong> ${s.carrier_name}</div>
                <div><strong>Posisi:</strong> ${s.current_location_name || 'Dalam Perjalanan'}</div>
                <div style="font-family:monospace;font-size:10px;color:#64748B;">Coords: ${s.current_lat.toFixed(4)}, ${s.current_lng.toFixed(4)}</div>
                <div><strong>ETA:</strong> ${s.estimated_delivery}</div>
                <div style="margin-top:8px;padding-top:6px;border-top:1px solid #F1F5F9;text-align:right;">
                    <a href="/shipments/${s.id}" style="color:#2563EB;font-weight:700;text-decoration:none;font-size:11px;">
                        Lihat Detail Kargo &rarr;
                    </a>
                </div>
            </div>
        `);

        allMapLayers.push(liveMarker);
        bounds.extend([s.current_lat, s.current_lng]);
    });

    // Update active count badge
    const countBadge = document.getElementById('map-active-count');
    if (countBadge) {
        countBadge.innerText = `${renderedCount} Titik Aktif`;
    }

    if (bounds.isValid()) {
        globalLeafletMap.fitBounds(bounds.pad(0.18));
    }
}

// ── Interactive Mode Filter (Kapal vs Pesawat) ──
function filterMode(mode, btn) {
    activeModeFilter = mode;
    document.querySelectorAll('[data-filter-group="mode"]').forEach(c => {
        c.classList.remove('active', 'active-sea', 'active-air');
    });
    if (mode === 'sea') {
        btn.classList.add('active-sea');
    } else if (mode === 'air') {
        btn.classList.add('active-air');
    } else {
        btn.classList.add('active');
    }
    renderMapShipments();
}

// ── Interactive Status Filter ──
function filterStatus(status, btn) {
    activeStatusFilter = status;
    document.querySelectorAll('[data-filter-group="status"]').forEach(c => c.classList.remove('active'));
    btn.classList.add('active');
    renderMapShipments();
}

function resetMapBounds() {
    activeModeFilter = 'all';
    activeStatusFilter = 'all';
    document.querySelectorAll('[data-filter-group="mode"]').forEach(c => {
        c.classList.remove('active', 'active-sea', 'active-air');
        if (c.getAttribute('data-mode') === 'all') c.classList.add('active');
    });
    document.querySelectorAll('[data-filter-group="status"]').forEach(c => {
        c.classList.remove('active');
        if (c.getAttribute('data-status') === 'all') c.classList.add('active');
    });
    renderMapShipments();
}
</script>
@endpush
@endsection
