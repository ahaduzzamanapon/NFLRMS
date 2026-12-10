@extends('layouts.app')

@section('title', auth()->user()->hasRole(\App\Enums\Role::DealerApplicant) ? __('Dealer License Application') : __('New Firearm License Application'))

@section('content')
@php
    $isDealer = auth()->user()->hasRole(\App\Enums\Role::DealerApplicant) || auth()->user()->hasRole('dealer_applicant');
    $isBn = app()->getLocale() === 'bn';
    $fees = $fees ?? \App\Models\Setting::getFees();
    $toBnDigits = function($number) {
        $bnDigits = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
        return str_replace(range(0, 9), $bnDigits, (string) $number);
    };
    $formatMoney = function($amount) use ($isBn, $toBnDigits) {
        $formatted = number_format((int) $amount);
        return '৳'.($isBn ? $toBnDigits($formatted) : $formatted);
    };
    $initialStatutory = $isDealer ? ($fees['dealer_fee_class_a_new'] ?? 150000) : ($fees['fee_longgun_new'] ?? 40000);
    $initialPlatform = $isDealer ? ($fees['dealer_platform_new'] ?? 2500) : ($fees['fee_platform_new'] ?? 850);
@endphp
<div class="w-full space-y-6">

    <!-- Title and Subtitle -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold font-serif text-slate-900 leading-tight">
                {{ $isDealer ? __('Dealer Arms License Application') : __('New Firearm License Application') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1 font-normal">
                {{ $isDealer ? __('Dealer/Stock authorization — Appendix B, BRS §7.2 · Class A / B / C') : __('Fields correspond to the official Arms License Application (Appendix A, BRS §7.1)') }}
            </p>
        </div>
    </div>

    <!-- Stepper Navigation Header -->
    <div class="flex flex-wrap items-center justify-between gap-2 bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm text-[11px] font-semibold">
        <div class="flex items-center space-x-1.5 step-indicator" data-step="1">
            <span class="w-5 h-5 rounded-full bg-gov-green text-white flex items-center justify-center font-bold text-[10px] step-number">{{ $isBn ? '১' : '1' }}</span>
            <span class="text-slate-900 step-label">{{ __('Service') }}</span>
        </div>
        <span class="text-slate-300 hidden sm:inline">&mdash;</span>

        <div class="flex items-center space-x-1.5 step-indicator" data-step="2">
            <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-bold text-[10px] step-number">{{ $isBn ? '২' : '2' }}</span>
            <span class="text-slate-500 step-label">{{ __('Applicant') }}</span>
        </div>
        <span class="text-slate-300 hidden sm:inline">&mdash;</span>

        <div class="flex items-center space-x-1.5 step-indicator" data-step="3">
            <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-bold text-[10px] step-number">{{ $isBn ? '৩' : '3' }}</span>
            <span class="text-slate-500 step-label">{{ __('Address & Income') }}</span>
        </div>
        <span class="text-slate-300 hidden sm:inline">&mdash;</span>

        <div class="flex items-center space-x-1.5 step-indicator" data-step="4">
            <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-bold text-[10px] step-number">{{ $isBn ? '৪' : '4' }}</span>
            <span class="text-slate-500 step-label">{{ __('Declarations') }}</span>
        </div>
        <span class="text-slate-300 hidden sm:inline">&mdash;</span>

        <div class="flex items-center space-x-1.5 step-indicator" data-step="5">
            <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-bold text-[10px] step-number">{{ $isBn ? '৫' : '5' }}</span>
            <span class="text-slate-500 step-label">{{ __('Documents') }}</span>
        </div>
        <span class="text-slate-300 hidden sm:inline">&mdash;</span>

        <div class="flex items-center space-x-1.5 step-indicator" data-step="6">
            <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-bold text-[10px] step-number">{{ $isBn ? '৬' : '6' }}</span>
            <span class="text-slate-500 step-label">{{ __('Review & Submit') }}</span>
        </div>
    </div>

    @if ($errors->any())
        <div class="p-4 bg-red-50 border border-red-200 text-red-800 text-xs rounded-xl font-normal space-y-1">
            <span class="block text-sm font-bold font-serif"><i class="fa-solid fa-triangle-exclamation mr-1"></i> {{ __('Please resolve the following errors:') }}</span>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Profile Incomplete Error -->
    <div id="profile-incomplete-error" class="hidden p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg font-normal flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center space-x-2">
            <span><i class="fa-solid fa-triangle-exclamation"></i></span>
            <span id="profile-incomplete-error-text">{{ __('Complete your profile first — the highlighted field(s) below are missing.') }}</span>
        </div>
        @if(!auth()->user()->isProfileComplete())
            <a href="{{ route('profile.edit') }}" class="px-3.5 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-lg transition-colors shrink-0 inline-flex items-center space-x-1.5">
                <i class="fa-solid fa-user-pen"></i>
                <span>{{ __('Complete Profile') }}</span>
            </a>
        @endif
    </div>

    <!-- Multi-Step Form Wrapper -->
    <form action="{{ route('citizen.apply') }}" method="POST" id="apply-multi-form" enctype="multipart/form-data" class="space-y-6" novalidate>
        @csrf

        <!-- STEP 1: SERVICE -->
        <div class="step-panel bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-6" id="panel-1">
            <div>
                <label for="service_type" class="block text-[11px] font-semibold uppercase text-slate-455 mb-1.5">{{ __('Service Type') }}</label>
                <select name="service_type" id="service_type" onchange="onServiceTypeChanged(this.value)"
                        class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('service_type') ? 'border-rose-400' : 'border-slate-200' }} bg-white focus:ring-1 focus:ring-gov-green focus:border-transparent outline-none">
                    @if($isDealer)
                        <option value="dealer_class_a">{{ __('Class A — Manufacture & Dealing') }}</option>
                        <option value="dealer_class_b">{{ __('Class B — Wholesale Dealing') }}</option>
                        <option value="dealer_class_c">{{ __('Class C — Retail Dealing') }}</option>
                    @else
                        <option value="long">{{ __('New License — Long Gun (Shotgun/Rifle)') }}</option>
                        <option value="handgun">{{ __('New License — Handgun (Pistol/Revolver)') }}</option>
                    @endif
                </select>
                @error('service_type')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="1">{{ $message }}</span>@enderror
            </div>

            @if(!$isDealer)
            <div>
                <label class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Weapon Category') }}</label>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" onclick="selectWeapon('Pistol')" id="btn-pistol" data-service-type="handgun" class="hidden py-2.5 rounded-lg border text-center text-xs font-semibold transition-all focus:outline-none border-slate-200 hover:bg-slate-50">{{ __('Pistol') }}</button>
                    <button type="button" onclick="selectWeapon('Revolver')" id="btn-revolver" data-service-type="handgun" class="hidden py-2.5 rounded-lg border text-center text-xs font-semibold transition-all focus:outline-none border-slate-200 hover:bg-slate-50">{{ __('Revolver') }}</button>
                    <button type="button" onclick="selectWeapon('Shotgun')" id="btn-shotgun" data-service-type="long" class="py-2.5 rounded-lg border-2 text-center text-xs font-semibold transition-all focus:outline-none border-gov-green text-gov-green bg-emerald-50/10">{{ __('Shotgun') }}</button>
                    <button type="button" onclick="selectWeapon('Rifle')" id="btn-rifle" data-service-type="long" class="py-2.5 rounded-lg border text-center text-xs font-semibold transition-all focus:outline-none border-slate-200 hover:bg-slate-50">{{ __('Rifle') }}</button>
                </div>
                <input type="hidden" name="weapon_type" id="weapon_type" value="Shotgun">
            </div>

            <div>
                <label for="bore" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Bore / Caliber / Size') }}</label>
                <select name="bore" id="bore"
                        class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('bore') ? 'border-rose-400' : 'border-slate-200' }} bg-white focus:ring-1 focus:ring-gov-green focus:border-transparent outline-none">
                    <option value="12 Bore">{{ __('12 Bore (Shotgun)') }}</option>
                </select>
                @error('bore')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="1">{{ $message }}</span>@enderror
            </div>

            <div>
                <label for="purpose" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Purpose of Firearm License') }} <span class="text-rose-500">*</span></label>
                <textarea name="purpose" id="purpose" rows="2" required
                          data-required-message="{{ __('Please specify the purpose of your firearm license application.') }}"
                          placeholder="{{ __('e.g. Self-defense, protection of life and property, business security, or sports shooting') }}"
                          class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('purpose') ? 'border-rose-400' : 'border-slate-200' }} bg-white focus:ring-1 focus:ring-gov-green focus:border-transparent outline-none">{{ old('purpose') }}</textarea>
                <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="purpose"></span>
                @error('purpose')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="1">{{ $message }}</span>@enderror
            </div>

            <div>
                <label for="dealer_name" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Licensed Arms Dealer / Sourcing Store (যার নিকট হইতে অস্ত্র ক্রয়/সংগ্রহ করা হইবে)') }}</label>
                <select name="dealer_name" id="dealer_name" onchange="const selectedOpt = this.options[this.selectedIndex]; document.getElementById('dealer_id_input').value = selectedOpt.getAttribute('data-id') || '';"
                        class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('dealer_name') ? 'border-rose-400' : 'border-slate-200' }} bg-white focus:ring-1 focus:ring-gov-green focus:border-transparent outline-none font-semibold text-slate-800">
                    <option value="M/S Metropolitan Arms Store (Govt. Reg #AD-1029)" data-id="">M/S Metropolitan Arms Store (Govt. Reg #AD-1029)</option>
                    <option value="M/S Bengal Firearms & Ammunition Depot (Reg #AD-4891)" data-id="">M/S Bengal Firearms & Ammunition Depot (Reg #AD-4891)</option>
                    <option value="M/S Rangpur Central Arms Dealer Ltd. (Reg #AD-3021)" data-id="">M/S Rangpur Central Arms Dealer Ltd. (Reg #AD-3021)</option>
                    <option value="M/S National Armoury & Defense Supplies (Reg #AD-5920)" data-id="">M/S National Armoury & Defense Supplies (Reg #AD-5920)</option>
                    @if(isset($dealers) && count($dealers) > 0)
                        @foreach($dealers as $d)
                            <option value="{{ $d->name }} (Reg Dealer)" data-id="{{ $d->id }}">{{ $d->name }} (Reg Dealer #{{ $d->id }})</option>
                        @endforeach
                    @endif
                </select>
                <input type="hidden" name="dealer_id" id="dealer_id_input" value="">
                @error('dealer_name')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="1">{{ $message }}</span>@enderror
                @error('dealer_id')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="1">{{ $message }}</span>@enderror
            </div>
            @else
            <!-- Dealer-specific fields -->
            <div>
                <label class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Stock Category') }}</label>
                <div class="grid grid-cols-3 gap-3">
                    <button type="button" onclick="selectWeapon('Handgun')"
                            id="btn-pistol"
                            class="py-2.5 rounded-lg border-2 text-center text-xs font-semibold transition-all focus:outline-none border-gov-green text-gov-green bg-emerald-50/10">{{ __('Handguns') }}</button>
                    <button type="button" onclick="selectWeapon('LongGun')"
                            id="btn-shotgun"
                            class="py-2.5 rounded-lg border text-center text-xs font-semibold transition-all focus:outline-none border-slate-200 hover:bg-slate-50">{{ __('Long Guns') }}</button>
                    <button type="button" onclick="selectWeapon('All')"
                            id="btn-rifle"
                            class="py-2.5 rounded-lg border text-center text-xs font-semibold transition-all focus:outline-none border-slate-200 hover:bg-slate-50">{{ __('All Categories') }}</button>
                </div>
                <input type="hidden" name="weapon_type" id="weapon_type" value="Handgun">
            </div>

            <div>
                <label for="bore" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Licensed Stock Quantity (annual quota)') }}</label>
                <select name="bore" id="bore"
                        class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('bore') ? 'border-rose-400' : 'border-slate-200' }} bg-white focus:ring-1 focus:ring-gov-green focus:border-transparent outline-none">
                    <option value="Up to 50 units">{{ __('Up to 50 units/year') }}</option>
                    <option value="Up to 200 units">{{ __('Up to 200 units/year') }}</option>
                    <option value="Unlimited">{{ __('Unlimited (Ministry approval required)') }}</option>
                </select>
                @error('bore')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="1">{{ $message }}</span>@enderror
            </div>
            @endif

            <!-- Fee Preview -->
            <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                <span class="text-[10px] font-semibold uppercase text-slate-900">{{ __('Fee Preview') }}</span>
                <div class="flex justify-between items-center text-xs">
                    <span class="text-slate-500 font-semibold">{{ __('Statutory license fee') }}</span>
                    <span class="font-semibold text-slate-800" id="fee-statutory">
                        {{ $formatMoney($initialStatutory) }}
                    </span>
                </div>
                <div class="flex justify-between items-center text-xs">
                    <span class="text-slate-500 font-semibold">{{ __('Platform service charge') }}</span>
                    <span class="font-semibold text-slate-800" id="fee-platform">{{ $formatMoney($initialPlatform) }}</span>
                </div>
                <div class="flex justify-between items-center text-xs border-t border-slate-200 pt-2 mt-1">
                    <span class="text-slate-800 font-semibold">{{ __('Total payable on approval') }}</span>
                    <span class="font-bold text-gov-green" id="fee-total">
                        {{ $formatMoney($initialStatutory + $initialPlatform) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- STEP 2: APPLICANT -->
        <div class="step-panel hidden bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4" id="panel-2">
            <div class="p-4 bg-blue-50 border border-blue-200 text-blue-800 text-xs rounded-xl font-normal flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <span class="block text-sm font-bold font-serif"><i class="fa-solid fa-circle-info mr-1"></i> {{ __('Pulled from your Profile') }}</span>
                    <p class="font-semibold">
                        {{ __("Fields below are pulled from your Profile and can't be edited here. To change them, update your Profile first.") }}
                    </p>
                </div>
                <a href="{{ route('profile.edit') }}" class="px-3.5 py-1.5 bg-gov-green hover:bg-gov-light text-white text-xs font-bold rounded-lg transition-colors shrink-0 inline-flex items-center space-x-1.5 shadow-sm">
                    <i class="fa-solid fa-user-pen"></i>
                    <span>{{ auth()->user()->isProfileComplete() ? __('Update Profile') : __('Complete Profile') }}</span>
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="name_bn" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Full Name (Bengali)') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="name_bn" disabled required value="{{ auth()->user()->name_bn ?? '' }}"
                           placeholder="{{ __('বাংলায় পূর্ণ নাম লিখুন') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('name_bn') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="name_bn" value="{{ auth()->user()->name_bn ?? '' }}">
                    @error('name_bn')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="2">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label for="name_en" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Full Name (English, Block Letters)') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="name_en" disabled required value="{{ strtoupper(auth()->user()->name) }}"
                           placeholder="FULL NAME IN BLOCK LETTERS"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('name') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="name" value="{{ strtoupper(auth()->user()->name) }}">
                    @error('name')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="2">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="nid" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('National ID (NID)') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="nid" disabled required value="{{ auth()->user()->nid ?? '' }}"
                           placeholder="{{ __('10 or 17-digit NID number') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('nid') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="nid" value="{{ auth()->user()->nid ?? '' }}">
                    @error('nid')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="2">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label for="dob" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Date of Birth') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    @php $dobFormatted = auth()->user()->dob ? \Carbon\Carbon::parse(auth()->user()->dob)->format('Y-m-d') : ''; @endphp
                    <input type="date" id="dob" disabled required value="{{ $dobFormatted }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('dob') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="dob" value="{{ $dobFormatted }}">
                    @error('dob')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="2">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="father_name" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __("Father's Name") }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="father_name" disabled required value="{{ auth()->user()->father_name }}"
                           placeholder="{{ __("Father's Name") }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('father_name') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="father_name" value="{{ auth()->user()->father_name }}">
                    @error('father_name')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="2">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label for="mother_name" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __("Mother's Name") }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="mother_name" disabled required value="{{ auth()->user()->mother_name }}"
                           placeholder="{{ __("Mother's Name") }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('mother_name') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="mother_name" value="{{ auth()->user()->mother_name }}">
                    @error('mother_name')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="2">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="marital_status" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Marital Status') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <select id="marital_status" disabled required
                            class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('marital_status') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                        <option value="" {{ !auth()->user()->marital_status ? 'selected' : '' }}>{{ __('Select') }}</option>
                        <option value="Married" {{ auth()->user()->marital_status === 'Married' ? 'selected' : '' }}>{{ __('Married') }}</option>
                        <option value="Single" {{ auth()->user()->marital_status === 'Single' ? 'selected' : '' }}>{{ __('Single') }}</option>
                        <option value="Divorced" {{ auth()->user()->marital_status === 'Divorced' ? 'selected' : '' }}>{{ __('Divorced') }}</option>
                        <option value="Widowed" {{ auth()->user()->marital_status === 'Widowed' ? 'selected' : '' }}>{{ __('Widowed') }}</option>
                    </select>
                    <input type="hidden" name="marital_status" value="{{ auth()->user()->marital_status }}">
                    @error('marital_status')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="2">{{ $message }}</span>@enderror
                </div>
                <div id="spouse-group">
                    <label for="spouse_name" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Spouse Name') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="spouse_name" disabled required value="{{ auth()->user()->spouse_name }}"
                           placeholder="{{ __('Spouse Name') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('spouse_name') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="spouse_name" value="{{ auth()->user()->spouse_name }}">
                    @error('spouse_name')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="2">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="religion" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Religion') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="religion" disabled required value="{{ auth()->user()->religion }}"
                           placeholder="{{ __('e.g. Islam, Hindu, Christian') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('religion') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="religion" value="{{ auth()->user()->religion }}">
                    @error('religion')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="2">{{ $message }}</span>@enderror
                </div>
            </div>
        </div>

        <!-- STEP 3: ADDRESS & INCOME -->
        <div class="step-panel hidden bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4" id="panel-3">
            <div class="p-4 bg-blue-50 border border-blue-200 text-blue-800 text-xs rounded-xl font-normal flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <span class="block text-sm font-bold font-serif"><i class="fa-solid fa-circle-info mr-1"></i> {{ __('Pulled from your Profile') }}</span>
                    <p class="font-semibold">
                        {{ __("Fields below are pulled from your Profile and can't be edited here. To change them, update your Profile first.") }}
                    </p>
                </div>
                <a href="{{ route('profile.edit') }}" class="px-3.5 py-1.5 bg-gov-green hover:bg-gov-light text-white text-xs font-bold rounded-lg transition-colors shrink-0 inline-flex items-center space-x-1.5 shadow-sm">
                    <i class="fa-solid fa-user-pen"></i>
                    <span>{{ auth()->user()->isProfileComplete() ? __('Update Profile') : __('Complete Profile') }}</span>
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="present_address" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Present Address') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="present_address" disabled required value="{{ auth()->user()->present_address }}"
                           placeholder="{{ __('House No, Road, Area, City') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('present_address') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="present_address" value="{{ auth()->user()->present_address }}">
                    @error('present_address')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="3">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label for="permanent_address" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Permanent Address') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="permanent_address" disabled required value="{{ auth()->user()->permanent_address }}"
                           placeholder="{{ __('Village, Thana, District') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('permanent_address') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="permanent_address" value="{{ auth()->user()->permanent_address }}">
                    @error('permanent_address')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="3">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="district_id" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('District') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <select id="district_id" disabled required
                            class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('district_id') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                        <option value="">{{ __('Select District') }}</option>
                        @foreach($districts as $d)
                            <option value="{{ $d->id }}" {{ auth()->user()->district_id === $d->id ? 'selected' : '' }}>{{ ($isBn && !empty($d->bn_name)) ? $d->bn_name : $d->name }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="district_id" value="{{ auth()->user()->district_id }}">
                    @error('district_id')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="3">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label for="upazila_id" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Upazila / Thana') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <select id="upazila_id" disabled required
                            class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('upazila_id') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                        <option value="">{{ __('Select Upazila / Thana') }}</option>
                    </select>
                    <input type="hidden" name="upazila_id" value="{{ auth()->user()->upazila_id }}">
                    @error('upazila_id')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="3">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="edu_qualification" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Educational Qualification') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="edu_qualification" disabled required value="{{ auth()->user()->edu_qualification }}"
                           placeholder="{{ __('e.g. HSC, Bachelor\'s, MBA') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('edu_qualification') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="edu_qualification" value="{{ auth()->user()->edu_qualification }}">
                    @error('edu_qualification')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="3">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label for="occupation" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Occupation') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="occupation" disabled required value="{{ auth()->user()->occupation }}"
                           placeholder="{{ __('e.g. Business Owner, Government Officer') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('occupation') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="occupation" value="{{ auth()->user()->occupation }}">
                    @error('occupation')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="3">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="employer_address" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Employer / Office Address') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="employer_address" disabled required value="{{ auth()->user()->employer_address }}"
                           placeholder="{{ __('Office/employer address') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('employer_address') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="employer_address" value="{{ auth()->user()->employer_address }}">
                    @error('employer_address')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="3">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label for="annual_income" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('Annual Income (BDT)') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="number" id="annual_income" disabled required value="{{ auth()->user()->annual_income }}"
                           placeholder="e.g. 500000"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('annual_income') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed">
                    <input type="hidden" name="annual_income" value="{{ auth()->user()->annual_income }}">
                    @error('annual_income')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="3">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tin_number" class="block text-[11px] font-semibold uppercase text-slate-400 mb-1.5">{{ __('TIN Number') }} <span class="inline-block align-middle ml-1 px-1.5 py-0.5 rounded-full border border-gov-green text-gov-green bg-emerald-50/10 text-[10px] font-bold normal-case">{{ __('From Profile') }}</span></label>
                    <input type="text" id="tin_number" disabled required value="{{ auth()->user()->tin_number }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('tin_number') ? 'border-rose-400' : 'border-slate-200' }} outline-none bg-white disabled:bg-slate-100 disabled:text-slate-900 disabled:cursor-not-allowed"
                           placeholder="12-digit TIN Code">
                    <input type="hidden" name="tin_number" value="{{ auth()->user()->tin_number }}">
                    @error('tin_number')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="3">{{ $message }}</span>@enderror
                </div>
            </div>
        </div>

        <!-- STEP 4: DECLARATIONS -->
        <div class="step-panel hidden bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4" id="panel-4">
            <!-- Declarations checkboxes list -->
            <div class="space-y-3 pt-2">
                <div>
                    <label class="flex items-start space-x-2.5 p-3 rounded-lg border {{ $errors->has('declare_no_duty_free_import') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-100' }} hover:bg-slate-50 cursor-pointer js-error-wrapper" data-wrapper-for="declare_no_duty_free_import">
                        <input type="checkbox" name="declare_no_duty_free_import" id="declare_no_duty_free_import" value="1" required {{ old('declare_no_duty_free_import') ? 'checked' : '' }}
                               data-required-message="{{ __('You must confirm this to continue.') }}" class="rounded text-gov-green focus:ring-0 mt-0.5">
                        <span class="text-xs text-slate-600 font-semibold leading-normal">{{ __('I confirm no prior duty-free weapon import') }}</span>
                    </label>
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="declare_no_duty_free_import"></span>
                    @error('declare_no_duty_free_import')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="4">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label class="flex items-start space-x-2.5 p-3 rounded-lg border {{ $errors->has('declare_no_cancellation_history') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-100' }} hover:bg-slate-50 cursor-pointer js-error-wrapper" data-wrapper-for="declare_no_cancellation_history">
                        <input type="checkbox" name="declare_no_cancellation_history" id="declare_no_cancellation_history" value="1" required {{ old('declare_no_cancellation_history') ? 'checked' : '' }}
                               data-required-message="{{ __('You must confirm this to continue.') }}" class="rounded text-gov-green focus:ring-0 mt-0.5">
                        <span class="text-xs text-slate-600 font-semibold leading-normal">{{ __('I have no prior license cancellation history') }}</span>
                    </label>
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="declare_no_cancellation_history"></span>
                    @error('declare_no_cancellation_history')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="4">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label class="flex items-start space-x-2.5 p-3 rounded-lg border {{ $errors->has('declare_no_other_license') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-100' }} hover:bg-slate-50 cursor-pointer js-error-wrapper" data-wrapper-for="declare_no_other_license">
                        <input type="checkbox" name="declare_no_other_license" id="declare_no_other_license" value="1" required {{ old('declare_no_other_license') ? 'checked' : '' }}
                               data-required-message="{{ __('You must confirm this to continue.') }}" class="rounded text-gov-green focus:ring-0 mt-0.5">
                        <span class="text-xs text-slate-600 font-semibold leading-normal">{{ __('I hold no other firearm license (notarized affidavit uploaded)') }}</span>
                    </label>
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="declare_no_other_license"></span>
                    @error('declare_no_other_license')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="4">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label class="flex items-start space-x-2.5 p-3 rounded-lg border {{ $errors->has('declare_no_criminal_history') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-100' }} hover:bg-slate-50 cursor-pointer js-error-wrapper" data-wrapper-for="declare_no_criminal_history">
                        <input type="checkbox" name="declare_no_criminal_history" id="declare_no_criminal_history" value="1" required {{ old('declare_no_criminal_history') ? 'checked' : '' }}
                               data-required-message="{{ __('You must confirm this to continue.') }}" class="rounded text-gov-green focus:ring-0 mt-0.5">
                        <span class="text-xs text-slate-600 font-semibold leading-normal">{{ __('I have no criminal case history') }}</span>
                    </label>
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="declare_no_criminal_history"></span>
                    @error('declare_no_criminal_history')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="4">{{ $message }}</span>@enderror
                </div>
            </div>
        </div>

        <!-- STEP 5: DOCUMENTS -->
        <div class="step-panel hidden bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4" id="panel-5">
            <span class="text-[10px] font-semibold uppercase text-slate-400">{{ __('PDF/JPG/PNG · Max 5MB per file. Documents are stored encrypted.') }}</span>

            <div class="divide-y divide-slate-100 text-xs">
                @php
                    $docs = [
                        'nid_copy' => __('National ID copy'),
                        'tin_certificate' => __('TIN certificate'),
                        'birth_cert' => __('Birth certificate'),
                        'edu_cert' => __('Educational certificate'),
                        'tax_yr1' => __('Income-tax return · Year 1'),
                        'tax_yr2' => __('Income-tax return · Year 2'),
                        'tax_yr3' => __('Income-tax return · Year 3'),
                        'affidavit' => __('Notarized affidavit (BDT 300 stamp, with photo)'),
                        'nationality_cert' => __('Nationality certificate'),
                        'photo' => __('Recent passport-size photograph')
                    ];
                    $requiredDocs = ['nid_copy', 'tin_certificate', 'affidavit'];
                @endphp
                @foreach($docs as $key => $label)
                    <div class="py-2.5 px-2 -mx-2 rounded-lg border {{ $errors->has($key) ? '!border-rose-400 !border-b bg-rose-50/40' : 'border-transparent' }} js-error-wrapper" data-wrapper-for="{{ $key }}">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center space-x-2">
                                <span><i class="fa-solid fa-file-lines text-slate-400"></i></span>
                                <span class="font-semibold text-slate-800" data-doc-label="{{ $key }}">{!! $label !!}</span>
                                @if(in_array($key, $requiredDocs))
                                    <span class="text-rose-500 font-bold" title="{{ __('Required') }}">*</span>
                                @endif
                            </div>
                            <div class="flex items-center space-x-3 text-[11px] self-end sm:self-auto">
                                <span id="status-{{ $key }}" class="text-amber-600 font-semibold"><i class="fa-solid fa-triangle-exclamation mr-1"></i> {{ __('Not uploaded') }}</span>
                                <input type="file" name="{{ $key }}" id="file-{{ $key }}" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="hidden" {{ in_array($key, $requiredDocs) ? 'required' : '' }}
                                       data-required-message="{{ __('This document is required.') }}" onchange="handleFileSelected('{{ $key }}')">
                                <button type="button" onclick="triggerUpload('{{ $key }}')" id="btn-{{ $key }}" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold border border-slate-200/50 transition-colors {{ $errors->has($key) ? 'ring-2 ring-rose-400' : '' }}">{{ __('Upload') }}</button>
                            </div>
                        </div>
                        <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block text-right js-error" data-for="{{ $key }}"></span>
                        @error($key)<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block text-right" data-error-step="5">{{ $message }}</span>@enderror
                    </div>
                @endforeach
            </div>
        </div>

        <!-- STEP 6: REVIEW & SUBMIT -->
        <div class="step-panel hidden space-y-5" id="panel-6">
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4">
                <h3 class="text-sm font-semibold text-slate-900 font-serif">{{ __('Review your submission') }}</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <!-- Service card -->
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg space-y-1">
                        <span class="text-[9px] font-semibold uppercase text-slate-400 block">{{ __('Service') }}</span>
                        <div class="font-semibold text-slate-900 leading-tight" id="review-service">{{ __('New License — Long Gun') }}</div>
                        <div class="text-[11px] text-slate-600 font-semibold" id="review-weapon">{{ __('Shotgun') }}</div>
                        <div class="text-[11px] text-slate-500" id="review-bore">—</div>
                        <div class="text-[11px] text-slate-500" id="review-purpose">—</div>
                    </div>
                    <!-- Applicant card (populated dynamically from form inputs) -->
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg space-y-1">
                        <span class="text-[9px] font-semibold uppercase text-slate-400 block">{{ __('Applicant') }}</span>
                        <div class="font-semibold text-slate-900 leading-tight" id="review-name">—</div>
                        <div class="text-[11px] text-slate-500 font-semibold" id="review-nid">—</div>
                        <div class="text-[11px] text-slate-500" id="review-contact">{{ auth()->user()->phone ?? '—' }} &bull; {{ auth()->user()->email }}</div>
                    </div>
                    <!-- Address card (clearly separated Present, Permanent, and Jurisdiction) -->
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg space-y-1.5">
                        <span class="text-[9px] font-semibold uppercase text-slate-400 block">{{ __('Address') }}</span>
                        <div>
                            <span class="text-[10px] font-semibold text-slate-400 block">{{ __('Present Address') }}</span>
                            <div class="font-semibold text-slate-900 leading-tight" id="review-present-address">—</div>
                        </div>
                        <div>
                            <span class="text-[10px] font-semibold text-slate-400 block">{{ __('Permanent Address') }}</span>
                            <div class="font-semibold text-slate-700 leading-tight" id="review-permanent-address">—</div>
                        </div>
                        <div>
                            <span class="text-[10px] font-semibold text-slate-400 block">{{ __('Jurisdiction (District / Upazila)') }}</span>
                            <div class="text-[11px] text-slate-600 font-semibold" id="review-district">—</div>
                        </div>
                    </div>
                    <!-- Fee card -->
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg space-y-1">
                        <span class="text-[9px] font-semibold uppercase text-slate-400 block">{{ __('Fee Amount') }}</span>
                        <div class="font-bold text-gov-green text-sm" id="review-fee">{{ $formatMoney($initialStatutory + $initialPlatform) }}</div>
                        <div class="text-[11px] text-slate-500" id="review-fee-breakdown"></div>
                    </div>
                    <!-- Sourcing Dealer card -->
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg sm:col-span-2">
                        <span class="text-[9px] font-semibold uppercase text-slate-900 block mb-1">{{ __('Licensed Arms Dealer / Sourcing Store') }}</span>
                        <div class="font-semibold text-emerald-800 leading-tight" id="review-dealer">M/S Metropolitan Arms Store</div>
                    </div>
                    <!-- Uploaded Documents Summary Card -->
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg sm:col-span-2 space-y-1.5">
                        <span class="text-[9px] font-semibold uppercase text-slate-900 block">{{ __('Uploaded Documents') }}</span>
                        <ul id="review-documents-list" class="text-[11px] text-slate-600 space-y-1">
                            <li class="text-slate-400">—</li>
                        </ul>
                    </div>
                </div>

                <!-- Final Declaration Checkbox -->
                <div class="js-error-wrapper" data-wrapper-for="final_declaration">
                    <label class="flex items-start space-x-2.5 p-4 bg-slate-50 border {{ $errors->has('final_declaration') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200' }} rounded-lg cursor-pointer">
                        <input type="checkbox" name="final_declaration" id="final_declaration" value="1" required
                               data-required-message="{{ __('You must accept this declaration to continue.') }}" class="rounded text-gov-green focus:ring-0 mt-0.5">
                        <div class="text-xs leading-relaxed text-slate-600 font-semibold">
                            {{ __('I declare that the information provided is true and correct. I understand that false statements will render the license void.') }}
                            <p class="text-[10px] text-slate-400 mt-1 font-medium">{{ __('Digital consent + OTP is legally equivalent to wet-ink signature.') }}</p>
                    </div>
                    </label>
                    <span class="text-[11px] text-rose-500 font-semibold mt-1 block js-error" data-for="final_declaration"></span>
                    @error('final_declaration')<span class="text-[11px] text-rose-500 font-semibold mt-0.5 block" data-error-step="6">{{ $message }}</span>@enderror
                </div>
            </div>
        </div>

        <!-- Wizard Navigation Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-200">
            <button type="button" id="btn-prev" onclick="prevStep()" disabled
                    class="px-4 py-2 bg-slate-100 hover:bg-slate-200 border border-slate-200/80 text-slate-500 text-xs font-semibold rounded-lg focus:outline-none transition-colors">
                &larr; {{ __('Back') }}
            </button>
            <button type="button" id="btn-next" onclick="nextStep()"
                    class="px-5 py-2.5 bg-gov-green hover:bg-gov-light text-white text-xs font-semibold rounded-lg focus:outline-none transition-colors">
                {{ __('Continue') }} &rarr;
            </button>
            <button type="submit" id="btn-submit" class="hidden px-6 py-2.5 bg-gov-green hover:bg-gov-light text-white font-bold text-xs rounded-lg transition-colors shadow-md">
                {{ __('Submit Application') }}
            </button>
        </div>

    </form>
</div>
@endsection

@section('scripts')
<script>
    let currentStep = 1;
    const totalSteps = 6;
    const isBn = {{ $isBn ? 'true' : 'false' }};
    const bnDigits = {'0':'০','1':'১','2':'২','3':'৩','4':'৪','5':'৫','6':'৬','7':'৭','8':'৮','9':'৯'};

    const feeConfig = @json($fees);
    const isDealerForm = {{ $isDealer ? 'true' : 'false' }};
    const ALLOWED_DOC_EXTS = ['pdf', 'jpg', 'jpeg', 'png'];
    const ALLOWED_DOC_MIMES = ['application/pdf', 'image/jpeg', 'image/png'];
    const MAX_DOC_BYTES = 5 * 1024 * 1024;

    const i18n = {
        loading: "{{ __('Loading...') }}",
        selectDistrictFirst: "{{ __('Select District First') }}",
        selectUpazila: "{{ __('Select Upazila / Thana') }}",
        errorLoadingUpazilas: "{{ __('Error loading upazilas') }}",
        fieldRequired: "{{ __('This field is required.') }}",
        profileIncompleteMsg: "{{ __('Complete your profile first — the highlighted field(s) below are missing.') }}",
        fillHighlightedMsg: "{{ __('Please fill in the highlighted required field(s) below before continuing.') }}",
        invalidFileType: "{{ __('Unsupported file type. Only PDF, JPG, and PNG files are allowed.') }}",
        fileTooLarge: "{{ __('File exceeds the 5MB maximum size limit.') }}",
        invalidFile: "{{ __('Invalid file') }}",
        uploaded: "{{ __('Uploaded') }}",
        notUploaded: "{{ __('Not uploaded') }}",
        noDocsUploaded: "{{ __('No documents uploaded yet.') }}",
        replace: "{{ __('Replace') }}",
        upload: "{{ __('Upload') }}",
        boreLabel: "{{ __('Bore / Caliber') }}",
        purposeLabel: "{{ __('Purpose') }}",
        statutoryLabel: "{{ __('Statutory') }}",
        platformLabel: "{{ __('Platform') }}",
        serviceLong: "{{ __('New License — Long Gun') }}",
        serviceHandgun: "{{ __('New License — Handgun') }}",
        weaponPistol: "{{ __('Pistol') }}",
        weaponRevolver: "{{ __('Revolver') }}",
        weaponShotgun: "{{ __('Shotgun') }}",
        weaponRifle: "{{ __('Rifle') }}"
    };

    const BORE_OPTIONS_BY_WEAPON = {
        'Pistol': [
            { value: '.32 Caliber', label: "{{ __('.32 Caliber (Pistol)') }}" },
            { value: '.22 Caliber', label: "{{ __('.22 Caliber (Pistol)') }}" },
            { value: '9mm', label: "{{ __('9mm (Pistol)') }}" }
        ],
        'Revolver': [
            { value: '.32 Caliber', label: "{{ __('.32 Caliber (Revolver)') }}" },
            { value: '.38 Caliber', label: "{{ __('.38 Caliber (Revolver)') }}" }
        ],
        'Shotgun': [
            { value: '12 Bore', label: "{{ __('12 Bore (Shotgun)') }}" }
        ],
        'Rifle': [
            { value: '.22 Bore', label: "{{ __('.22 Bore (Rifle)') }}" },
            { value: '.30-06 Bore', label: "{{ __('.30-06 Bore (Rifle)') }}" }
        ]
    };

    function formatBDT(amount) {
        let str = Number(amount).toLocaleString('en-IN');
        if (isBn) {
            str = str.replace(/\d/g, d => bnDigits[d]);
        }
        return '৳' + str;
    }

    function setWeaponButtonClass(btn, className) {
        const isHidden = btn.classList.contains('hidden');
        btn.className = className;
        if (isHidden) {
            btn.classList.add('hidden');
        }
    }

    function selectWeapon(weapon) {
        document.getElementById('weapon_type').value = weapon;

        ['pistol', 'revolver', 'shotgun', 'rifle'].forEach(w => {
            const btn = document.getElementById(`btn-${w}`);
            if (btn) {
                setWeaponButtonClass(btn, 'py-2.5 rounded-lg border text-center text-xs font-semibold transition-all focus:outline-none border-slate-200 hover:bg-slate-50');
            }
        });

        const selectedBtn = document.getElementById(`btn-${weapon.toLowerCase()}`);
        if(selectedBtn) {
            setWeaponButtonClass(selectedBtn, 'py-2.5 rounded-lg border-2 text-center text-xs font-semibold transition-all focus:outline-none border-gov-green text-gov-green bg-emerald-50/10');
        }

        const boreSelect = document.getElementById('bore');
        if (boreSelect && !isDealerForm && BORE_OPTIONS_BY_WEAPON[weapon]) {
            const currentVal = boreSelect.value;
            const opts = BORE_OPTIONS_BY_WEAPON[weapon];
            boreSelect.innerHTML = '';
            opts.forEach(opt => {
                const optionEl = document.createElement('option');
                optionEl.value = opt.value;
                optionEl.textContent = opt.label;
                boreSelect.appendChild(optionEl);
            });
            const hasMatch = opts.some(o => o.value === currentVal);
            boreSelect.value = hasMatch ? currentVal : opts[0].value;
        }

        recalculateFees();
    }

    function onServiceTypeChanged(val) {
        ['pistol', 'revolver', 'shotgun', 'rifle'].forEach(w => {
            const btn = document.getElementById(`btn-${w}`);
            if (btn && btn.dataset.serviceType) {
                btn.classList.toggle('hidden', btn.dataset.serviceType !== val);
            }
        });

        if (val === 'long') {
            selectWeapon('Shotgun');
        } else if (val === 'handgun') {
            selectWeapon('Pistol');
        }
    }

    function recalculateFees() {
        const serviceType = document.getElementById('service_type').value;
        const weapon = document.getElementById('weapon_type').value;

        let statutory = Number(feeConfig.fee_longgun_new ?? 40000);
        let platform = Number(feeConfig.fee_platform_new ?? 850);

        if (isDealerForm) {
            platform = Number(feeConfig.dealer_platform_new ?? 2500);
            if (serviceType === 'dealer_class_b') {
                statutory = Number(feeConfig.dealer_fee_class_b_new ?? 200000);
            } else if (serviceType === 'dealer_class_c') {
                statutory = Number(feeConfig.dealer_fee_class_c_new ?? 250000);
            } else {
                statutory = Number(feeConfig.dealer_fee_class_a_new ?? 150000);
            }
        } else if (serviceType === 'handgun') {
            statutory = Number(feeConfig.fee_pistol_new ?? 60000);
        }

        const total = statutory + platform;

        document.getElementById('fee-statutory').innerText = formatBDT(statutory);
        document.getElementById('fee-platform').innerText = formatBDT(platform);
        document.getElementById('fee-total').innerText = formatBDT(total);

        document.getElementById('review-service').innerText = serviceType === 'handgun' ? i18n.serviceHandgun : i18n.serviceLong;
        const weaponMap = {
            'Pistol': i18n.weaponPistol,
            'Revolver': i18n.weaponRevolver,
            'Shotgun': i18n.weaponShotgun,
            'Rifle': i18n.weaponRifle
        };
        document.getElementById('review-weapon').innerText = weaponMap[weapon] || weapon;

        const boreSelect = document.getElementById('bore');
        const boreText = boreSelect && boreSelect.options[boreSelect.selectedIndex] ? boreSelect.options[boreSelect.selectedIndex].text : (boreSelect?.value || '—');
        const reviewBore = document.getElementById('review-bore');
        if (reviewBore) reviewBore.innerText = `${i18n.boreLabel}: ${boreText}`;

        const purposeVal = document.getElementById('purpose')?.value?.trim() || '—';
        const reviewPurpose = document.getElementById('review-purpose');
        if (reviewPurpose) reviewPurpose.innerText = `${i18n.purposeLabel}: ${purposeVal}`;

        document.getElementById('review-fee').innerText = formatBDT(total);
        const breakdownEl = document.getElementById('review-fee-breakdown');
        if (breakdownEl) {
            breakdownEl.innerText = `${i18n.statutoryLabel}: ${formatBDT(statutory)} + ${i18n.platformLabel}: ${formatBDT(platform)}`;
        }
        document.getElementById('review-dealer').innerText = document.getElementById('dealer_name')?.value || 'M/S Metropolitan Arms Store';
    }

    function toggleSpouse(val) {
        const showSpouse = ['Married', 'Divorced', 'Widowed'].includes(val);
        document.getElementById('spouse-group').style.display = showSpouse ? 'block' : 'none';
    }

    function updateStepIndicator() {
        const bnStepNums = ['১', '২', '৩', '৪', '৫', '৬'];
        document.querySelectorAll('.step-indicator').forEach(el => {
            const stepNum = parseInt(el.getAttribute('data-step'));
            const numSpan = el.querySelector('.step-number');
            const sisterLabel = el.querySelector('.step-label');

            if (!numSpan || !sisterLabel) return;

            const dispNum = isBn ? bnStepNums[stepNum - 1] : stepNum;

            if (stepNum < currentStep) {
                numSpan.className = 'w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-[10px] step-number';
                numSpan.innerHTML = '<i class="fa-solid fa-check"></i>';
                sisterLabel.className = 'text-slate-400 step-label';
            } else if (stepNum === currentStep) {
                numSpan.className = 'w-5 h-5 rounded-full bg-gov-green text-white flex items-center justify-center font-bold text-[10px] step-number';
                numSpan.innerText = dispNum;
                sisterLabel.className = 'text-slate-900 step-label';
            } else {
                numSpan.className = 'w-5 h-5 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-bold text-[10px] step-number';
                numSpan.innerText = dispNum;
                sisterLabel.className = 'text-slate-550 step-label';
            }
        });
    }

    function showStepPanel() {
        document.querySelectorAll('.step-panel').forEach(p => p.classList.add('hidden'));
        document.getElementById(`panel-${currentStep}`).classList.remove('hidden');

        document.getElementById('btn-prev').disabled = currentStep === 1;

        if (currentStep === totalSteps) {
            document.getElementById('btn-next').classList.add('hidden');
            document.getElementById('btn-submit').classList.remove('hidden');

            const nameBn = document.getElementById('name_bn')?.value;
            const nameEn = document.getElementById('name_en')?.value;
            document.getElementById('review-name').innerText = (isBn && nameBn) ? nameBn : nameEn;
            
            const nidVal = document.getElementById('nid')?.value || '';
            const dobVal = document.getElementById('dob')?.value || '';
            document.getElementById('review-nid').innerText = isBn 
                ? `জাতীয় পরিচয়পত্র: ${nidVal} • জন্মতারিখ: ${dobVal}` 
                : `NID: ${nidVal} • DOB: ${dobVal}`;

            const distSelect = document.getElementById('district_id');
            const selectedDistText = distSelect.options[distSelect.selectedIndex] ? distSelect.options[distSelect.selectedIndex].text : '';
            const upazilaSelect = document.getElementById('upazila_id');
            const selectedUpazilaText = (upazilaSelect && upazilaSelect.value && upazilaSelect.options[upazilaSelect.selectedIndex])
                ? upazilaSelect.options[upazilaSelect.selectedIndex].text
                : '';

            const presentEl = document.getElementById('review-present-address');
            if (presentEl) presentEl.innerText = document.getElementById('present_address')?.value || '—';

            const permEl = document.getElementById('review-permanent-address');
            if (permEl) permEl.innerText = document.getElementById('permanent_address')?.value || '—';

            const jurisdictionText = selectedUpazilaText
                ? (isBn ? `${selectedUpazilaText}, ${selectedDistText} জেলা` : `${selectedUpazilaText}, ${selectedDistText} District`)
                : (isBn ? `${selectedDistText} জেলা` : `${selectedDistText} District`);
            document.getElementById('review-district').innerText = jurisdictionText;

            const docsListEl = document.getElementById('review-documents-list');
            if (docsListEl) {
                const uploadedItems = [];
                document.querySelectorAll('#panel-5 input[type="file"]').forEach(input => {
                    if (input.files && input.files.length > 0) {
                        const labelEl = document.querySelector(`[data-doc-label="${input.name}"]`);
                        const labelText = labelEl ? labelEl.textContent.trim() : input.name;
                        uploadedItems.push({ label: labelText, file: input.files[0].name });
                    }
                });
                if (uploadedItems.length === 0) {
                    docsListEl.innerHTML = `<li class="text-slate-400">${i18n.noDocsUploaded}</li>`;
                } else {
                    docsListEl.innerHTML = uploadedItems
                        .map(item => `<li class="flex items-center justify-between gap-2"><span class="font-semibold text-slate-700"><i class="fa-solid fa-circle-check text-emerald-600 mr-1.5"></i>${item.label}</span><span class="text-slate-500 font-mono truncate">${item.file}</span></li>`)
                        .join('');
                }
            }

            recalculateFees();
        } else {
            document.getElementById('btn-next').classList.remove('hidden');
            document.getElementById('btn-submit').classList.add('hidden');
        }
    }

    const profileMatchedFieldIds = new Set([
        'name_bn', 'name_en', 'nid', 'dob', 'father_name', 'mother_name', 'marital_status', 'spouse_name',
        'nationality', 'religion', 'present_address', 'permanent_address',
        'district_id', 'upazila_id', 'edu_qualification', 'occupation',
        'employer_address', 'annual_income', 'tin_number'
    ]);

    function validateStepFields(step) {
        const panel = document.getElementById(`panel-${step}`);
        if (!panel) return true;

        const fields = panel.querySelectorAll('[required]');
        let firstInvalidEl = null;
        let isProfileField = false;

        fields.forEach(el => {
            if (el.offsetParent === null && el.type !== 'file') {
                el.classList.remove('border-rose-400');
                return;
            }

            const filled = (el.type === 'checkbox' || el.type === 'radio')
                ? el.checked
                : el.value !== null && el.value.trim() !== '';

            const uploadBtn = el.type === 'file' ? document.getElementById(`btn-${el.name}`) : null;

            const wrapper = (el.type === 'checkbox' || el.type === 'file')
                ? document.querySelector(`.js-error-wrapper[data-wrapper-for="${el.name}"]`)
                : null;
            const wrapperLabelBorder = el.type === 'checkbox' ? wrapper?.querySelector('label') : null;
            const errorSpan = document.querySelector(`.js-error[data-for="${el.name}"]`);
            const requiredMessage = el.dataset.requiredMessage || i18n.fieldRequired;

            if (!filled) {
                el.classList.add('border-rose-400');
                if (uploadBtn) uploadBtn.classList.add('ring-2', 'ring-rose-400');
                if (errorSpan) errorSpan.textContent = requiredMessage;
                if (wrapper) {
                    if (el.type === 'checkbox') {
                        const isFinalDeclaration = wrapper.dataset.wrapperFor === 'final_declaration';
                        const target = wrapperLabelBorder || wrapper;
                        target.classList.remove('border-slate-100', 'border-slate-200');
                        target.classList.add('border-rose-400', 'bg-rose-50/40');
                        if (isFinalDeclaration) {
                            target.classList.remove('bg-slate-50');
                        }
                    } else {
                        wrapper.classList.add('bg-rose-50/40');
                        wrapper.classList.remove('border-transparent');
                        wrapper.classList.add('!border-rose-400', '!border-b');
                    }
                }
                if (!firstInvalidEl) {
                    firstInvalidEl = el;
                    isProfileField = profileMatchedFieldIds.has(el.id);
                }
            } else {
                el.classList.remove('border-rose-400');
                if (uploadBtn) uploadBtn.classList.remove('ring-2', 'ring-rose-400');
                if (errorSpan) errorSpan.textContent = '';
                if (wrapper) {
                    if (el.type === 'checkbox') {
                        const isFinalDeclaration = wrapper.dataset.wrapperFor === 'final_declaration';
                        const target = wrapperLabelBorder || wrapper;
                        target.classList.remove('border-rose-400', 'bg-rose-50/40');
                        target.classList.add(isFinalDeclaration ? 'border-slate-200' : 'border-slate-100');
                        if (isFinalDeclaration) {
                            target.classList.add('bg-slate-50');
                        }
                    } else {
                        wrapper.classList.remove('bg-rose-50/40', 'border-rose-400', '!border-rose-400', '!border-b');
                        wrapper.classList.add('border-transparent');
                    }
                }
            }
        });

        if (firstInvalidEl) {
            showIncompleteError(isProfileField);
            (firstInvalidEl.type === 'file' ? document.getElementById(`btn-${firstInvalidEl.name}`) : firstInvalidEl)
                ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return false;
        }

        return true;
    }

    function showIncompleteError(isProfileField) {
        const box = document.getElementById('profile-incomplete-error');
        const text = document.getElementById('profile-incomplete-error-text');
        if (!box) return;

        if (text) {
            text.textContent = isProfileField
                ? i18n.profileIncompleteMsg
                : i18n.fillHighlightedMsg;
        }

        box.classList.remove('hidden');
    }

    function hideIncompleteError() {
        const box = document.getElementById('profile-incomplete-error');
        if (box) box.classList.add('hidden');
    }

    function nextStep() {
        hideIncompleteError();
        if (!validateStepFields(currentStep)) {
            return;
        }

        if (currentStep < totalSteps) {
            currentStep++;
            updateStepIndicator();
            showStepPanel();
        }
    }

    function prevStep() {
        hideIncompleteError();
        if (currentStep > 1) {
            currentStep--;
            updateStepIndicator();
            showStepPanel();
        }
    }

    document.getElementById('district_id').addEventListener('change', function () {
        loadUpazilas(this.value);
    });

    function loadUpazilas(districtId, selectedUpazilaId = null) {
        const upazilaSelect = document.getElementById('upazila_id');
        upazilaSelect.innerHTML = `<option value="">${i18n.loading}</option>`;
        upazilaSelect.disabled = true;

        if (!districtId) {
            upazilaSelect.innerHTML = `<option value="">${i18n.selectDistrictFirst}</option>`;
            return;
        }

        fetch(`/api/districts/${districtId}/upazilas`)
            .then(response => response.json())
            .then(data => {
                upazilaSelect.innerHTML = `<option value="">${i18n.selectUpazila}</option>`;
                data.forEach(upazila => {
                    const selected = selectedUpazilaId && parseInt(upazila.id) === parseInt(selectedUpazilaId) ? 'selected' : '';
                    const upzName = (isBn && upazila.bn_name) ? upazila.bn_name : upazila.name;
                    upazilaSelect.innerHTML += `<option value="${upazila.id}" ${selected}>${upzName}</option>`;
                });
                upazilaSelect.disabled = true;
            })
            .catch(error => {
                console.error('Error fetching upazilas:', error);
                upazilaSelect.innerHTML = `<option value="">${i18n.errorLoadingUpazilas}</option>`;
            });
    }

    window.addEventListener('DOMContentLoaded', () => {
        const districtSelect = document.getElementById('district_id');
        if (districtSelect && districtSelect.value) {
            loadUpazilas(districtSelect.value, "{{ auth()->user()->upazila_id }}");
        }
        recalculateFees();

        const serviceTypeSelect = document.getElementById('service_type');
        if (serviceTypeSelect && document.querySelector('[data-service-type]')) {
            onServiceTypeChanged(serviceTypeSelect.value);
        }

        const maritalSelect = document.getElementById('marital_status');
        if (maritalSelect) {
            toggleSpouse(maritalSelect.value);
        }

        const errorMessageEls = document.querySelectorAll('[data-error-step]');
        if (errorMessageEls.length > 0) {
            const errorSteps = Array.from(errorMessageEls).map(el => parseInt(el.dataset.errorStep, 10));
            currentStep = Math.min(...errorSteps);
            updateStepIndicator();
            showStepPanel();
            errorMessageEls[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        document.querySelectorAll('.js-error-wrapper input[type="checkbox"]').forEach(cb => {
            cb.addEventListener('change', function () {
                const wrapper = document.querySelector(`.js-error-wrapper[data-wrapper-for="${this.name}"]`);
                const label = wrapper?.querySelector('label');
                const errorSpan = document.querySelector(`.js-error[data-for="${this.name}"]`);
                const requiredMessage = this.dataset.requiredMessage || i18n.fieldRequired;
                const isFinalDeclaration = wrapper?.dataset.wrapperFor === 'final_declaration';
                const target = label || wrapper;

                if (!this.checked) {
                    this.classList.add('border-rose-400');
                    if (errorSpan) errorSpan.textContent = requiredMessage;
                    if (target) {
                        target.classList.remove('border-slate-100', 'border-slate-200');
                        target.classList.add('border-rose-400', 'bg-rose-50/40');
                        if (isFinalDeclaration) {
                            target.classList.remove('bg-slate-50');
                        }
                    }
                } else {
                    this.classList.remove('border-rose-400');
                    if (errorSpan) errorSpan.textContent = '';
                    if (target) {
                        target.classList.remove('border-rose-400', 'bg-rose-50/40');
                        target.classList.add(isFinalDeclaration ? 'border-slate-200' : 'border-slate-100');
                        if (isFinalDeclaration) {
                            target.classList.add('bg-slate-50');
                        }
                    }
                }
            });
        });

        const form = document.getElementById('apply-multi-form');
        form?.addEventListener('submit', function (e) {
            if (!validateStepFields(currentStep)) {
                e.preventDefault();
            }
        });
    });

    function triggerUpload(key) {
        document.getElementById(`file-${key}`).click();
    }

    function validateDocumentFile(file) {
        if (!file) return null;
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const validExt = ALLOWED_DOC_EXTS.includes(ext);
        const validMime = !file.type || ALLOWED_DOC_MIMES.includes(file.type.toLowerCase());
        if (!validExt || !validMime) {
            return i18n.invalidFileType;
        }
        if (file.size > MAX_DOC_BYTES) {
            return i18n.fileTooLarge;
        }
        return null;
    }

    function handleFileSelected(key) {
        const fileInput = document.getElementById(`file-${key}`);
        const statusSpan = document.getElementById(`status-${key}`);
        const btn = document.getElementById(`btn-${key}`);
        const wrapper = document.querySelector(`.js-error-wrapper[data-wrapper-for="${key}"]`);
        const errorSpan = document.querySelector(`.js-error[data-for="${key}"]`);

        if (fileInput.files && fileInput.files.length > 0) {
            const file = fileInput.files[0];
            const validationError = validateDocumentFile(file);

            if (validationError) {
                fileInput.value = '';
                statusSpan.className = 'text-rose-600 font-semibold';
                statusSpan.innerHTML = `<i class="fa-solid fa-circle-xmark mr-1"></i> ${i18n.invalidFile}`;
                btn.innerText = i18n.upload;
                btn.classList.add('ring-2', 'ring-rose-400');
                fileInput.classList.add('border-rose-400');
                if (errorSpan) errorSpan.textContent = validationError;
                if (wrapper) {
                    wrapper.classList.remove('border-transparent');
                    wrapper.classList.add('!border-rose-400', '!border-b', 'bg-rose-50/40');
                }
                return;
            }

            const fileName = file.name;
            statusSpan.className = 'text-emerald-600 font-semibold';
            statusSpan.innerHTML = `<i class="fa-solid fa-check mr-1"></i> ${i18n.uploaded} (${fileName})`;
            btn.innerText = i18n.replace;
            btn.classList.remove('ring-2', 'ring-rose-400');
            fileInput.classList.remove('border-rose-400');
            if (errorSpan) errorSpan.textContent = '';
            if (wrapper) {
                wrapper.classList.remove('border-rose-400', '!border-rose-400', '!border-b', 'bg-rose-50/40');
                wrapper.classList.add('border-transparent');
            }
        } else {
            statusSpan.className = 'text-amber-600 font-semibold';
            statusSpan.innerHTML = `<i class="fa-solid fa-triangle-exclamation mr-1"></i> ${i18n.notUploaded}`;
            btn.innerText = i18n.upload;
        }
    }
</script>
@endsection
