<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('CargoTrace')) — {{ __('Global Shipment Visibility Platform') }}</title>
    
    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,300;0,14..32,400;0,14..32,500;0,14..32,600;0,14..32,700;0,14..32,800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    
    <style>
        * { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }

        /* ── Sidebar Layout & Collapse Engine ── */
        #ct-sidebar {
            position: fixed; top: 0; left: 0; height: 100vh;
            width: 260px; z-index: 50;
            transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1), transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            background: #0F172A;
            border-right: 1px solid rgba(255, 255, 255, 0.08);
            display: flex; flex-direction: column;
        }
        #ct-main { 
            margin-left: 260px; 
            min-height: 100vh; 
            display: flex; 
            flex-direction: column; 
            background: #F8FAFC;
            transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Collapsed Sidebar State (Desktop) */
        body.sidebar-collapsed #ct-sidebar {
            width: 80px;
        }
        body.sidebar-collapsed #ct-main {
            margin-left: 80px;
        }
        body.sidebar-collapsed .sidebar-text,
        body.sidebar-collapsed .sidebar-group-title,
        body.sidebar-collapsed .sidebar-brand-text,
        body.sidebar-collapsed .sidebar-user-details,
        body.sidebar-collapsed .sidebar-badge {
            display: none !important;
        }
        body.sidebar-collapsed .sidebar-brand-container {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }
        body.sidebar-collapsed .nav-item {
            justify-content: center;
            padding: 0.65rem 0;
        }
        body.sidebar-collapsed .nav-item svg {
            margin-right: 0 !important;
        }

        /* Responsive Mobile Drawer */
        @media (max-width: 1023px) {
            #ct-sidebar { transform: translateX(-100%); width: 260px !important; }
            #ct-sidebar.open { transform: translateX(0); }
            #ct-main { margin-left: 0 !important; }
        }
    </style>
</head>
<body class="h-full bg-[#F8FAFC] text-slate-800 antialiased">

{{-- Mobile Overlay --}}
<div id="ct-overlay"
     class="hidden fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm lg:hidden transition-opacity"
     onclick="closeSidebar()"></div>

