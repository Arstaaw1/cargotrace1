@extends('layouts.app')

@section('title', __('Edit Shipment') . ' ' . $shipment->tracking_number)
@section('page-title', __('Edit Shipment'))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ __('Edit Shipment') }} <span class="font-mono text-blue-600">{{ $shipment->tracking_number }}</span></h1>
            <p class="text-xs text-slate-500">{{ __('Update consignment routing, operational lifecycle status, carrier partner, and schedule') }}</p>
        </div>
        <a href="{{ route('shipments.show', $shipment->id) }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
            &larr; {{ __('Back to Details') }}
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

    <form method="POST" action="{{ route('shipments.update', $shipment->id) }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-6 text-xs">
        @csrf
        @method('PUT')

        {{-- Routing & Carrier --}}
        <div>
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide border-b border-slate-100 pb-2 mb-4">
                1. {{ __('Routing Hubs & Assigned Carrier') }}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Origin Port / Hub') }} *</label>
                    <select name="origin_id" required class="form-input text-xs">
                        @foreach($locations->groupBy('country') as $country => $locs)
                            <optgroup label="🌍 {{ $country }}">
                                @foreach($locs as $loc)
                                    <option value="{{ $loc->id }}" {{ old('origin_id', $shipment->origin_id) == $loc->id ? 'selected' : '' }}>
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
                        @foreach($locations->groupBy('country') as $country => $locs)
                            <optgroup label="🌍 {{ $country }}">
                                @foreach($locs as $loc)
                                    <option value="{{ $loc->id }}" {{ old('destination_id', $shipment->destination_id) == $loc->id ? 'selected' : '' }}>
                                        {{ $loc->type === 'airport' ? '✈️ ' : ($loc->type === 'port' ? '⚓ ' : '') }}{{ $loc->city }} ({{ $loc->country }}) - {{ $loc->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Carrier Provider') }}</label>
                    <select name="carrier_id" class="form-input text-xs">
                        <option value="">{{ __('Unassigned') }}</option>
                        @foreach($carriers as $car)
                            <option value="{{ $car->id }}" {{ old('carrier_id', $shipment->carrier_id) == $car->id ? 'selected' : '' }}>
                                {{ $car->name }} ({{ $car->code }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Customer Account (Owner)') }} *</label>
                    <select name="user_id" required class="form-input text-xs">
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ old('user_id', $shipment->user_id) == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} ({{ $c->email }})
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Status & Schedule --}}
        <div>
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide border-b border-slate-100 pb-2 mb-4">
                2. {{ __('Operational Status & ETA Schedule') }}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Lifecycle Status') }} *</label>
                    <select name="status" required class="form-input text-xs font-bold">
                        @foreach($shipment->allowedNextStatuses() as $st)
                            <option value="{{ $st }}" {{ old('status', $shipment->status) === $st ? 'selected' : '' }}>
                                {{ __(ucwords(str_replace('_', ' ', $st))) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Departure Date') }}</label>
                    <input type="datetime-local" name="shipping_date" value="{{ old('shipping_date', $shipment->shipping_date?->format('Y-m-d\TH:i')) }}" class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Estimated Delivery (ETA)') }}</label>
                    <input type="datetime-local" name="estimated_delivery" value="{{ old('estimated_delivery', $shipment->estimated_delivery?->format('Y-m-d\TH:i')) }}" class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Actual Delivery') }}</label>
                    <input type="datetime-local" name="actual_delivery" value="{{ old('actual_delivery', $shipment->actual_delivery?->format('Y-m-d\TH:i')) }}" class="form-input text-xs">
                </div>
            </div>
        </div>

        {{-- Contacts --}}
        <div>
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide border-b border-slate-100 pb-2 mb-4">
                3. {{ __('Shipper & Consignee Contacts') }}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-3.5 bg-slate-50 rounded-xl space-y-2 border border-slate-100">
                    <span class="font-bold text-slate-900 block text-xs">{{ __('Shipper') }}</span>
                    <input type="text" name="sender_name" value="{{ old('sender_name', $shipment->sender_name) }}" required class="form-input text-xs">
                    <input type="text" name="sender_phone" value="{{ old('sender_phone', $shipment->sender_phone) }}" class="form-input text-xs">
                    <input type="text" name="sender_address" value="{{ old('sender_address', $shipment->sender_address) }}" class="form-input text-xs">
                </div>
                <div class="p-3.5 bg-slate-50 rounded-xl space-y-2 border border-slate-100">
                    <span class="font-bold text-slate-900 block text-xs">{{ __('Consignee') }}</span>
                    <input type="text" name="receiver_name" value="{{ old('receiver_name', $shipment->receiver_name) }}" required class="form-input text-xs">
                    <input type="text" name="receiver_phone" value="{{ old('receiver_phone', $shipment->receiver_phone) }}" class="form-input text-xs">
                    <input type="text" name="receiver_address" value="{{ old('receiver_address', $shipment->receiver_address) }}" class="form-input text-xs">
                </div>
            </div>
        </div>

        {{-- Cargo --}}
        <div>
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide border-b border-slate-100 pb-2 mb-4">
                4. {{ __('Cargo Manifest') }}
            </h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Mode') }}</label>
                    <select name="transport_mode" class="form-input text-xs">
                        <option value="sea" {{ old('transport_mode', $shipment->transport_mode) === 'sea' ? 'selected' : '' }}>{{ __('Sea') }}</option>
                        <option value="air" {{ old('transport_mode', $shipment->transport_mode) === 'air' ? 'selected' : '' }}>{{ __('Air') }}</option>
                        <option value="land" {{ old('transport_mode', $shipment->transport_mode) === 'land' ? 'selected' : '' }}>{{ __('Land') }}</option>
                        <option value="multimodal" {{ old('transport_mode', $shipment->transport_mode) === 'multimodal' ? 'selected' : '' }}>{{ __('Multimodal') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Cargo Type') }}</label>
                    <input type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" required class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Gross Weight (kg)') }}</label>
                    <input type="number" step="0.01" name="weight_kg" value="{{ old('weight_kg', $shipment->weight_kg) }}" required class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Quantity (pcs)') }}</label>
                    <input type="number" name="quantity" value="{{ old('quantity', $shipment->quantity) }}" required class="form-input text-xs">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
            <a href="{{ route('shipments.show', $shipment->id) }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">{{ __('Cancel') }}</a>
            <button type="submit" class="btn-primary text-xs font-bold px-5 py-2.5 rounded-xl shadow-xs">{{ __('Update Shipment Manifest') }}</button>
        </div>

    </form>

</div>
@endsection
