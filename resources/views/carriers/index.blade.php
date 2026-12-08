@extends('layouts.app')

@section('title', __('Carriers Management'))
@section('page-title', __('Carriers'))

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ __('Contracted Carrier Partners') }}</h1>
            <p class="text-xs text-slate-500">{{ __('Integrated container shipping lines, air cargo carriers, and ground logistics networks') }}</p>
        </div>
        @if(auth()->user()->isAdmin())
        <button onclick="document.getElementById('carrierModal').classList.remove('hidden')" class="btn-primary text-xs font-bold px-4 py-2.5 rounded-xl shadow-xs transition space-x-2">
            <span>{{ __('+ Add Carrier Partner') }}</span>
        </button>
        @endif
    </div>

    {{-- Carriers Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($carriers as $c)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3.5 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="px-2.5 py-1 bg-[#101C2C] text-white font-mono font-bold text-xs rounded-lg shadow-xs">
                    {{ $c->code }}
                </span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $c->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-400' }}">
                    {{ $c->is_active ? __('ACTIVE') : __('INACTIVE') }}
                </span>
            </div>

            <div>
                <h3 class="text-base font-extrabold text-slate-900">{{ $c->name }}</h3>
                <p class="text-xs text-slate-500">{{ $c->country }} • {{ __('Service') }}: <span class="font-bold text-blue-600 uppercase">{{ strtoupper(__($c->service_type)) }}</span></p>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                <div>
                    <span class="text-slate-400 block text-[10px] font-bold uppercase">{{ __('Active Shipments') }}</span>
                    <span class="font-extrabold text-slate-900 text-sm">{{ $c->shipments_count }}</span>
                </div>
                @if($c->website)
                <a href="{{ $c->website }}" target="_blank" class="text-blue-600 hover:text-blue-800 font-bold text-xs">
                    {{ __('Official Portal →') }}
                </a>
                @endif
            </div>
        </div>
        @empty
        <p class="text-xs text-slate-400 py-10 text-center col-span-3">{{ __('No carrier records found.') }}</p>
        @endforelse
    </div>

    <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
        {{ $carriers->links() }}
    </div>

</div>

{{-- Add Carrier Modal (Admin only) --}}
@if(auth()->user()->isAdmin())
<div id="carrierModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-sm font-bold text-slate-900 uppercase">{{ __('Add Logistics Partner') }}</h3>
            <button onclick="document.getElementById('carrierModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>

        <form method="POST" action="{{ route('carriers.store') }}" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Carrier Name') }} *</label>
                <input type="text" name="name" required placeholder="e.g. Hapag-Lloyd" class="form-input text-xs">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Code') }} *</label>
                    <input type="text" name="code" required placeholder="e.g. HLCU" class="form-input text-xs uppercase font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Country') }} *</label>
                    <input type="text" name="country" required placeholder="e.g. Germany" class="form-input text-xs">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Primary Freight Mode') }} *</label>
                <select name="service_type" required class="form-input text-xs">
                    <option value="sea">{{ __('Sea Freight') }}</option>
                    <option value="air">{{ __('Air Cargo') }}</option>
                    <option value="land">{{ __('Ground Trucking') }}</option>
                    <option value="multimodal">{{ __('Multimodal Logistics') }}</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Contact Email') }}</label>
                <input type="email" name="contact_email" placeholder="operations@carrier.com" class="form-input text-xs">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Official Website') }}</label>
                <input type="url" name="website" placeholder="https://..." class="form-input text-xs">
            </div>
            <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('carrierModal').classList.add('hidden')" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">{{ __('Cancel') }}</button>
                <button type="submit" class="btn-primary text-xs font-bold px-4 py-2 rounded-xl">{{ __('Save Carrier') }}</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
