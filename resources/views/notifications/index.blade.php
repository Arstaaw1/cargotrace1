@extends('layouts.app')

@section('title', __('Notifications'))
@section('page-title', __('In-App Notifications'))

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ __('Notifications & Alerts') }}</h1>
            <p class="text-xs text-slate-500">{{ __('Live operational alerts, transit delay notices, and delivery fulfillment receipts') }}</p>
        </div>
        <form method="POST" action="{{ route('notifications.markAllRead') }}">
            @csrf
            <button type="submit" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition">
                {{ __('Mark all as read') }}
            </button>
        </form>
    </div>

    <div class="space-y-3">
        @forelse($notifications as $n)
        <div class="p-4 bg-white rounded-2xl border {{ $n->is_read ? 'border-slate-200 text-slate-600' : 'border-blue-200 bg-blue-50/20 text-slate-900' }} shadow-xs flex items-start justify-between gap-4">
            <div class="space-y-1.5 text-xs flex-1">
                <div class="flex items-center space-x-2">
                    <span class="font-extrabold text-sm text-slate-900">{{ $n->title }}</span>
                    @if(!$n->is_read)
                        <span class="w-2 h-2 rounded-full bg-blue-600 inline-block animate-pulse"></span>
                    @endif
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $n->type === 'danger' ? 'bg-red-100 text-red-700' : ($n->type === 'warning' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700') }}">
                        {{ $n->type }}
                    </span>
                </div>
                <p class="text-slate-600 text-xs leading-relaxed">{{ $n->message }}</p>
                <div class="flex items-center space-x-3 text-[10px] text-slate-400">
                    <span>{{ $n->created_at->format('M d, Y - H:i') }} ({{ $n->created_at->diffForHumans() }})</span>
                    @if($n->action_url)
                    <a href="{{ $n->action_url }}" class="font-bold text-blue-600 hover:underline">
                        {{ __('Open Associated Record') }} &rarr;
                    </a>
                    @endif
                </div>
            </div>

            @if(!$n->is_read)
            <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="px-3 py-1 bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700 text-xs font-bold transition flex-shrink-0">
                    {{ __('Read') }}
                </button>
            </form>
            @endif
        </div>
        @empty
        <div class="p-12 text-center text-xs text-slate-400 bg-white rounded-2xl border border-slate-200 shadow-xs">
            {{ __('No notifications available.') }}
        </div>
        @endforelse
    </div>

    <div>
        {{ $notifications->links() }}
    </div>

</div>
@endsection
