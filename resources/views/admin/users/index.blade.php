@extends('layouts.app')

@section('title', __('User Management'))
@section('page-title', __('System User Management'))

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ __('User Management & Permissions') }}</h1>
            <p class="text-xs text-slate-500">{{ __('Configure role-based access for system administrators, logistics operators, and customer accounts') }}</p>
        </div>
        <button onclick="document.getElementById('userModal').classList.remove('hidden')" class="btn-primary text-xs font-bold px-4 py-2.5 rounded-xl shadow-xs transition space-x-2">
            <span>{{ __('+ Create New User') }}</span>
        </button>
    </div>

    {{-- Users Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">{{ __('User Details') }}</th>
                        <th class="py-3.5 px-4">{{ __('Role Permission') }}</th>
                        <th class="py-3.5 px-4">{{ __('Organization / Company') }}</th>
                        <th class="py-3.5 px-4">{{ __('Shipments') }}</th>
                        <th class="py-3.5 px-4">{{ __('Account Status') }}</th>
                        <th class="py-3.5 px-4">{{ __('Registration') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-4">
                            <span class="font-extrabold text-slate-900 text-sm block">{{ $u->name }}</span>
                            <span class="text-[11px] text-slate-400 font-mono">{{ $u->email }}</span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="badge badge-{{ $u->role }}">
                                {{ $u->role_label }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 font-medium text-slate-800">{{ $u->company ?? '—' }}</td>
                        <td class="py-3.5 px-4 font-bold text-slate-900">{{ $u->shipments_count }}</td>
                        <td class="py-3.5 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $u->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' }}">
                                {{ $u->is_active ? __('ACTIVE') : __('DEACTIVATED') }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-slate-400 font-mono text-[11px]">{{ $u->created_at->format('M d, Y') }}</td>
                        <td class="py-3.5 px-4 text-right">
                            @if($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.destroy', $u->id) }}" onsubmit="return confirm('{{ __('Are you sure you want to delete this user?') }}')" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-bold text-red-600 hover:text-red-800 hover:underline">
                                    {{ __('Delete') }}
                                </button>
                            </form>
                            @else
                            <span class="text-[11px] text-slate-400 italic">{{ __('Self') }}</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 bg-slate-50/50">
            {{ $users->links() }}
        </div>
    </div>

</div>

{{-- Add User Modal --}}
<div id="userModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-sm font-bold text-slate-900 uppercase">{{ __('Create New System Account') }}</h3>
            <button onclick="document.getElementById('userModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>

        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Full Name') }} *</label>
                <input type="text" name="name" required placeholder="{{ __('User Full Name') }}" class="form-input text-xs">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Email Address') }} *</label>
                <input type="email" name="email" required placeholder="user@cargotrace.com" class="form-input text-xs">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Role Permission') }} *</label>
                <select name="role" required class="form-input text-xs">
                    <option value="customer">{{ __('Customer') }}</option>
                    <option value="operator">{{ __('Logistics Operator') }}</option>
                    <option value="admin">{{ __('System Administrator') }}</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Password') }} *</label>
                <input type="password" name="password" required placeholder="{{ __('Min. 6 characters') }}" class="form-input text-xs">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Company / Org') }}</label>
                    <input type="text" name="company" placeholder="PT..." class="form-input text-xs">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Phone') }}</label>
                    <input type="text" name="phone" placeholder="+62..." class="form-input text-xs">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">{{ __('Account Status') }}</label>
                <select name="is_active" class="form-input text-xs">
                    <option value="1">{{ __('Active') }}</option>
                    <option value="0">{{ __('Deactivated') }}</option>
                </select>
            </div>
            <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('userModal').classList.add('hidden')" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">{{ __('Cancel') }}</button>
                <button type="submit" class="btn-primary text-xs font-bold px-4 py-2 rounded-xl">{{ __('Create Account') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
