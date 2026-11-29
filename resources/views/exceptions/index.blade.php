@extends('layouts.app')

@section('title', __('Shipment Exceptions'))
@section('page-title', __('Exceptions'))

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ __('Operational Exceptions & Incidents') }}</h1>
            <p class="text-xs text-slate-500">{{ __('Track, monitor, and resolve port congestion holds, weather disruptions, customs holds, and cargo discrepancies') }}</p>
        </div>
        @if(auth()->user()->hasRole('admin', 'operator'))
        <button onclick="document.getElementById('newExceptionModal').classList.remove('hidden')" class="btn-primary text-xs font-bold px-4 py-2.5 rounded-xl shadow-xs transition space-x-2">
            <span>{{ __('+ Report Exception') }}</span>
        </button>
        @endif
    </div>

    {{-- Exceptions Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">{{ __('Tracking Number') }}</th>
                        <th class="py-3.5 px-4">{{ __('Category') }}</th>
                        <th class="py-3.5 px-4">{{ __('Severity') }}</th>
                        <th class="py-3.5 px-4">{{ __('Incident Description') }}</th>
                        <th class="py-3.5 px-4">{{ __('Resolution Status') }}</th>
                        <th class="py-3.5 px-4">{{ __('Reported At') }}</th>
                        @if(auth()->user()->hasRole('admin', 'operator'))
                        <th class="py-3.5 px-4 text-right">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($exceptions as $ex)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-4 font-bold text-slate-900 font-mono">
                            <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="hover:text-blue-600">
                                {{ $ex->shipment->tracking_number ?? 'Shipment #' . $ex->shipment_id }}
                            </a>
                            <div class="text-[10px] text-slate-400 font-sans">{{ $ex->shipment->origin->city ?? '' }} &rarr; {{ $ex->shipment->destination->city ?? '' }}</div>
                        </td>
                        <td class="py-3.5 px-4 font-bold text-slate-800">
                            {{ $ex->type_label }}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $ex->severity === 'high' ? 'bg-red-100 text-red-700' : ($ex->severity === 'medium' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700') }}">
                                {{ strtoupper($ex->severity) }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 max-w-xs">
                            <p class="truncate text-slate-700 font-medium">{{ $ex->description }}</p>
                            @if($ex->resolution_notes)
                                <p class="text-[10px] text-emerald-600 truncate mt-0.5">{{ __('Resolution') }}: {{ $ex->resolution_notes }}</p>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $ex->status === 'resolved' || $ex->status === 'closed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ strtoupper($ex->status) }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-slate-400 font-mono text-[11px]">
                            {{ $ex->reported_at->format('M d, Y - H:i') }}
                        </td>
                        @if(auth()->user()->hasRole('admin', 'operator'))
                        <td class="py-3.5 px-4 text-right">
                            @if($ex->status !== 'resolved' && $ex->status !== 'closed')
                            <form method="POST" action="{{ route('exceptions.update', $ex->id) }}" class="inline-flex items-center space-x-1">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="resolved">
                                <input type="hidden" name="resolution_notes" value="Verified and resolved by logistics operator.">
                                <button type="submit" class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg text-xs font-bold transition">
                                    {{ __('Resolve') }}
                                </button>
                            </form>
                            @else
                            <span class="text-[11px] text-slate-400 italic">{{ __('Resolved') }}</span>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-slate-400">{{ __('No operational exceptions recorded.') }}</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 bg-slate-50/50">
            {{ $exceptions->links() }}
        </div>
    </div>

</div>

{{-- Report Exception Modal --}}
@if(auth()->user()->hasRole('admin', 'operator'))
<div id="newExceptionModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-sm font-bold text-slate-900 uppercase">{{ __('Report Operational Exception') }}</h3>
            <button onclick="document.getElementById('newExceptionModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>

        <form method="POST" action="{{ route('exceptions.store') }}" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Affected Shipment') }} *</label>
                <select name="shipment_id" required class="form-input text-xs">
                    <option value="">{{ __('Select Shipment...') }}</option>
                    @foreach($openShipments as $os)
                        <option value="{{ $os->id }}">{{ $os->tracking_number }} ({{ $os->origin->city }} &rarr; {{ $os->destination->city }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Incident Category') }} *</label>
                <select name="type" required class="form-input text-xs">
                    <option value="customs_hold">{{ __('Customs Hold') }}</option>
                    <option value="weather_delay">{{ __('Weather Delay (Storm / Fog)') }}</option>
                    <option value="port_congestion">{{ __('Port Congestion') }}</option>
                    <option value="documentation_issue">{{ __('Documentation Issue') }}</option>
                    <option value="damaged">{{ __('Cargo Damaged') }}</option>
                    <option value="misrouted">{{ __('Misrouted Shipment') }}</option>
                    <option value="delayed">{{ __('General Transit Delay') }}</option>
                    <option value="other">{{ __('Other Incident') }}</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Severity') }} *</label>
                <select name="severity" required class="form-input text-xs">
                    <option value="low">{{ __('Low - Minor delay (<12h)') }}</option>
                    <option value="medium" selected>{{ __('Medium - Significant delay (12-48h)') }}</option>
                    <option value="high">{{ __('High - Critical hold or damage (>48h)') }}</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Incident Description') }} *</label>
                <textarea name="description" rows="3" required placeholder="{{ __('Describe the incident details and impact...') }}" class="form-input text-xs"></textarea>
            </div>
            <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('newExceptionModal').classList.add('hidden')" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">{{ __('Cancel') }}</button>
                <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold transition">{{ __('Submit Report') }}</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
