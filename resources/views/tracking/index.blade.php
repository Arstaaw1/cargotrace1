@extends('layouts.app')

@section('title', __('Global Shipment Tracking'))
@section('page-title', __('Global Tracking Search'))

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    #tracking-route-map { height: 350px; width: 100%; border-radius: 1rem; z-index: 10; }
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
<div class="max-w-5xl mx-auto space-y-6">

    {{-- Search Banner --}}
    <div class="rounded-2xl p-8 lg:p-10 text-white text-center shadow-lg relative overflow-hidden"
         style="background: linear-gradient(135deg, #101C2C 0%, #172A45 50%, #1D4ED8 100%);">
        
        <div class="relative z-10 space-y-2">
            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/15 text-blue-200 border border-white/20">
                {{ __('Live Waypoint Search') }}
            </span>
            <h1 class="text-2xl lg:text-3xl font-extrabold tracking-tight">{{ __('Track Your Cargo Worldwide') }}</h1>
            <p class="text-xs text-slate-300 max-w-lg mx-auto">
                {{ __('Enter an official CargoTrace tracking number (e.g. CT-JKT-1001, CT-SIN-3003) or customer reference number.') }}
            </p>

            <form method="GET" action="{{ route('tracking.index') }}" class="mt-6 max-w-xl mx-auto flex items-center bg-white rounded-2xl p-1.5 shadow-xl">
                <div class="pl-3.5 text-slate-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="text" name="q" value="{{ $queryNumber }}" required placeholder="e.g. CT-JKT-1001, CT-SIN-3003..."
                       class="flex-1 px-3 py-2 text-slate-900 text-sm outline-none rounded-xl font-mono font-bold">
                <button type="submit" class="btn-primary text-xs font-bold px-6 py-2.5 rounded-xl shadow-xs transition">
                    {{ __('Track Now') }}
                </button>
            </form>
        </div>
    </div>

    @if($error)
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs text-center font-bold">
        {{ $error }}
    </div>
    @endif

    @if($shipment)
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-6">
        
        {{-- Shipment Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-3">
            <div>
                <div class="flex items-center space-x-2.5">
                    <span class="text-xl font-extrabold font-mono text-slate-900">{{ $shipment->tracking_number }}</span>
                    <span class="badge badge-{{ $shipment->status }}">{{ $shipment->status_label }}</span>
                    @if($shipment->is_delayed)
                        <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-bold">
                            {{ __('DELAYED') }} (+{{ $shipment->delay_hours }}h)
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-400 mt-0.5">{{ __('Reference:') }} <strong class="text-slate-600">{{ $shipment->reference_number ?? __('Direct Booking') }}</strong> • {{ __('Cargo:') }} <strong class="text-slate-700">{{ $shipment->cargo_type }}</strong></p>
            </div>
            <div class="text-xs text-slate-500">
                {{ __('Carrier:') }} <strong class="text-slate-800">{{ $shipment->carrier->name ?? __('Global Partner') }}</strong> • {{ __('Mode:') }} <strong class="text-blue-600 uppercase">{{ strtoupper(__($shipment->transport_mode)) }}</strong>
            </div>
        </div>

        {{-- Journey Status Grid --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                <span class="text-[10px] text-slate-400 font-bold uppercase block">{{ __('Origin Hub') }}</span>
                <span class="font-extrabold text-slate-900 text-sm">{{ $shipment->origin->city }}</span>
                <p class="text-slate-500 text-[11px]">{{ $shipment->origin->country }} ({{ $shipment->origin->code }})</p>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                <span class="text-[10px] text-slate-400 font-bold uppercase block">{{ __('Destination Hub') }}</span>
                <span class="font-extrabold text-slate-900 text-sm">{{ $shipment->destination->city }}</span>
                <p class="text-slate-500 text-[11px]">{{ $shipment->destination->country }} ({{ $shipment->destination->code }})</p>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                <span class="text-[10px] text-slate-400 font-bold uppercase block">{{ __('Estimated Delivery (ETA)') }}</span>
                <span class="font-extrabold text-blue-600 text-sm">{{ $shipment->estimated_delivery?->format('M d, Y') ?? 'N/A' }}</span>
                <p class="text-slate-500 text-[11px]">{{ $shipment->estimated_delivery?->format('H:i') ?? '' }} UTC</p>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                <span class="text-[10px] text-slate-400 font-bold uppercase block">{{ __('Current Waypoint') }}</span>
                <span class="font-extrabold text-teal-700 text-sm truncate block">{{ $shipment->current_location_name ?? __('In Transit') }}</span>
                @if($shipment->is_delayed)
                    <p class="text-red-600 font-bold text-[10px]">{{ __('DELAYED') }} (+{{ $shipment->delay_hours }}h)</p>
                @endif
            </div>
        </div>

        {{-- Interactive Route Map --}}
        <div class="space-y-2 pt-2">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center space-x-2">
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">{{ __('Live Route Trajectory') }}</h3>
                    <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full {{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                        {{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? '🚢 ' . __('Jalur Kapal (Laut)') : '✈️ ' . __('Jalur Pesawat (Udara)') }}
                    </span>
                </div>
                <div class="flex items-center space-x-3 text-[11px] text-slate-500">
                    <span class="flex items-center space-x-1">
                        <span class="w-2 h-2 rounded-full {{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? 'bg-sky-600' : 'bg-indigo-600' }}"></span>
                        <span>{{ ($shipment->transport_mode === 'sea' || $shipment->transport_mode === 'multimodal') ? __('Lintasan Jalur Kapal') : __('Lintasan Jalur Pesawat') }}</span>
                    </span>
                    <button type="button" onclick="window.fitTrackingBounds && window.fitTrackingBounds()" class="px-2 py-0.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold rounded">
                        {{ __('Pusat Peta') }}
                    </button>
                </div>
            </div>
            <div id="tracking-route-map"></div>
        </div>

        {{-- Chronological Journey Checkpoints --}}
        <div class="space-y-4 pt-2">
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">{{ __('Journey Verification Timeline') }}</h3>
            
            <div class="relative pl-6 space-y-6 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                @forelse($shipment->trackingEventsChronological as $event)
                <div class="relative text-xs">
                    <div class="absolute -left-6 top-1 w-5 h-5 rounded-full border-2 border-white {{ $loop->last ? 'bg-blue-600 ring-4 ring-blue-100' : 'bg-slate-400' }}"></div>
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-slate-900 text-sm">{{ $event->title }}</span>
                        <span class="text-[11px] text-slate-400 font-mono">{{ $event->event_time->format('M d, Y - H:i') }}</span>
                    </div>
                    <p class="font-semibold text-blue-700 mt-0.5">📍 {{ $event->location_name }} {{ $event->country ? '(' . $event->country . ')' : '' }}</p>
                    @if($event->description)
                        <p class="text-slate-600 mt-1 bg-slate-50 p-2.5 rounded-xl border border-slate-100 text-[11px] leading-relaxed">{{ $event->description }}</p>
                    @endif
                </div>
                @empty
                <p class="text-xs text-slate-400 py-4 text-center">{{ __('No checkpoint events logged yet.') }}</p>
                @endforelse
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
            <span class="text-[11px] text-slate-400">{{ __('CargoTrace Authenticated Verification') }}</span>
            <a href="{{ route('shipments.show', $shipment->id) }}" class="text-xs font-bold text-blue-600 hover:underline">
                {{ __('View Full Detailed Manifest →') }}
            </a>
        </div>

    </div>
    @endif

</div>

@if($shipment)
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

    const map = L.map('tracking-route-map', { scrollWheelZoom: false }).setView([currLat, currLng], 4);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap | CargoTrace ' + (isSea ? 'Maritime AIS' : 'Aviation ADS-B')
    }).addTo(map);

    // Origin Marker
    L.circleMarker([originLat, originLng], {
        color: modeColor, fillColor: modeColor, fillOpacity: 0.9, radius: 8, weight: 2
    }).addTo(map).bindPopup(`
        <div style="font-size:11px;">
            <strong>${isSea ? '⚓ {{ __("Pelabuhan Asal:") }}' : '🛫 {{ __("Bandara Asal:") }}'}</strong><br>
            {{ $shipment->origin->name }} ({{ $shipment->origin->city }})
        </div>
    `);

    // Destination Marker
    L.circleMarker([destLat, destLng], {
        color: '#059669', fillColor: '#10B981', fillOpacity: 0.9, radius: 8, weight: 2
    }).addTo(map).bindPopup(`
        <div style="font-size:11px;">
            <strong>${isSea ? '⚓ {{ __("Pelabuhan Tujuan:") }}' : '🛬 {{ __("Bandara Tujuan:") }}'}</strong><br>
            {{ $shipment->destination->name }} ({{ $shipment->destination->city }})
        </div>
    `);

    // Route Polyline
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

    // Current Waypoint Live Vessel / Aircraft DivIcon
    const markerClass = isSea ? 'vessel-icon-marker' : 'plane-icon-marker';
    const pulseClass = isDelayed ? 'marker-pulse-delayed' : (isSea ? 'marker-pulse-sea' : 'marker-pulse-air');
    const iconSymbol = isSea ? '🚢' : '✈️';

    const customIcon = L.divIcon({
        className: 'custom-tracking-icon',
        html: `<div class="${markerClass} ${pulseClass}">${iconSymbol}</div>`,
        iconSize: [32, 32],
        iconAnchor: [16, 16],
        popupAnchor: [0, -18]
    });

    L.marker([currLat, currLng], { icon: customIcon }).addTo(map).bindPopup(`
        <div style="font-family:Inter,sans-serif;font-size:12px;padding:3px;">
            <div style="font-weight:800;color:${modeColor};margin-bottom:3px;">
                ${isSea ? '🚢 {{ __("Posisi Kapal (Sea Freight)") }}' : '✈️ {{ __("Posisi Pesawat (Air Cargo)") }}'}
            </div>
            <strong>{{ $shipment->current_location_name ?? "In Transit" }}</strong><br>
            <span style="font-family:monospace;font-size:10px;color:#64748B;">${currLat.toFixed(4)}, ${currLng.toFixed(4)}</span>
        </div>
    `).openPopup();

    window.fitTrackingBounds = function () {
        map.fitBounds(polyline.getBounds().pad(0.2));
    };

    window.fitTrackingBounds();
});
</script>
@endpush
@endif
@endsection
