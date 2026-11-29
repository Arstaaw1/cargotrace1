@extends('layouts.auth')
@section('title', __('Sign In'))

@section('content')
{{-- Heading --}}
<div>
    <h2 class="text-2xl font-bold" style="color:#101c2c;">{{ __('Welcome back') }}</h2>
    <p class="mt-1.5 text-sm text-slate-500">{{ __('Sign in to your CargoTrace account') }}</p>
</div>

{{-- Flash success (from logout / registration) --}}
@if(session('success'))
<div class="mt-5 p-4 rounded-xl flex items-start space-x-3" style="background:#f0fdf4;border:1px solid #bbf7d0;">
    <svg class="w-5 h-5 mt-0.5 flex-shrink-0" style="color:#16a34a;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <p class="text-sm" style="color:#15803d;">{{ session('success') }}</p>
</div>
@endif

{{-- Validation errors --}}
@if($errors->any())
<div class="mt-5 p-4 rounded-xl" style="background:#fef2f2;border:1px solid #fecaca;">
    <div class="flex items-start space-x-3">
        <svg class="w-5 h-5 mt-0.5 flex-shrink-0" style="color:#dc2626;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <div>
            @foreach($errors->all() as $error)
                <p class="text-sm" style="color:#dc2626;">{{ $error }}</p>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- Login Form --}}
<form method="POST" action="{{ url('/login') }}" class="mt-7 space-y-5" id="login-form">
    @csrf

    {{-- Email --}}
    <div>
        <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">
            {{ __('Email address') }}
        </label>
        <input
            type="email"
            id="email"
            name="email"
            value="{{ old('email') }}"
            required
            autocomplete="email"
            placeholder="you@company.com"
            class="form-input {{ $errors->has('email') ? 'error' : '' }}"
        >
    </div>

    {{-- Password --}}
    <div>
        <div class="flex items-center justify-between mb-1.5">
            <label for="password" class="block text-sm font-medium text-slate-700">{{ __('Password') }}</label>
            <a href="#" class="text-xs font-medium hover:underline text-teal-600">{{ __('Forgot password?') }}</a>
        </div>
        <div class="relative">
            <input
                type="password"
                id="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                class="form-input pr-11"
            >
            <button type="button" onclick="togglePwd('password','eye-login')"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors">
                <svg id="eye-login" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Remember Me --}}
    <div class="flex items-center">
        <input type="checkbox" id="remember" name="remember"
               class="w-4 h-4 rounded cursor-pointer accent-teal-600">
        <label for="remember" class="ml-2 text-sm text-slate-600 cursor-pointer">
            {{ __('Remember me for 30 days') }}
        </label>
    </div>

    {{-- Submit --}}
    <button
        type="submit"
        id="login-btn"
        class="w-full py-2.5 px-4 rounded-xl text-white text-sm font-semibold transition-all duration-200 hover:opacity-90 active:scale-95 focus:outline-none focus:ring-2 focus:ring-offset-2 bg-slate-900 shadow-md">
        {{ __('Sign in to CargoTrace') }}
    </button>
</form>

<p class="mt-6 text-center text-sm text-slate-500">
    {{ __('New to CargoTrace?') }}
    <a href="{{ route('register') }}" class="font-semibold hover:underline ml-1 text-slate-900">
        {{ __('Create an account') }}
    </a>
</p>

<script>
function togglePwd(id, eyeId) {
    const inp = document.getElementById(id);
    inp.type = inp.type === 'password' ? 'text' : 'password';
}
document.getElementById('login-form').addEventListener('submit', function() {
    const btn = document.getElementById('login-btn');
    btn.disabled = true;
    btn.innerHTML = '<span class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin mr-2"></span>...';
});
</script>
@endsection
