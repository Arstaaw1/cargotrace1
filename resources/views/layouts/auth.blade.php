<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — CargoTrace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,300;0,14..32,400;0,14..32,500;0,14..32,600;0,14..32,700;0,14..32,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        * { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body class="h-full" style="background:#f8fafc;">
<div class="min-h-screen flex relative">

    {{-- ═══ Language Switcher (Top Right) ═══ --}}
    <div class="absolute top-5 right-5 z-20">
        <div class="flex items-center space-x-1 bg-white border border-slate-200 rounded-xl p-1 shadow-xs text-xs font-bold">
            <a href="{{ route('locale.switch', 'id') }}"
               class="px-2.5 py-1 rounded-lg transition {{ app()->getLocale() === 'id' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                ID 🇮🇩
            </a>
            <a href="{{ route('locale.switch', 'en') }}"
               class="px-2.5 py-1 rounded-lg transition {{ app()->getLocale() === 'en' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                EN 🇬🇧
            </a>
        </div>
    </div>

    {{-- ═══ Left Brand Panel ═══ --}}
    <div class="hidden lg:flex lg:w-5/12 xl:w-2/5 relative overflow-hidden flex-col justify-between"
         style="background: linear-gradient(145deg, #101c2c 0%, #1e3a5f 55%, #0d9488 100%);">

        {{-- Decorative background elements --}}
        <div class="absolute inset-0 pointer-events-none">
            <div class="absolute -top-20 -left-20 w-80 h-80 rounded-full"
                 style="background: radial-gradient(circle, rgba(13,148,136,0.3) 0%, transparent 70%);"></div>
            <div class="absolute -bottom-20 -right-20 w-96 h-96 rounded-full"
                 style="background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%);"></div>
            <div class="absolute inset-0"
                 style="background-image:repeating-linear-gradient(0deg,transparent,transparent 59px,rgba(255,255,255,0.03) 59px,rgba(255,255,255,0.03) 60px),repeating-linear-gradient(90deg,transparent,transparent 59px,rgba(255,255,255,0.03) 59px,rgba(255,255,255,0.03) 60px);">
            </div>
        </div>

        <div class="relative z-10 flex flex-col h-full px-10 py-10">
            {{-- Logo --}}
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
                     style="background: rgba(13,148,136,0.85); box-shadow: 0 4px 14px rgba(13,148,136,0.4);">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <div>
                    <span class="text-white text-xl font-bold tracking-tight">CargoTrace</span>
                    <span class="ml-2 text-xs px-2 py-0.5 rounded-full" style="background:rgba(13,148,136,0.3);color:#5eead4;">v2.0</span>
                </div>
            </div>

            {{-- Main Headline --}}
            <div class="mt-auto mb-10">
                <h1 class="text-4xl font-bold text-white leading-tight">
                    {{ __('Global Shipment') }}<br>
                    <span style="color:#5eead4;">{{ __('Visibility') }}</span> {{ __('Platform') }}
                </h1>
                <p class="mt-4 text-base leading-relaxed" style="color:rgba(255,255,255,0.70);">
                    {{ __('Track every shipment, detect delays instantly, and keep your customers informed — all in one platform.') }}
                </p>

                {{-- Feature list --}}
                <div class="mt-8 space-y-5">
                    @foreach([
                        ['M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z', __('Real-time Tracking'), __('Monitor shipments live on interactive maps.')],
                        ['M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', __('Smart Delay Detection'), __('Automatically classify delays by severity.')],
                        ['M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z', __('Exception Management'), __('Handle customs holds and cargo issues fast.')],
                    ] as [$path, $title, $desc])
                    <div class="flex items-start space-x-4">
                        <div class="w-9 h-9 rounded-lg flex-shrink-0 flex items-center justify-center"
                             style="background:rgba(255,255,255,0.12);">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $path }}"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-white">{{ $title }}</p>
                            <p class="text-xs mt-0.5" style="color:rgba(255,255,255,0.58);">{{ $desc }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <p class="text-xs" style="color:rgba(255,255,255,0.35);">
                © {{ date('Y') }} CargoTrace &nbsp;·&nbsp; Web Programming 2 — UAS Project
            </p>
        </div>
    </div>

    {{-- ═══ Right Form Panel ═══ --}}
    <div class="flex-1 overflow-y-auto flex flex-col justify-center py-12 px-6 sm:px-10 lg:px-14 xl:px-20">

        {{-- Mobile logo --}}
        <div class="lg:hidden mb-8 flex items-center space-x-3">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center bg-slate-900 shadow-sm">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </div>
            <span class="text-xl font-bold text-slate-900">CargoTrace</span>
        </div>

        <div class="w-full max-w-sm mx-auto">
            @yield('content')
        </div>
    </div>

</div>
</body>
</html>
