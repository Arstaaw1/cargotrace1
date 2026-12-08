@extends('layouts.app')

@section('title', __('Reports & Supply Chain Analytics'))
@section('page-title', __('Reports & Analytics'))

@section('content')
<div class="space-y-6">

    {{-- Title and CSV Export Button --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ __('Operational Performance Reports') }}</h1>
            <p class="text-xs text-slate-500">{{ __('Comprehensive delivery KPIs, carrier reliability benchmarking, and exportable manifest audit trails') }}</p>
        </div>
        <a href="{{ route('reports.export') }}" class="btn-primary text-xs font-bold px-4 py-2.5 rounded-xl shadow-xs transition space-x-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span>{{ __('Export Manifest (CSV)') }}</span>
        </a>
    </div>

    {{-- Metrics Cards Grid --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="stat-card">
            <span class="text-slate-400 text-[10px] uppercase font-bold block">{{ __('Shipments Analyzed') }}</span>
            <span class="text-2xl font-black text-slate-900 mt-1 block">{{ number_format($total) }}</span>
            <span class="text-[10px] text-slate-400">{{ __('Total in scope') }}</span>
        </div>
        <div class="stat-card">
            <span class="text-slate-400 text-[10px] uppercase font-bold block">{{ __('Successfully Delivered') }}</span>
            <span class="text-2xl font-black text-emerald-600 mt-1 block">{{ number_format($delivered) }}</span>
            <span class="text-[10px] text-slate-400">{{ __('Completed journeys') }}</span>
        </div>
        <div class="stat-card">
            <span class="text-slate-400 text-[10px] uppercase font-bold block">{{ __('Active In Transit') }}</span>
            <span class="text-2xl font-black text-blue-600 mt-1 block">{{ number_format($inTransit) }}</span>
            <span class="text-[10px] text-slate-400">{{ __('Current shipments') }}</span>
        </div>
        <div class="stat-card">
            <span class="text-slate-400 text-[10px] uppercase font-bold block">{{ __('Delayed Shipments') }}</span>
            <span class="text-2xl font-black text-red-600 mt-1 block">{{ number_format($delayed) }}</span>
            <span class="text-[10px] text-slate-400">{{ __('Exceeded ETA') }}</span>
        </div>
        <div class="stat-card">
            <span class="text-slate-400 text-[10px] uppercase font-bold block">{{ __('On-Time Success Rate') }}</span>
            <span class="text-2xl font-black text-blue-700 mt-1 block">{{ $deliverySuccessRate }}%</span>
            <span class="text-[10px] text-slate-400">Target &gt; 95%</span>
        </div>
    </div>

    {{-- Carrier Reliability Performance Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div>
            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wide">{{ __('Carrier Operational Reliability Scorecard') }}</h3>
            <p class="text-xs text-slate-500">{{ __('Benchmark delivery fulfillment and delayed ratios across international carrier providers') }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-400 uppercase text-[10px] tracking-wider border-y border-slate-200">
                    <tr>
                        <th class="py-3 px-3">{{ __('Carrier Partner') }}</th>
                        <th class="py-3 px-3">{{ __('Service Type') }}</th>
                        <th class="py-3 px-3">{{ __('Assigned Cargo') }}</th>
                        <th class="py-3 px-3">{{ __('Delivered') }}</th>
                        <th class="py-3 px-3">{{ __('Delayed') }}</th>
                        <th class="py-3 px-3">{{ __('Fulfillment Rate') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($carrierBreakdown as $c)
                    @php
                        $rate = $c->shipments_count > 0 ? round(($c->delivered_count / $c->shipments_count) * 100, 1) : 0;
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-3 font-bold text-slate-900">
                            {{ $c->name }} <span class="text-slate-400 font-mono font-normal">({{ $c->code }})</span>
                        </td>
                        <td class="py-3.5 px-3 uppercase text-blue-700 font-bold text-[10px]">
                            {{ strtoupper(__($c->service_type)) }} {{ __('FREIGHT') }}
                        </td>
                        <td class="py-3.5 px-3 font-bold text-slate-800">{{ $c->shipments_count }}</td>
                        <td class="py-3.5 px-3 text-emerald-600 font-extrabold">{{ $c->delivered_count }}</td>
                        <td class="py-3.5 px-3 text-red-600 font-extrabold">{{ $c->delayed_count }}</td>
                        <td class="py-3.5 px-3 font-black text-slate-900">{{ $rate }}%</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400">{{ __('No carrier performance data available.') }}</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
