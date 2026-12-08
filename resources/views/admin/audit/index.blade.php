@extends('layouts.app')

@section('title', __('Security & Operational Audit Logs'))
@section('page-title', __('Security Audit Trail'))

@section('content')
<div class="space-y-6">

    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <h1 class="text-xl font-bold text-slate-900">{{ __('Security & Operational Audit Logs') }}</h1>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold border border-slate-200">
                    {{ __('Immutable Read-Only Trail') }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('Chronological audit ledger documenting administrative actions, tracking modifications, and manifest lifecycle events') }}</p>
        </div>
    </div>

    {{-- Activity Categorization KPI Summary Cards (Interactive Shortcuts) --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        
        <a href="{{ route('admin.audit.index') }}" 
           class="stat-card hover:border-blue-400 hover:shadow-md transition cursor-pointer {{ !request('category') ? 'ring-2 ring-blue-500/20 border-blue-300' : '' }}">
            <div class="flex items-center justify-between text-slate-400 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">{{ __('Total Audit Logs') }}</span>
                <span class="text-blue-600">📜</span>
            </div>
            <p class="text-2xl font-black text-slate-900">{{ number_format($totalLogsCount) }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">{{ __('All historic records') }} &rarr;</p>
        </a>

        <a href="{{ route('admin.audit.index', array_merge(request()->except(['category', 'page']), ['category' => 'operational'])) }}" 
           class="stat-card hover:border-teal-400 hover:shadow-md transition cursor-pointer {{ request('category') === 'operational' ? 'ring-2 ring-teal-500/20 border-teal-400 bg-teal-50/10' : '' }}">
            <div class="flex items-center justify-between text-slate-400 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">{{ __('Operational Activities') }}</span>
                <span class="text-teal-600">🚢</span>
            </div>
            <p class="text-2xl font-black text-teal-600">{{ number_format($opLogsCount) }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">{{ __('Shipments & tracking') }} &rarr;</p>
        </a>

        <a href="{{ route('admin.audit.index', array_merge(request()->except(['category', 'page']), ['category' => 'administrative'])) }}" 
           class="stat-card hover:border-indigo-400 hover:shadow-md transition cursor-pointer {{ request('category') === 'administrative' ? 'ring-2 ring-indigo-500/20 border-indigo-400 bg-indigo-50/10' : '' }}">
            <div class="flex items-center justify-between text-slate-400 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">{{ __('Administrative Events') }}</span>
                <span class="text-indigo-600">🛡️</span>
            </div>
            <p class="text-2xl font-black text-indigo-600">{{ number_format($adminLogsCount) }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">{{ __('Security & governance') }} &rarr;</p>
        </a>

        <a href="{{ route('admin.audit.index', array_merge(request()->except(['category', 'page']), ['category' => 'testing'])) }}" 
           class="stat-card hover:border-amber-400 hover:shadow-md transition cursor-pointer {{ request('category') === 'testing' ? 'ring-2 ring-amber-500/20 border-amber-400 bg-amber-50/10' : '' }}">
            <div class="flex items-center justify-between text-slate-400 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">{{ __('Test Suite Artifacts') }}</span>
                <span class="text-amber-600">🧪</span>
            </div>
            <p class="text-2xl font-black text-amber-600">{{ number_format($testLogsCount) }}</p>
            <p class="text-[10px] text-amber-600/80 mt-0.5 font-semibold">{{ __('Identified test activities') }} &rarr;</p>
        </a>

    </div>

    {{-- Comprehensive Multi-Parameter Filter Card --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <span class="text-xs font-bold text-slate-900 uppercase tracking-wide flex items-center space-x-1.5">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                <span>{{ __('Filter Audit Ledger') }}</span>
            </span>
            <span class="text-[11px] text-slate-400">
                {{ __('Matching:') }} <strong class="text-slate-800 font-bold">{{ $logs->total() }}</strong> {{ __('records') }}
            </span>
        </div>

        <form method="GET" action="{{ route('admin.audit.index') }}" class="space-y-3">
            
            {{-- Row 1: Search, Module, User, Action --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                
                {{-- Search Keyword --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Search Keyword') }}</label>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="{{ __('Tracking #, action, IP, user...') }}" class="form-input text-xs">
                </div>

                {{-- Module Filter --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Target Module') }}</label>
                    <select name="module" class="form-input text-xs font-medium">
                        <option value="">{{ __('All Modules') }}</option>
                        @foreach($availableModules as $mod)
                            <option value="{{ $mod }}" {{ request('module') === $mod ? 'selected' : '' }}>
                                {{ \App\Models\AuditLog::getModuleLabel($mod) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- User Filter --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Operating User') }}</label>
                    <select name="user_id" class="form-input text-xs font-medium">
                        <option value="">{{ __('All Users') }}</option>
                        @foreach($availableUsers as $u)
                            <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                                {{ $u->name }} ({{ $u->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Action Event Filter --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Action Event') }}</label>
                    <select name="action_type" class="form-input text-xs font-medium">
                        <option value="">{{ __('All Action Types') }}</option>
                        @foreach($availableActions as $act)
                            <option value="{{ $act }}" {{ request('action_type') === $act ? 'selected' : '' }}>
                                {{ \App\Models\AuditLog::getActionLabel($act) }}
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>

            {{-- Row 2: Category, Date Range, Per-page, Action Buttons --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 pt-2 border-t border-slate-100">
                
                {{-- Category Scope --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Activity Scope') }}</label>
                    <select name="category" class="form-input text-xs font-medium">
                        <option value="">{{ __('All Scopes (Everything)') }}</option>
                        <option value="operational" {{ request('category') === 'operational' ? 'selected' : '' }}>{{ __('Operational Only (Valid)') }}</option>
                        <option value="administrative" {{ request('category') === 'administrative' ? 'selected' : '' }}>{{ __('Administrative Only') }}</option>
                        <option value="testing" {{ request('category') === 'testing' ? 'selected' : '' }}>{{ __('Test Suite Artifacts Only') }}</option>
                    </select>
                </div>

                {{-- Date From --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Date From') }}</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-input text-xs">
                </div>

                {{-- Date To --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Date To') }}</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-input text-xs">
                </div>

                {{-- Per Page --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ __('Page Density') }}</label>
                    <select name="per_page" class="form-input text-xs">
                        <option value="15" {{ request('per_page', '15') == '15' ? 'selected' : '' }}>{{ __('15 rows / page') }}</option>
                        <option value="25" {{ request('per_page') == '25' ? 'selected' : '' }}>{{ __('25 rows / page') }}</option>
                        <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>{{ __('50 rows / page') }}</option>
                    </select>
                </div>

                {{-- Buttons --}}
                <div class="flex items-end space-x-2">
                    <button type="submit" class="flex-1 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition shadow-xs flex items-center justify-center space-x-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>{{ __('Apply') }}</span>
                    </button>
                    <a href="{{ route('admin.audit.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl text-center transition">
                        {{ __('Reset') }}
                    </a>
                </div>

            </div>

        </form>

    </div>

    {{-- Quick Scope Switcher Tabs --}}
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-bold text-slate-400 mr-1">{{ __('Quick View:') }}</span>
        
        <a href="{{ route('admin.audit.index', request()->except(['category', 'page'])) }}"
           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 {{ !request('category') ? 'bg-slate-900 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            <span>{{ __('All Records') }}</span>
            <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ !request('category') ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $totalLogsCount }}</span>
        </a>

        <a href="{{ route('admin.audit.index', array_merge(request()->except(['category', 'page']), ['category' => 'operational'])) }}"
           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 {{ request('category') === 'operational' ? 'bg-teal-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            <span>{{ __('Operational Only') }}</span>
            <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ request('category') === 'operational' ? 'bg-white/20 text-white' : 'bg-teal-50 text-teal-700' }}">{{ $opLogsCount }}</span>
        </a>

        <a href="{{ route('admin.audit.index', array_merge(request()->except(['category', 'page']), ['category' => 'administrative'])) }}"
           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 {{ request('category') === 'administrative' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            <span>{{ __('Administrative Only') }}</span>
            <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ request('category') === 'administrative' ? 'bg-white/20 text-white' : 'bg-indigo-50 text-indigo-700' }}">{{ $adminLogsCount }}</span>
        </a>

        <a href="{{ route('admin.audit.index', array_merge(request()->except(['category', 'page']), ['category' => 'testing'])) }}"
           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 {{ request('category') === 'testing' ? 'bg-amber-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            <span>{{ __('Test Artifacts Only') }}</span>
            <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ request('category') === 'testing' ? 'bg-white/20 text-white' : 'bg-amber-50 text-amber-700' }}">{{ $testLogsCount }}</span>
        </a>
    </div>

    {{-- Audit Trail Ledger Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        
        {{-- Table Metadata Bar --}}
        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between text-xs text-slate-500 gap-2">
            <div>
                {{ __('Showing') }} <strong class="text-slate-900 font-bold">{{ $logs->firstItem() ?? 0 }}</strong> {{ __('to') }} <strong class="text-slate-900 font-bold">{{ $logs->lastItem() ?? 0 }}</strong> {{ __('of') }} <strong class="text-slate-900 font-bold">{{ $logs->total() }}</strong> {{ __('audit log entries') }}
                @if($logs->total() !== $totalLogsCount)
                    <span class="text-slate-400">({{ __('filtered from') }} {{ number_format($totalLogsCount) }} {{ __('total entries') }})</span>
                @endif
            </div>
            <div class="flex items-center space-x-3 text-[11px]">
                <span class="flex items-center space-x-1">
                    <span class="w-2 h-2 rounded-full bg-teal-500 inline-block"></span>
                    <span>{{ __('Operational') }}</span>
                </span>
                <span class="flex items-center space-x-1">
                    <span class="w-2 h-2 rounded-full bg-amber-500 inline-block"></span>
                    <span>{{ __('Test Artifact') }}</span>
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50/70 text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4 font-bold">{{ __('Timestamp (UTC)') }}</th>
                        <th class="py-3.5 px-4 font-bold">{{ __('Operating User') }}</th>
                        <th class="py-3.5 px-4 font-bold">{{ __('Module') }}</th>
                        <th class="py-3.5 px-4 font-bold">{{ __('Action Event') }}</th>
                        <th class="py-3.5 px-4 font-bold">{{ __('Chronological Activity Description') }}</th>
                        <th class="py-3.5 px-4 font-bold text-right">{{ __('Source IP') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                    @php
                        // Color styling for module
                        $modColors = match ($log->module) {
                            'auth'      => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                            'shipment'  => 'bg-blue-50 text-blue-700 border-blue-200',
                            'tracking'  => 'bg-teal-50 text-teal-700 border-teal-200',
                            'carrier'   => 'bg-purple-50 text-purple-700 border-purple-200',
                            'location'  => 'bg-amber-50 text-amber-700 border-amber-200',
                            'exception' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'user'      => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            default     => 'bg-slate-100 text-slate-700 border-slate-200',
                        };

                        // Color styling for action
                        $actColor = 'text-blue-700';
                        if (str_contains($log->action, 'deleted')) {
                            $actColor = 'text-rose-700';
                        } elseif (str_contains($log->action, 'created') || str_contains($log->action, 'added')) {
                            $actColor = 'text-emerald-700';
                        }

                        // Check if test artifact
                        $isTestLog = str_contains($log->description, 'CT-TEST-') || 
                                     str_contains($log->description, 'CT-NAV-') || 
                                     str_contains($log->description, 'test_') ||
                                     str_contains($log->description, "'Departed Waypoint Hub' added to shipment CT-JKT-1001");
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition {{ $isTestLog ? 'bg-amber-50/15' : '' }}">
                        
                        {{-- Timestamp --}}
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="font-mono text-slate-700 font-bold block text-[11px]">{{ $log->created_at->format('Y-m-d') }}</span>
                            <span class="font-mono text-slate-400 text-[10px]">{{ $log->created_at->format('H:i:s') }} UTC</span>
                        </td>

                        {{-- User --}}
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="font-bold text-slate-900 block">{{ $log->user->name ?? __('System Service') }}</span>
                            @if($log->user)
                                <span class="text-[10px] text-slate-400 font-mono">{{ $log->user->email }}</span>
                            @endif
                        </td>

                        {{-- Module Badge --}}
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border uppercase {{ $modColors }}">
                                {{ $log->module_label }}
                            </span>
                        </td>

                        {{-- Action Event --}}
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="font-mono font-bold text-[11px] {{ $actColor }}">
                                {{ $log->action_label }}
                            </span>
                        </td>

                        {{-- Description --}}
                        <td class="py-3.5 px-4">
                            <div class="flex items-start space-x-1.5">
                                @if($isTestLog)
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold uppercase tracking-wider flex-shrink-0 mt-0.5">
                                        {{ __('Test Artifact') }}
                                    </span>
                                @endif
                                <p class="text-slate-800 text-xs leading-relaxed font-medium">
                                    {{ $log->localized_description }}
                                </p>
                            </div>
                        </td>

                        {{-- Source IP --}}
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <span class="font-mono text-[11px] text-slate-500 bg-slate-100 px-2 py-0.5 rounded">
                                {{ $log->ip_address ?? '127.0.0.1' }}
                            </span>
                        </td>

                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400 text-xs">
                            {{ __('No audit log records found matching the applied filter criteria.') }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Container --}}
        <div class="p-4 border-t border-slate-100 bg-slate-50/50">
            {{ $logs->links() }}
        </div>

    </div>

</div>
@endsection
