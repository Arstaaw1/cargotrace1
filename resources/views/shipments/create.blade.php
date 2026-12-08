@extends('layouts.app')

@section('title', __('Create Global Shipment'))
@section('page-title', __('Register New Shipment'))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ __('Register New Cargo Shipment') }}</h1>
            <p class="text-xs text-slate-500">{{ __('Create new international or domestic consignment with automated tracking identification') }}</p>
        </div>
        <a href="{{ route('shipments.index') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
            &larr; {{ __('Back to Manifest') }}
        </a>
    </div>

    @if($errors->any())
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-600 text-xs space-y-1">
        <strong class="font-bold">{{ __('Please check the submission errors below:') }}</strong>
        <ul class="list-disc pl-5 mt-1">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('shipments.store') }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-6 text-xs">
        @csrf

        {{-- Section 1: Identification & Routing --}}
        <div>
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide border-b border-slate-100 pb-2 mb-4">
                1. {{ __('Identification & Hub Routing') }}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Tracking Number') }} *</label>
                    <input type="text" name="tracking_number" value="{{ old('tracking_number', $suggestedTrackingNumber) }}" required class="form-input text-xs font-mono font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Client Reference / PO #') }}</label>
                    <input type="text" name="reference_number" value="{{ old('reference_number') }}" placeholder="e.g. PO-2026-US99" class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Customer Account (Owner)') }} *</label>
                    <select name="user_id" required class="form-input text-xs">
                        <option value="">-- {{ __('Select Customer Account') }} --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ old('user_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} ({{ $c->email }}) {{ $c->company ? '— ' . $c->company : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-3.5">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Origin Port / Hub') }} *</label>
                    <select name="origin_id" required class="form-input text-xs">
                        <option value="">{{ __('Select Origin Location...') }}</option>
                        @foreach($locations->groupBy('country') as $country => $locs)
                            <optgroup label="🌍 {{ $country }}">
                                @foreach($locs as $loc)
                                    <option value="{{ $loc->id }}" {{ old('origin_id') == $loc->id ? 'selected' : '' }}>
                                        {{ $loc->type === 'airport' ? '✈️ ' : ($loc->type === 'port' ? '⚓ ' : '') }}{{ $loc->city }} ({{ $loc->country }}) - {{ $loc->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Destination Port / Hub') }} *</label>
                    <select name="destination_id" required class="form-input text-xs">
                        <option value="">{{ __('Select Destination Location...') }}</option>
                        @foreach($locations->groupBy('country') as $country => $locs)
                            <optgroup label="🌍 {{ $country }}">
                                @foreach($locs as $loc)
                                    <option value="{{ $loc->id }}" {{ old('destination_id') == $loc->id ? 'selected' : '' }}>
                                        {{ $loc->type === 'airport' ? '✈️ ' : ($loc->type === 'port' ? '⚓ ' : '') }}{{ $loc->city }} ({{ $loc->country }}) - {{ $loc->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Carrier Partner') }}</label>
                    <select name="carrier_id" class="form-input text-xs">
                        <option value="">{{ __('Unassigned') }}</option>
                        @foreach($carriers as $car)
                            <option value="{{ $car->id }}" {{ old('carrier_id') == $car->id ? 'selected' : '' }}>
                                {{ $car->name }} ({{ $car->code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Section 2: Parties --}}
        <div>
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide border-b border-slate-100 pb-2 mb-4">
                2. {{ __('Sender & Consignee Parties') }}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-3.5 bg-slate-50 rounded-xl space-y-2 border border-slate-100">
                    <span class="font-bold text-slate-900 block text-xs">{{ __('Shipper / Sender Details') }}</span>
                    <input type="text" name="sender_name" value="{{ old('sender_name') }}" required placeholder="{{ __('Sender Full Name *') }}" class="form-input text-xs">
                    <input type="text" name="sender_phone" value="{{ old('sender_phone') }}" placeholder="{{ __('Sender Phone (+62...)') }}" class="form-input text-xs">
                    <input type="text" name="sender_address" value="{{ old('sender_address') }}" placeholder="{{ __('Sender Full Address') }}" class="form-input text-xs">
                </div>
                <div class="p-3.5 bg-slate-50 rounded-xl space-y-2 border border-slate-100">
                    <span class="font-bold text-slate-900 block text-xs">{{ __('Consignee / Receiver Details') }}</span>
                    <input type="text" name="receiver_name" value="{{ old('receiver_name') }}" required placeholder="{{ __('Receiver Full Name *') }}" class="form-input text-xs">
                    <input type="text" name="receiver_phone" value="{{ old('receiver_phone') }}" placeholder="{{ __('Receiver Phone (+62...)') }}" class="form-input text-xs">
                    <input type="text" name="receiver_address" value="{{ old('receiver_address') }}" placeholder="{{ __('Receiver Full Address') }}" class="form-input text-xs">
                </div>
            </div>
        </div>

        {{-- Section 3: Cargo & Timings --}}
        <div>
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide border-b border-slate-100 pb-2 mb-4">
                3. {{ __('Cargo Manifest & Operational Schedule') }}
            </h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Transport Mode') }} *</label>
                    <select name="transport_mode" required class="form-input text-xs">
                        <option value="sea" {{ old('transport_mode') === 'sea' ? 'selected' : '' }}>{{ __('Sea Freight') }}</option>
                        <option value="air" {{ old('transport_mode') === 'air' ? 'selected' : '' }}>{{ __('Air Freight') }}</option>
                        <option value="land" {{ old('transport_mode') === 'land' ? 'selected' : '' }}>{{ __('Land Trucking') }}</option>
                        <option value="multimodal" {{ old('transport_mode') === 'multimodal' ? 'selected' : '' }}>{{ __('Multimodal') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Cargo Type') }} *</label>
                    <input type="text" name="cargo_type" value="{{ old('cargo_type', 'General Cargo') }}" required class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Weight (kg)') }} *</label>
                    <input type="number" step="0.01" name="weight_kg" value="{{ old('weight_kg', 100) }}" required class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Quantity (pcs)') }} *</label>
                    <input type="number" name="quantity" value="{{ old('quantity', 1) }}" required class="form-input text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3.5">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Initial Status') }} *</label>
                    <select name="status" required class="form-input text-xs font-bold">
                        <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                        <option value="confirmed" {{ old('status') === 'confirmed' ? 'selected' : '' }}>{{ __('Confirmed') }}</option>
                        <option value="picked_up" {{ old('status') === 'picked_up' ? 'selected' : '' }}>{{ __('Picked Up') }}</option>
                        <option value="in_transit" {{ old('status') === 'in_transit' ? 'selected' : '' }}>{{ __('In Transit') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Departure Schedule') }}</label>
                    <input type="datetime-local" name="shipping_date" value="{{ old('shipping_date', now()->format('Y-m-d\TH:i')) }}" class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Estimated Arrival (ETA)') }}</label>
                    <input type="datetime-local" name="estimated_delivery" value="{{ old('estimated_delivery', now()->addDays(5)->format('Y-m-d\TH:i')) }}" class="form-input text-xs">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
            <a href="{{ route('shipments.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">{{ __('Cancel') }}</a>
            <button type="submit" class="btn-primary text-xs font-bold px-5 py-2.5 rounded-xl shadow-xs">{{ __('Register Shipment') }}</button>
        </div>

    </form>

</div>
@endsection