{{-- ══════════════════════════════════════════════════════════════════════════ --}}
{{-- 1. MINIMALIST COLLAPSIBLE SIDEBAR                                         --}}
{{-- ══════════════════════════════════════════════════════════════════════════ --}}
<aside id="ct-sidebar">

    {{-- Brand Identity & Collapse Toggle --}}
    <div class="flex items-center justify-between px-4 py-4 flex-shrink-0 sidebar-brand-container border-b border-white/[0.08]">
        <div class="flex items-center space-x-3 min-w-0">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 relative overflow-hidden bg-gradient-to-tr from-blue-600 to-teal-500 shadow-md">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </div>
            <div class="min-w-0 sidebar-brand-text">
                <div class="flex items-center space-x-1.5">
                    <span class="text-white font-black text-sm tracking-tight">CargoTrace</span>
                    <span class="text-[9px] uppercase tracking-wider font-bold px-1.5 py-0.2 rounded bg-blue-500/20 text-blue-300 border border-blue-400/30">v2.0</span>
                </div>
                <p class="text-[10px] text-slate-400 truncate">{{ __('Global Visibility Platform') }}</p>
            </div>
        </div>

        {{-- Collapse Button (Desktop) --}}
        <button type="button" onclick="toggleSidebarCollapse()"
                title="{{ __('Collapse Sidebar') }}"
                class="hidden lg:flex p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition sidebar-brand-text">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
            </svg>
        </button>

        {{-- Close button (mobile) --}}
        <button onclick="closeSidebar()" class="lg:hidden p-1.5 text-slate-400 hover:text-white rounded-lg">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Navigation Links --}}
    @php
        $u = auth()->user();
        $unreadCount = $u ? $u->unreadNotifications()->count() : 0;
        $recentNotifications = $u ? $u->notifications()->latest()->take(5)->get() : collect();
    @endphp
    <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-5">

        {{-- Group 1: Operations & Visibility --}}
        <div>
            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400 sidebar-group-title">
                {{ __('Operations & Visibility') }}
            </p>

            <div class="space-y-1">
                {{-- Dashboard --}}
                <a href="{{ route('dashboard') }}" title="{{ __('Dashboard') }}"
                   class="nav-item {{ request()->routeIs('dashboard') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 mr-3 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h4a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM14 5a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM14 11a1 1 0 011-1h4a1 1 0 011 1v8a1 1 0 01-1 1h-4a1 1 0 01-1-1v-8z"/>
                    </svg>
                    <span class="text-xs font-semibold sidebar-text">{{ __('Dashboard') }}</span>
                </a>

                {{-- Shipments --}}
                <a href="{{ route('shipments.index') }}" title="{{ ($u && $u->isCustomer()) ? __('My Shipments') : __('Shipments') }}"
                   class="nav-item {{ request()->routeIs('shipments.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 mr-3 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1"/>
                    </svg>
                    <span class="text-xs font-semibold sidebar-text">{{ ($u && $u->isCustomer()) ? __('My Shipments') : __('Shipments') }}</span>
                </a>

                {{-- Track Shipment --}}
                <a href="{{ route('tracking.index') }}" title="{{ __('Track Shipment') }}"
                   class="nav-item {{ request()->routeIs('tracking.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 mr-3 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span class="text-xs font-semibold sidebar-text">{{ __('Track Shipment') }}</span>
                </a>

                {{-- Exceptions --}}
                <a href="{{ route('exceptions.index') }}" title="{{ __('Exceptions') }}"
                   class="nav-item {{ request()->routeIs('exceptions.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 mr-3 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span class="text-xs font-semibold sidebar-text">{{ __('Exceptions') }}</span>
                </a>
            </div>
        </div>

        {{-- Group 2: Supply Chain Network (Admin & Operator) --}}
        @if($u && $u->hasRole('admin', 'operator'))
        <div>
            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400 sidebar-group-title">
                {{ __('Logistics Network') }}
            </p>

            <div class="space-y-1">
                {{-- Carriers --}}
                <a href="{{ route('carriers.index') }}" title="{{ __('Carriers') }}"
                   class="nav-item {{ request()->routeIs('carriers.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 mr-3 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span class="text-xs font-semibold sidebar-text">{{ __('Carriers') }}</span>
                </a>

                {{-- Hubs & Locations --}}
                <a href="{{ route('locations.index') }}" title="{{ __('Hubs & Locations') }}"
                   class="nav-item {{ request()->routeIs('locations.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 mr-3 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="text-xs font-semibold sidebar-text">{{ __('Hubs & Locations') }}</span>
                </a>

                {{-- Reports & Analytics --}}
                <a href="{{ route('reports.index') }}" title="{{ __('Reports & Analytics') }}"
                   class="nav-item {{ request()->routeIs('reports.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 mr-3 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span class="text-xs font-semibold sidebar-text">{{ __('Reports & Analytics') }}</span>
                </a>
            </div>
        </div>
        @endif

        {{-- Group 3: System Administration (Admin only) --}}
        @if($u && $u->isAdmin())
        <div>
            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400 sidebar-group-title">
                {{ __('Administration') }}
            </p>

            <div class="space-y-1">
                {{-- User Management --}}
                <a href="{{ route('admin.users.index') }}" title="{{ __('User Management') }}"
                   class="nav-item {{ request()->routeIs('admin.users.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 mr-3 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <span class="text-xs font-semibold sidebar-text">{{ __('User Management') }}</span>
                </a>

                {{-- Audit Logs --}}
                <a href="{{ route('admin.audit.index') }}" title="{{ __('Audit Logs') }}"
                   class="nav-item {{ request()->routeIs('admin.audit*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 mr-3 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span class="text-xs font-semibold sidebar-text">{{ __('Audit Logs') }}</span>
                </a>
            </div>
        </div>
        @endif

    </nav>

    {{-- Bottom Expand Icon when collapsed --}}
    <div class="p-3 border-t border-white/[0.08] flex items-center justify-center">
        <button type="button" onclick="toggleSidebarCollapse()"
                class="w-full py-2 flex items-center justify-center text-slate-400 hover:text-white rounded-lg hover:bg-white/10 transition text-xs font-semibold">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"/>
            </svg>
            <span class="ml-2 sidebar-text text-[11px]">{{ __('Collapse Sidebar') }}</span>
        </button>
    </div>

