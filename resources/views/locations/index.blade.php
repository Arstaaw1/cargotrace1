@extends('layouts.app')

@section('title', __('Hubs & Locations'))
@section('page-title', __('Hubs & Locations'))

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ __('Ports & Transshipment Hubs') }}</h1>
            <p class="text-xs text-slate-500">{{ __('International seaports, air cargo centers, distribution facilities, and border customs checkpoints') }}</p>
        </div>
        @if(auth()->user()->isAdmin())
        <button onclick="document.getElementById('locationModal').classList.remove('hidden')" class="btn-primary text-xs font-bold px-4 py-2.5 rounded-xl shadow-xs transition space-x-2">
            <span>{{ __('+ Add Global Location') }}</span>
        </button>
        @endif
    </div>

    {{-- Locations Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($locations as $loc)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3.5 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="px-2.5 py-0.5 bg-blue-50 text-blue-700 font-bold text-[10px] uppercase rounded-full border border-blue-200">
                    {{ __($loc->type) }}
                </span>
                <span class="text-xs font-mono font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded">{{ $loc->code ?? 'N/A' }}</span>
            </div>

            <div>
                <h3 class="text-base font-extrabold text-slate-900">{{ $loc->name }}</h3>
                <p class="text-xs text-slate-500">{{ $loc->city }}, {{ $loc->country }}</p>
                <p class="text-[10px] font-mono text-slate-400 mt-1">Geo: {{ $loc->latitude }}, {{ $loc->longitude }} • TZ: {{ $loc->timezone }}</p>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                <span>{{ __('Outbound:') }} <strong class="text-slate-900 font-bold">{{ $loc->outbound_shipments_count }}</strong></span>
                <span>{{ __('Inbound:') }} <strong class="text-slate-900 font-bold">{{ $loc->inbound_shipments_count }}</strong></span>
            </div>
        </div>
        @empty
        <p class="text-xs text-slate-400 py-10 text-center col-span-3">{{ __('No location records found.') }}</p>
        @endforelse
    </div>

    <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
        {{ $locations->links() }}
    </div>

</div>

{{-- Add Location Modal (Admin) --}}
@if(auth()->user()->isAdmin())
<div id="locationModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-sm font-bold text-slate-900 uppercase">{{ __('Register Global Hub / Port') }}</h3>
            <button onclick="document.getElementById('locationModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>

        <form method="POST" action="{{ route('locations.store') }}" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Facility Name') }} *</label>
                <input type="text" name="name" required placeholder="e.g. Port of Rotterdam" class="form-input text-xs">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('City') }} *</label>
                    <input type="text" name="city" required placeholder="Rotterdam" class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Country') }} *</label>
                    <input type="text" name="country" required placeholder="Netherlands" class="form-input text-xs">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Facility Type') }} *</label>
                    <select name="type" required class="form-input text-xs">
                        <option value="port">{{ __('Seaport') }}</option>
                        <option value="airport">{{ __('Cargo Airport') }}</option>
                        <option value="warehouse">{{ __('Warehouse') }}</option>
                        <option value="distribution_center">{{ __('Distribution Center') }}</option>
                        <option value="transit_hub">{{ __('Transit Hub') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Port/Hub Code') }}</label>
                    <input type="text" name="code" placeholder="NLRTM" class="form-input text-xs uppercase font-mono">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Latitude') }} *</label>
                    <input type="number" step="any" name="latitude" required placeholder="51.905445" class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Longitude') }} *</label>
                    <input type="number" step="any" name="longitude" required placeholder="4.466637" class="form-input text-xs">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Standard Timezone') }} *</label>
                <input type="text" name="timezone" value="Europe/Amsterdam" required class="form-input text-xs">
            </div>
            <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('locationModal').classList.add('hidden')" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">{{ __('Cancel') }}</button>
                <button type="submit" class="btn-primary text-xs font-bold px-4 py-2 rounded-xl">{{ __('Save Facility') }}</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
