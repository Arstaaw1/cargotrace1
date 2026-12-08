@extends('layouts.app')

@section('title', __('Shipments Management'))
@section('page-title', __('Global Shipments Manifest'))

@section('content')
<div class="space-y-6">

    {{-- Header & Create Button --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ __('Cargo Shipments Manifest') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('Filter, inspect, and manage global shipments across ocean carriers, air freight, and ground routes') }}</p>
        </div>
        @if(auth()->user()->hasRole('admin', 'operator'))
        <a href="{{ route('shipments.create') }}" class="btn-primary text-xs font-bold px-4 py-2.5 rounded-xl shadow-xs transition space-x-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>{{ __('Register New Shipment') }}</span>
        </a>
        @endif
    </div>

    {{-- Comprehensive Dynamic Filter Card --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <form method="GET" action="{{ route('shipments.index') }}" class="space-y-3">
            
            {{-- Row 1: Search, Status, Carrier, Transport Mode --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                
                {{-- Search Input --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Search Keyword') }}</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Tracking #, PO, shipper, receiver...') }}" class="form-input text-xs">
                </div>

                {{-- Status Filter --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Lifecycle Status') }}</label>
                    <select name="status" class="form-input text-xs font-medium">
                        <option value="">{{ __('All Statuses') }}</option>
                        @foreach(['pending', 'confirmed', 'picked_up', 'in_transit', 'at_port', 'out_for_delivery', 'delivered', 'delayed', 'cancelled'] as $st)
                            <option value="{{ $st }}" {{ ($filters['status'] ?? '') === $st ? 'selected' : '' }}>
                                {{ __(ucwords(str_replace('_', ' ', $st))) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Carrier Filter --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Carrier Partner') }}</label>
                    <select name="carrier_id" class="form-input text-xs font-medium">
                        <option value="">{{ __('All Carriers') }}</option>
                        @foreach($carriers as $c)
                            <option value="{{ $c->id }}" {{ ($filters['carrier_id'] ?? '') == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} ({{ $c->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Transport Mode --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Transport Mode') }}</label>
                    <select name="transport_mode" class="form-input text-xs font-medium">
                        <option value="">{{ __('All Modes') }}</option>
                        @foreach(['sea' => 'Sea Freight', 'air' => 'Air Cargo', 'land' => 'Ground Trucking', 'multimodal' => 'Multimodal'] as $mVal => $mLabel)
                            <option value="{{ $mVal }}" {{ ($filters['transport_mode'] ?? '') === $mVal ? 'selected' : '' }}>
                                {{ __($mLabel) }}
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>

            {{-- Row 2: Origin Hub, Destination Hub, Delay Filter, Action Buttons --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 pt-1 border-t border-slate-100">
                
                {{-- Origin Hub --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Origin Hub / Port') }}</label>
                    <select name="origin_id" class="form-input text-xs">
                        <option value="">{{ __('All Origins') }}</option>
                        @foreach($locations->groupBy('country') as $country => $locs)
                            <optgroup label="🌍 {{ $country }}">
                                @foreach($locs as $loc)
                                    <option value="{{ $loc->id }}" {{ ($filters['origin_id'] ?? '') == $loc->id ? 'selected' : '' }}>
                                        {{ $loc->type === 'airport' ? '✈️ ' : ($loc->type === 'port' ? '⚓ ' : '') }}{{ $loc->city }} ({{ $loc->country }}) - {{ $loc->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                {{-- Destination Hub --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Destination Hub / Port') }}</label>
                    <select name="destination_id" class="form-input text-xs">
                        <option value="">{{ __('All Destinations') }}</option>
                        @foreach($locations->groupBy('country') as $country => $locs)
                            <optgroup label="🌍 {{ $country }}">
                                @foreach($locs as $loc)
                                    <option value="{{ $loc->id }}" {{ ($filters['destination_id'] ?? '') == $loc->id ? 'selected' : '' }}>
                                        {{ $loc->type === 'airport' ? '✈️ ' : ($loc->type === 'port' ? '⚓ ' : '') }}{{ $loc->city }} ({{ $loc->country }}) - {{ $loc->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                {{-- Delay State Filter --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Delay State') }}</label>
                    <select name="is_delayed" class="form-input text-xs">
                        <option value="">{{ __('All (Delayed & On-Time)') }}</option>
                        <option value="1" {{ ($filters['is_delayed'] ?? '') === '1' ? 'selected' : '' }}>{{ __('Only Delayed Shipments') }}</option>
                        <option value="0" {{ ($filters['is_delayed'] ?? '') === '0' ? 'selected' : '' }}>{{ __('Only On-Time Shipments') }}</option>
                    </select>
                </div>

                {{-- Filter Actions --}}
                <div class="flex items-end space-x-2">
                    <button type="submit" class="flex-1 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition shadow-xs flex items-center justify-center space-x-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        <span>{{ __('Apply Filter') }}</span>
                    </button>
                    <a href="{{ route('shipments.index') }}" class="py-2 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl text-center transition">
                        {{ __('Reset') }}
                    </a>
                </div>

            </div>

        </form>
    </div>

    {{-- Shipments Manifest Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">{{ __('Tracking Number') }}</th>
                        <th class="py-3.5 px-4">{{ __('Route (Origin → Dest)') }}</th>
                        <th class="py-3.5 px-4">{{ __('Carrier') }}</th>
                        <th class="py-3.5 px-4">{{ __('Cargo / Weight') }}</th>
                        <th class="py-3.5 px-4">{{ __('Lifecycle Status') }}</th>
                        <th class="py-3.5 px-4">{{ __('Estimated Arrival') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $s)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-4 font-mono">
                            <a href="{{ route('shipments.show', $s->id) }}" class="font-bold text-slate-900 hover:text-blue-600">
                                {{ $s->tracking_number }}
                            </a>
                            @if($s->reference_number)
                                <div class="text-[10px] text-slate-400 font-sans">{{ __('Ref:') }} {{ $s->reference_number }}</div>
                            @endif
                            @if($s->is_delayed)
                                <span class="inline-block mt-0.5 px-1.5 py-0.2 text-[9px] font-bold bg-red-100 text-red-600 rounded">
                                    {{ __('DELAYED') }} (+{{ $s->delay_hours }}h)
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-900">{{ $s->origin->city ?? __('Origin') }} &rarr; {{ $s->destination->city ?? __('Destination') }}</div>
                            <div class="text-[10px] text-slate-400">{{ $s->origin->name ?? '' }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-bold text-slate-800">{{ $s->carrier->name ?? __('Unassigned') }}</span>
                            <div class="text-[10px] uppercase font-bold text-blue-600">{{ strtoupper(__($s->transport_mode)) }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="text-slate-900 font-medium">{{ $s->cargo_type }}</div>
                            <span class="text-[10px] text-slate-400">{{ number_format($s->weight_kg) }} kg ({{ $s->quantity }} pcs)</span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="badge badge-{{ $s->status }}">
                                {{ $s->status_label }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-800">{{ $s->estimated_delivery?->format('M d, Y') ?? 'N/A' }}</div>
                            <div class="text-[10px] text-slate-400">{{ $s->estimated_delivery?->format('H:i') ?? '' }} UTC</div>
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="inline-flex items-center space-x-1.5">
                                <a href="{{ route('shipments.show', $s->id) }}" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition">
                                    {{ __('View') }}
                                </a>
                                @if(auth()->user()->hasRole('admin', 'operator'))
                                <a href="{{ route('shipments.edit', $s->id) }}" class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-xs font-semibold transition">
                                    {{ __('Edit') }}
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            @if(auth()->user()->isCustomer() && empty(request()->except(['page'])))
                                <div class="py-6 max-w-md mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto mb-2 border border-blue-100 shadow-xs">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                        </svg>
                                    </div>
                                    <h4 class="font-bold text-slate-800 text-sm">{{ __('No Shipments Yet') }}</h4>
                                    <p class="text-xs text-slate-500 leading-relaxed">{{ __("You don't have any shipments yet. Your shipment information will appear here once it has been registered.") }}</p>
                                </div>
                            @else
                                {{ __('No shipments found matching the selected filters.') }}
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Container --}}
        <div class="p-4 border-t border-slate-100 bg-slate-50/50">
            {{ $shipments->links() }}
        </div>
    </div>

</div>
@endsection
