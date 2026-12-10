@extends('layouts.app')
@section('title', __('Immutable Audit Log'))

@section('content')
<div class="max-w-full space-y-5">

    <div>
        <h2 class="text-2xl font-bold font-serif text-slate-900">{{ __('Immutable Audit Log') }}</h2>
        <p class="text-xs text-slate-500 mt-1">{{ __('Every status change, approval & administrative override — attributed & timestamped (FR-ADM-03)') }}</p>
    </div>

    <!-- Search & Filter Bar -->
    <form method="GET" action="{{ route('admin.audit_log') }}" class="bg-white rounded-xl border border-slate-200 shadow-sm p-3.5 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[200px]">
            <label for="audit-search" class="block text-[10px] font-semibold uppercase text-slate-500 mb-1">{{ __('Search') }}</label>
            <input type="text" name="search" id="audit-search" value="{{ request('search') }}"
                   placeholder="{{ __('Actor, case number, action, or remarks...') }}"
                   class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 outline-none focus:ring-1 focus:ring-gov-green">
        </div>
        <div class="w-full sm:w-44">
            <label for="audit-action" class="block text-[10px] font-semibold uppercase text-slate-500 mb-1">{{ __('Action Type') }}</label>
            <select name="action" id="audit-action"
                    class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 outline-none focus:ring-1 focus:ring-gov-green bg-white">
                <option value="">{{ __('All Actions') }}</option>
                <option value="admin_only" @selected(request('action') === 'admin_only')>{{ __('System Admin Actions') }}</option>
                @foreach(($actionTypes ?? []) as $act)
                    <option value="{{ $act }}" @selected(request('action') === $act)>{{ ucwords(str_replace('_', ' ', $act)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full sm:w-36">
            <label for="audit-date-from" class="block text-[10px] font-semibold uppercase text-slate-500 mb-1">{{ __('From Date') }}</label>
            <input type="date" name="date_from" id="audit-date-from" value="{{ request('date_from') }}"
                   class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 outline-none focus:ring-1 focus:ring-gov-green bg-white">
        </div>
        <div class="w-full sm:w-36">
            <label for="audit-date-to" class="block text-[10px] font-semibold uppercase text-slate-500 mb-1">{{ __('To Date') }}</label>
            <input type="date" name="date_to" id="audit-date-to" value="{{ request('date_to') }}"
                   class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 outline-none focus:ring-1 focus:ring-gov-green bg-white">
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 bg-gov-green hover:bg-gov-light text-white text-xs font-bold rounded-lg transition-colors">
                <i class="fa-solid fa-filter mr-1"></i> {{ __('Filter') }}
            </button>
            @if(request()->hasAny(['search', 'action', 'date_from', 'date_to']))
                <a href="{{ route('admin.audit_log') }}" class="px-3 py-2 border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold rounded-lg transition-colors">
                    {{ __('Reset') }}
                </a>
            @endif
        </div>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-[500px]">
            <thead>
<tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase text-slate-500 tracking-wider">
                    <th class="p-3 pl-5">{{ __('Timestamp') }}</th>
                    <th class="p-3">{{ __('Actor') }}</th>
                    <th class="p-3">{{ __('Case / Scope') }}</th>
                    <th class="p-3 pr-5">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody class="text-xs divide-y divide-slate-100">
                @forelse($logs as $log)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="p-3 pl-5 text-slate-500 font-semibold whitespace-nowrap">
                        {{ $log->created_at->format('d M Y, H:i:s') }}
                    </td>
                    <td class="p-3">
                        @if($log->actor)
                        <span class="font-semibold text-slate-900">{{ $log->actor->name }}</span>
                        <div class="text-[10px] text-slate-400">{{ $log->actor->roleLabel() }}</div>
                        @else
                        <span class="text-slate-400 font-semibold italic">{{ __('System') }}</span>
                        @endif
                    </td>
                    <td class="p-3">
                        @if($log->application)
                        <span class="font-semibold font-mono text-gov-green text-[11px]">{{ $log->application->application_number }}</span>
                        @else
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">{{ __('System Config') }}</span>
                        @endif
                    </td>
                    <td class="p-3 pr-5 text-slate-700 font-semibold">
                        <span class="inline-block px-1.5 py-0.5 mr-1.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-mono">{{ $log->action }}</span>
                        {{ $log->remarks }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="p-8 text-center text-slate-400 font-normal">{{ __('No audit log entries found.') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($logs->hasPages())
        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50">
            {{ $logs->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
