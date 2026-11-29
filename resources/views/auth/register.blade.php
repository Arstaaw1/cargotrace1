@extends('layouts.auth')
@section('title', __('Create Account'))

@section('content')
<div>
    <h2 class="text-2xl font-bold text-slate-900">{{ __('Create your account') }}</h2>
    <p class="mt-1.5 text-sm text-slate-500">
        {{ __('Join CargoTrace as a customer. Admin/Operator accounts are created by administrators.') }}
    </p>
</div>

{{-- Validation errors --}}
@if($errors->any())
<div class="mt-5 p-4 rounded-xl bg-red-50 border border-red-200">
    <div class="flex items-start space-x-3">
        <svg class="w-5 h-5 mt-0.5 flex-shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <ul class="space-y-0.5">
            @foreach($errors->all() as $error)
            <li class="text-sm text-red-600">{{ $error }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

{{-- Register Form --}}
<form method="POST" action="{{ url('/register') }}" class="mt-7 space-y-4" id="reg-form">
    @csrf

    {{-- Name --}}
    <div>
        <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">
            {{ __('Full Name') }} <span class="text-red-500">*</span>
        </label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" required
               placeholder="{{ __('Your full name') }}"
               class="form-input {{ $errors->has('name') ? 'error' : '' }}">
    </div>

    {{-- Email --}}
    <div>
        <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">
            {{ __('Email Address') }} <span class="text-red-500">*</span>
        </label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required
               placeholder="you@company.com"
               class="form-input {{ $errors->has('email') ? 'error' : '' }}">
    </div>

    {{-- Phone + Company --}}
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="phone" class="block text-sm font-medium text-slate-700 mb-1.5">
                {{ __('Phone') }} <span class="text-xs text-slate-400">{{ __('(optional)') }}</span>
            </label>
            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}"
                   placeholder="+62..."
                   class="form-input">
        </div>
        <div>
            <label for="company" class="block text-sm font-medium text-slate-700 mb-1.5">
                {{ __('Company') }} <span class="text-xs text-slate-400">{{ __('(optional)') }}</span>
            </label>
            <input type="text" id="company" name="company" value="{{ old('company') }}"
                   placeholder="PT ..."
                   class="form-input">
        </div>
    </div>

    {{-- Password --}}
    <div>
        <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">
            {{ __('Password') }} <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <input type="password" id="password" name="password" required
                   placeholder="{{ __('Min. 8 chars with letters & numbers') }}"
                   class="form-input pr-11">
            <button type="button" onclick="togglePwd('password')"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Confirm Password --}}
    <div>
        <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1.5">
            {{ __('Confirm Password') }} <span class="text-red-500">*</span>
        </label>
        <div class="relative">
            <input type="password" id="password_confirmation" name="password_confirmation" required
                   placeholder="{{ __('Repeat your password') }}"
                   class="form-input pr-11">
            <button type="button" onclick="togglePwd('password_confirmation')"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Role note --}}
    <div class="rounded-xl p-3 flex items-start space-x-2 bg-emerald-50 border border-emerald-200">
        <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="text-xs text-emerald-800">
            {{ __('Your account will be registered as a') }} <strong>{{ __('Customer') }}</strong>. {{ __('Contact your administrator to request Operator access.') }}
        </p>
    </div>

    {{-- Submit --}}
    <button type="submit" id="reg-btn"
            class="w-full py-2.5 px-4 rounded-xl text-white text-sm font-semibold transition-all duration-200 hover:opacity-90 active:scale-95 bg-slate-900 shadow-md">
        {{ __('Create Account') }}
    </button>
</form>

<p class="mt-5 text-center text-sm text-slate-500">
    {{ __('Already have an account?') }}
    <a href="{{ route('login') }}" class="font-semibold hover:underline ml-1 text-slate-900">{{ __('Sign in') }}</a>
</p>

<script>
function togglePwd(id) {
    const inp = document.getElementById(id);
    inp.type = inp.type === 'password' ? 'text' : 'password';
}
document.getElementById('reg-form').addEventListener('submit', function() {
    const btn = document.getElementById('reg-btn');
    btn.disabled = true;
    btn.innerHTML = '<span class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin mr-2"></span>...';
});
</script>
@endsection
