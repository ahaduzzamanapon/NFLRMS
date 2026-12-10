@extends('layouts.app')
@section('title', __('Edit User'))

@section('content')
<div class="max-w-full space-y-5">

    <div class="flex items-center gap-3">
        <a href="{{ route('admin.users') }}" class="text-xs font-semibold text-slate-400 hover:text-gov-green transition-colors"><i class="fa-solid fa-arrow-left mr-1"></i> {{ __('Back') }}</a>
        <h2 class="text-2xl font-bold font-serif text-slate-900">{{ __('Edit User') }}</h2>
    </div>

    @if($errors->any())
    <div class="px-4 py-3 bg-rose-50 border border-rose-200 rounded-xl text-xs font-semibold text-rose-700">
        <ul class="list-disc pl-4 space-y-1">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
        <form action="{{ route('admin.users.update', Crypt::encryptString($user->id)) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div>
                    <label class="text-[10px] font-semibold uppercase text-slate-900 tracking-widest block mb-1.5">{{ __('Full Name') }}</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 outline-none focus:ring-2 focus:ring-gov-green/30 focus:border-gov-green transition-all">
                </div>
                <div>
                    <label class="text-[10px] font-semibold uppercase text-slate-900 tracking-widest block mb-1.5">{{ __('Email Address') }}</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 outline-none focus:ring-2 focus:ring-gov-green/30 focus:border-gov-green transition-all">
                </div>
                <div>
                    <label class="text-[10px] font-semibold uppercase text-slate-900 tracking-widest block mb-1.5">{{ __('Mobile Phone (11 Digits)') }}</label>
                    <input type="text" name="phone" maxlength="11" placeholder="01712345678" value="{{ old('phone', $user->phone) }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 outline-none focus:ring-2 focus:ring-gov-green/30 focus:border-gov-green transition-all">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <div>
                    <label class="text-[10px] font-semibold uppercase text-slate-900 tracking-widest block mb-1.5">Role</label>
                    <select name="role" required
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 outline-none focus:ring-2 focus:ring-gov-green/30 focus:border-gov-green bg-white transition-all">
                        @foreach($roles as $roleValue => $roleLabel)
                        @php
                            $userRoleVal = $user->role instanceof \App\Enums\Role ? $user->role->value : $user->role;
                        @endphp
                        <option value="{{ $roleValue }}" {{ $userRoleVal === $roleValue ? 'selected' : '' }}>{{ $roleLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-semibold uppercase text-slate-900 tracking-widest block mb-1.5">District (optional)</label>
                    <select name="district_id"
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 outline-none focus:ring-2 focus:ring-gov-green/30 focus:border-gov-green bg-white transition-all">
                        <option value="">— None —</option>
                        @foreach($districts as $d)
                        <option value="{{ $d->id }}" {{ $user->district_id == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="text-[10px] font-semibold uppercase text-slate-900 tracking-widest block mb-1.5">
                    New Password <span class="text-slate-300 font-normal normal-case">(leave blank to keep current)</span>
                </label>
                <input type="password" name="password" minlength="8" placeholder="Min 8 characters"
                       class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 outline-none focus:ring-2 focus:ring-gov-green/30 focus:border-gov-green transition-all">
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <a href="{{ route('admin.users') }}"
                   class="px-4 py-2.5 border border-slate-200 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-50 transition-colors">
                    Cancel
                </a>
                <button type="submit"
                        class="px-6 py-2.5 bg-gov-green hover:bg-gov-light text-white font-bold text-xs rounded-xl transition-colors shadow-sm">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    <!-- Danger Zone -->
    <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-5">
<div class="text-xs font-bold text-rose-700 mb-1">Danger Zone</div>
        <p class="text-[11px] text-slate-400 mb-3">This action is irreversible. All data for this user will be permanently deleted.</p>
        <form action="{{ route('admin.users.destroy', Crypt::encryptString($user->id)) }}" method="POST"
              onsubmit="return confirm('Delete {{ addslashes($user->name) }}? This cannot be undone.')">
            @csrf
            @method('DELETE')
            <button type="submit"
class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition-colors">
                Delete User
            </button>
        </form>
    </div>
</div>
@endsection