</aside>

{{-- ══════════════════════════════════════════════════════════════════════════ --}}
{{-- 2. MAIN CONTENT AREA & REDESIGNED MINIMALIST NAVBAR                       --}}
{{-- ══════════════════════════════════════════════════════════════════════════ --}}
<div id="ct-main">

    {{-- Topbar Header --}}
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md flex-shrink-0 border-b border-slate-200/80 shadow-xs">
        <div class="flex items-center justify-between px-6 h-16">

            {{-- 1. Left: Mobile Toggle & Page Title / Breadcrumb --}}
            <div class="flex items-center space-x-3 min-w-0">
                <button onclick="toggleSidebar()" class="p-2 rounded-xl text-slate-600 hover:bg-slate-100 lg:hidden transition flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base font-bold text-slate-900 leading-tight truncate">@yield('page-title', __('Dashboard'))</h1>
                    <div class="flex items-center space-x-1.5 text-[11px] text-slate-400 hidden sm:flex">
                        <span>CargoTrace</span>
                        <span>/</span>
                        <span class="text-slate-600 font-medium">@yield('page-title', __('Dashboard'))</span>
                    </div>
                </div>
            </div>

            {{-- 2. Center: Quick Track Search Bar --}}
            <div class="hidden md:flex items-center flex-1 max-w-xs mx-6">
                <form action="{{ route('tracking.index') }}" method="GET" class="w-full relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" name="q" placeholder="{{ __('Quick track CT-XXXX...') }}"
                           class="w-full pl-9 pr-3 py-1.5 bg-slate-50 hover:bg-slate-100 focus:bg-white text-xs text-slate-800 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition font-mono">
                </form>
            </div>

            {{-- 3. Right: Language Switcher, Notifications, & Profile Dropdown --}}
            <div class="flex items-center space-x-2 sm:space-x-3">

                {{-- Language Switcher Dropdown --}}
                <div class="relative">
                    <button type="button" id="lang-menu-btn" onclick="toggleLangMenu(event)"
                            class="flex items-center space-x-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition focus:outline-none">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/>
                        </svg>
                        <span>{{ strtoupper(app()->getLocale()) }}</span>
                        <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="lang-dropdown"
                         class="hidden absolute right-0 mt-2 w-44 bg-white rounded-2xl border border-slate-200 shadow-xl py-1.5 z-50">
                        <div class="px-3 py-1.5 text-[10px] uppercase font-bold text-slate-400 border-b border-slate-100">
                            {{ __('Language') }}
                        </div>
                        <a href="{{ route('locale.switch', 'id') }}"
                           class="flex items-center justify-between px-3.5 py-2 text-xs font-semibold hover:bg-slate-50 transition {{ app()->getLocale() === 'id' ? 'text-blue-600 bg-blue-50/50' : 'text-slate-700' }}">
                            <div class="flex items-center space-x-2">
                                <span class="text-sm">🇮🇩</span>
                                <span>Bahasa Indonesia (ID)</span>
                            </div>
                            @if(app()->getLocale() === 'id')
                                <span class="text-blue-600 font-bold">✓</span>
                            @endif
                        </a>
                        <a href="{{ route('locale.switch', 'en') }}"
                           class="flex items-center justify-between px-3.5 py-2 text-xs font-semibold hover:bg-slate-50 transition {{ app()->getLocale() === 'en' ? 'text-blue-600 bg-blue-50/50' : 'text-slate-700' }}">
                            <div class="flex items-center space-x-2">
                                <span class="text-sm">🇬🇧</span>
                                <span>English (EN)</span>
                            </div>
                            @if(app()->getLocale() === 'en')
                                <span class="text-blue-600 font-bold">✓</span>
                            @endif
                        </a>
                    </div>
                </div>

                {{-- Interactive Minimalist Notification Dropdown --}}
                @if(auth()->check())
                <div class="relative">
                    <button id="notif-btn" onclick="toggleNotifMenu(event)"
                            class="relative p-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition focus:outline-none">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        @if($unreadCount > 0)
                            <span class="absolute top-1.5 right-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-red-600 text-[10px] font-bold text-white ring-2 ring-white">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </button>

                    {{-- Notification Popover Menu --}}
                    <div id="notif-dropdown"
                         class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl border border-slate-200 shadow-xl py-2 z-50">
                        <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <span class="text-xs font-bold text-slate-900">{{ __('Notifications') }}</span>
                                @if($unreadCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-bold">{{ $unreadCount }} {{ __('Unread') }}</span>
                                @endif
                            </div>
                            @if($unreadCount > 0)
                            <form method="POST" action="{{ route('notifications.markAllRead') }}">
                                @csrf
                                <button type="submit" class="text-[11px] font-semibold text-blue-600 hover:text-blue-800 transition">
                                    {{ __('Mark all read') }}
                                </button>
                            </form>
                            @endif
                        </div>

                        {{-- Notification Items --}}
                        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                            @forelse($recentNotifications as $notif)
                            <div class="p-3.5 hover:bg-slate-50 transition flex items-start space-x-3 {{ !$notif->is_read ? 'bg-blue-50/40' : '' }}">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 text-xs {{ !$notif->is_read ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-500' }}">
                                    @if(str_contains(strtolower($notif->type ?? ''), 'delay') || str_contains(strtolower($notif->type ?? ''), 'warning'))
                                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    @elseif(str_contains(strtolower($notif->type ?? ''), 'delivered') || str_contains(strtolower($notif->type ?? ''), 'success'))
                                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    @else
                                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between">
                                        <p class="text-xs font-bold text-slate-900 truncate">{{ $notif->title }}</p>
                                        <span class="text-[10px] text-slate-400 ml-1 font-mono">{{ $notif->created_at->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-600 line-clamp-2 mt-0.5">{{ $notif->message }}</p>
                                    @if(!$notif->is_read)
                                    <form method="POST" action="{{ route('notifications.read', $notif->id) }}" class="mt-1">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-[10px] font-semibold text-blue-600 hover:underline">
                                            {{ __('Mark as read') }}
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                            @empty
                            <div class="py-8 px-4 text-center">
                                <p class="text-xs text-slate-400">{{ __('No notifications at the moment.') }}</p>
                            </div>
                            @endforelse
                        </div>

                        <div class="p-2.5 border-t border-slate-100 text-center bg-slate-50/50 rounded-b-2xl">
                            <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                                {{ __('View all notification history →') }}
                            </a>
                        </div>
                    </div>
                </div>
                @endif

                {{-- User Profile Dropdown --}}
                @if(auth()->check())
                <div class="relative">
                    <button id="user-menu-btn" onclick="toggleUserMenu(event)"
                            class="flex items-center space-x-2.5 p-1 sm:pr-2.5 rounded-xl hover:bg-slate-100 transition focus:outline-none">
                        <div class="w-8 h-8 rounded-xl flex items-center justify-center text-xs font-bold text-white bg-slate-900 shadow-xs flex-shrink-0">
                            {{ auth()->user()->initials }}
                        </div>
                        <div class="hidden sm:block text-left">
                            <p class="text-xs font-bold text-slate-800 leading-tight">
                                {{ Str::limit(auth()->user()->name, 15) }}
                            </p>
                            <p class="text-[10px] text-slate-500 font-medium">{{ auth()->user()->role_label }}</p>
                        </div>
                        <svg class="w-3.5 h-3.5 text-slate-400 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="user-menu-dropdown"
                         class="hidden absolute right-0 mt-2 w-60 bg-white rounded-2xl border border-slate-200 py-1.5 shadow-xl z-50">
                        <div class="px-4 py-3 border-b border-slate-100">
                            <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">{{ __('Signed in as') }}</p>
                            <p class="text-xs font-bold text-slate-800 truncate mt-0.5">{{ auth()->user()->name }}</p>
                            <p class="text-[11px] text-slate-500 truncate font-mono">{{ auth()->user()->email }}</p>
                            <span class="inline-block mt-1.5 badge badge-{{ auth()->user()->role }}">
                                {{ auth()->user()->role_label }}
                            </span>
                        </div>
                        
                        <div class="py-1">
                            {{-- Profile Details Modal Trigger --}}
                            <button type="button" onclick="openProfileModal()" class="w-full flex items-center space-x-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition text-left">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span>{{ __('My Profile') }}</span>
                            </button>

                            <a href="{{ route('dashboard') }}" class="flex items-center space-x-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                </svg>
                                <span>{{ __('Dashboard') }}</span>
                            </a>
                            <a href="{{ route('shipments.index') }}" class="flex items-center space-x-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                                <span>{{ ($u && $u->isCustomer()) ? __('My Shipments') : __('Shipments') }}</span>
                            </a>
                            <a href="{{ route('notifications.index') }}" class="flex items-center space-x-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                <span>{{ __('Notifications Hub') }}</span>
                            </a>
                        </div>
                        <div class="border-t border-slate-100 pt-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="flex items-center space-x-2.5 w-full px-4 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 transition">
                                    <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    <span>{{ __('Sign Out') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                @else
                <a href="{{ route('login') }}" class="btn-primary text-xs font-bold px-4 py-2 rounded-xl">
                    {{ __('Sign In') }}
                </a>
                @endif

            </div>
        </div>
    </header>

    {{-- My Profile Modal --}}
    @if(auth()->check())
    <div id="profileModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wide">{{ __('Profile Information') }}</h3>
                <button type="button" onclick="closeProfileModal()" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            <div class="flex items-center space-x-3.5 pb-2">
                <div class="w-12 h-12 rounded-2xl bg-slate-900 text-white font-bold text-base flex items-center justify-center shadow-sm">
                    {{ auth()->user()->initials }}
                </div>
                <div>
                    <h4 class="font-extrabold text-slate-900 text-sm">{{ auth()->user()->name }}</h4>
                    <p class="text-xs text-slate-500 font-mono">{{ auth()->user()->email }}</p>
                    <span class="inline-block mt-1 badge badge-{{ auth()->user()->role }}">
                        {{ auth()->user()->role_label }}
                    </span>
                </div>
            </div>

            <div class="space-y-2.5 text-xs border-t border-slate-100 pt-3">
                <div class="flex justify-between py-1">
                    <span class="text-slate-400 font-medium">{{ __('Account Role') }}:</span>
                    <span class="font-bold text-slate-800">{{ auth()->user()->role_label }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-slate-400 font-medium">{{ __('Company / Entity') }}:</span>
                    <span class="font-bold text-slate-800">{{ auth()->user()->company ?? 'CargoTrace Global' }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-slate-400 font-medium">{{ __('Phone Number') }}:</span>
                    <span class="font-bold text-slate-800">{{ auth()->user()->phone ?? '—' }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-slate-400 font-medium">{{ __('Account Status') }}:</span>
                    <span class="font-bold text-emerald-600">✓ {{ auth()->user()->is_active ? __('Active') : __('Inactive') }}</span>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="button" onclick="closeProfileModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- Toast Notification Container --}}
    <div id="ct-toasts" class="fixed bottom-5 right-5 z-50 space-y-3" style="max-width:24rem;"></div>

    @if(session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', () => showToast('success', @json(session('success'))));
    </script>
    @endif
    @if(session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', () => showToast('error', @json(session('error'))));
    </script>
    @endif

    {{-- Main Body --}}
    <main class="flex-1 p-5 sm:p-6 lg:p-8">
        @yield('content')
    </main>

    {{-- Global Footer --}}
    <footer class="px-6 lg:px-8 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-2 flex-shrink-0">
        <div class="flex items-center space-x-2">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span>CargoTrace <strong>Enterprise Visibility v2.0</strong> &copy; {{ date('Y') }}</span>
        </div>
        <p class="text-slate-400">Web Programming 2 — Global Logistics UAS Platform</p>
    </footer>

</div>

@stack('scripts')

<script>
/* ── Sidebar Mobile Drawer ─────────────────────────────────────── */
function toggleSidebar() {
    document.getElementById('ct-sidebar').classList.toggle('open');
    document.getElementById('ct-overlay').classList.toggle('hidden');
}
function closeSidebar() {
    document.getElementById('ct-sidebar').classList.remove('open');
    document.getElementById('ct-overlay').classList.add('hidden');
}

/* ── Sidebar Desktop Collapse State (Persistent in localStorage) ── */
function initSidebarState() {
    const isCollapsed = localStorage.getItem('cargotrace_sidebar_collapsed') === 'true';
    if (isCollapsed) {
        document.body.classList.add('sidebar-collapsed');
    }
}
function toggleSidebarCollapse() {
    document.body.classList.toggle('sidebar-collapsed');
    const isCollapsed = document.body.classList.contains('sidebar-collapsed');
    localStorage.setItem('cargotrace_sidebar_collapsed', isCollapsed ? 'true' : 'false');
}
initSidebarState();

/* ── Dropdowns: User Menu, Notifications, & Language Switcher ─── */
function toggleUserMenu(e) {
    e.stopPropagation();
    document.getElementById('notif-dropdown')?.classList.add('hidden');
    document.getElementById('lang-dropdown')?.classList.add('hidden');
    document.getElementById('user-menu-dropdown')?.classList.toggle('hidden');
}
function toggleNotifMenu(e) {
    e.stopPropagation();
    document.getElementById('user-menu-dropdown')?.classList.add('hidden');
    document.getElementById('lang-dropdown')?.classList.add('hidden');
    document.getElementById('notif-dropdown')?.classList.toggle('hidden');
}
function toggleLangMenu(e) {
    e.stopPropagation();
    document.getElementById('user-menu-dropdown')?.classList.add('hidden');
    document.getElementById('notif-dropdown')?.classList.add('hidden');
    document.getElementById('lang-dropdown')?.classList.toggle('hidden');
}

/* ── Profile Modal Functions ──────────────────────────────────── */
function openProfileModal() {
    document.getElementById('user-menu-dropdown')?.classList.add('hidden');
    document.getElementById('profileModal')?.classList.remove('hidden');
}
function closeProfileModal() {
    document.getElementById('profileModal')?.classList.add('hidden');
}

document.addEventListener('click', function () {
    document.getElementById('user-menu-dropdown')?.classList.add('hidden');
    document.getElementById('notif-dropdown')?.classList.add('hidden');
    document.getElementById('lang-dropdown')?.classList.add('hidden');
});

/* ── Toast Notifications ─────────────────────────────────────── */
function showToast(type, message) {
    const container = document.getElementById('ct-toasts');
    if (!container) return;
    const id = 'toast-' + Date.now();
    const styles = {
        success: { bg: '#F0FDF4', border: '#BBF7D0', text: '#15803D', icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' },
        error:   { bg: '#FEF2F2', border: '#FECACA', text: '#DC2626', icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z' },
        info:    { bg: '#EFF6FF', border: '#BFDBFE', text: '#1D4ED8', icon: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z' },
    };
    const s = styles[type] || styles.info;
    const el = document.createElement('div');
    el.id = id;
    el.className = 'toast';
    el.style.cssText = `background:${s.bg}; border:1px solid ${s.border};`;
    el.innerHTML = `
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="${s.text}" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="${s.icon}"/>
        </svg>
        <p class="text-xs font-semibold flex-1" style="color:${s.text};">${message}</p>
        <button onclick="this.closest('[id^=toast]').remove()" style="color:${s.text};opacity:0.6;" class="hover:opacity-100">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>`;
    container.appendChild(el);
    setTimeout(() => {
        el.style.opacity = '0';
        el.style.transition = 'opacity 0.4s ease';
        setTimeout(() => el.remove(), 400);
    }, 4500);
}
</script>
</body>
</html>
