@extends('layouts.app')
@section('title', __('My Profile'))

@section('content')
@php
    $isBn = app()->getLocale() === 'bn';
    $toBnDigits = function($number) {
        $bnDigits = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
        return str_replace(range(0, 9), $bnDigits, $number);
    };
@endphp
<div class="w-full space-y-5">

    <!-- Page Header -->
    <div>
        <h2 class="text-lg font-bold text-slate-900 font-serif">{{ __('My Profile') }}</h2>
        <p class="text-[11px] text-slate-400 font-normal mt-0.5">
            {{ __('Save your personal details once — they will auto-fill in every new application.') }}
        </p>
    </div>

    <!-- Common Validation Error Banner -->
    <div id="profile-incomplete-error" class="{{ $errors->any() ? '' : 'hidden' }} p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg font-normal flex items-center space-x-2">
        <span><i class="fa-solid fa-triangle-exclamation"></i></span>
        <span id="profile-incomplete-error-text">
            @if($errors->hasAny(['current_password', 'password', 'password_confirmation']))
                {{ __('Please fix the highlighted password error(s) below.') }}
            @else
                {{ __('Please fix the highlighted field error(s) below before saving.') }}
            @endif
        </span>
    </div>

    <form action="{{ route('profile.update') }}" method="POST" id="profile-form" enctype="multipart/form-data" class="space-y-4" novalidate>
        @csrf
        @method('PUT')
        <input type="hidden" name="active_tab" id="active_tab" value="{{ old('active_tab', session('active_tab', 'personal')) }}">

        <!-- Tab Navigation -->
        <div class="flex flex-wrap items-center justify-between gap-1.5 bg-white p-2 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" data-tab="personal" onclick="switchTab('personal')"
                        class="profile-tab flex items-center space-x-1.5 px-3.5 py-2 rounded-lg text-[11px] font-semibold uppercase transition-all focus:outline-none bg-gov-green text-white shadow-sm">
                    <span><i class="fa-solid fa-user"></i></span><span>{{ __('Personal Info') }}</span>
                </button>
                <button type="button" data-tab="address" onclick="switchTab('address')"
                        class="profile-tab flex items-center space-x-1.5 px-3.5 py-2 rounded-lg text-[11px] font-semibold uppercase transition-all focus:outline-none text-slate-500 hover:bg-slate-50">
                    <span><i class="fa-solid fa-location-dot"></i></span><span>{{ __('Address') }}</span>
                </button>
                <button type="button" data-tab="education" onclick="switchTab('education')"
                        class="profile-tab flex items-center space-x-1.5 px-3.5 py-2 rounded-lg text-[11px] font-semibold uppercase transition-all focus:outline-none text-slate-500 hover:bg-slate-50">
                    <span><i class="fa-solid fa-graduation-cap"></i></span><span>{{ __('Education & Income') }}</span>
                </button>
                <button type="button" data-tab="security" onclick="switchTab('security')"
                        class="profile-tab flex items-center space-x-1.5 px-3.5 py-2 rounded-lg text-[11px] font-semibold uppercase transition-all focus:outline-none text-slate-500 hover:bg-slate-50">
                    <span><i class="fa-solid fa-lock"></i></span><span>{{ __('Security') }}</span>
                </button>
            </div>

            @php $missingCount = count($user->profileMissingFields()); @endphp
            @if($user->isProfileComplete())
                <span class="flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-semibold uppercase border border-emerald-500/30 bg-emerald-50 text-emerald-700">
                    <span><i class="fa-solid fa-check"></i></span><span>{{ __('Profile Complete') }}</span>
                </span>
            @else
                <span class="flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-semibold uppercase border border-amber-500/30 bg-amber-50 text-amber-700"
                      title="{{ $missingCount }} {{ __('field(s) missing for license application') }}">
                    <span><i class="fa-solid fa-triangle-exclamation"></i></span><span>{{ __('Incomplete') }}</span>
                </span>
            @endif
        </div>

        <!-- TAB 1: PERSONAL INFO -->
        <div class="profile-panel bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" id="panel-personal">
            <div class="px-4 sm:px-5 py-3 border-b border-slate-100 bg-slate-50 flex flex-wrap justify-between items-center gap-2">
                <span class="text-[11px] font-semibold uppercase text-slate-900 tracking-widest">{{ __('Personal Information') }}</span>
                <button type="submit" data-submit-tab="personal"
                        class="px-4 sm:px-5 py-1.5 bg-gov-green hover:bg-gov-light text-white text-[11px] font-bold rounded-lg transition-colors shadow-sm">
                    {{ __('Save Profile') }}
                </button>
            </div>
            <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="sm:col-span-2 lg:col-span-3 flex flex-col sm:flex-row sm:items-center space-y-3 sm:space-y-0 sm:space-x-4 p-3 bg-slate-50 border border-slate-200 rounded-lg">
                    <div id="profile-photo-preview-container" class="w-16 h-16 rounded-full overflow-hidden border-2 border-gov-green bg-slate-200 flex items-center justify-center text-slate-400 font-bold text-xl flex-shrink-0">
                        <img id="profile-photo-preview" src="{{ $user->profile_photo_path ? asset('storage/' . $user->profile_photo_path) : '' }}" alt="Profile Photo" class="w-full h-full object-cover {{ $user->profile_photo_path ? '' : 'hidden' }}">
                        <span id="profile-photo-initials" class="{{ $user->profile_photo_path ? 'hidden' : '' }}">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    </div>
                    <div class="space-y-1 min-w-0 flex-1">
                        <label class="block text-[11px] font-semibold uppercase text-slate-900">{{ __('Upload Profile Photo (Passport Size)') }}</label>
                        <div class="flex items-center space-x-3">
                            <input type="file" name="profile_photo" id="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="sr-only peer">
                            <label for="profile_photo"
                                   class="py-1.5 px-3 rounded-md text-xs font-semibold bg-gov-green hover:bg-gov-light text-white cursor-pointer transition-colors shrink-0 peer-focus:ring-2 peer-focus:ring-gov-green peer-focus:ring-offset-2">
                                {{ __('Choose Image') }}
                            </label>
                            <span id="profile-photo-filename" class="text-xs text-slate-500 truncate">{{ __('No file chosen') }}</span>
                        </div>
                        <span class="text-[10px] text-slate-500 block font-medium">{{ __('Supported: JPG, PNG, WEBP (Max 2MB)') }}</span>
                        <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="profile_photo">@error('profile_photo'){{ $message }}@enderror</span>
                    </div>
                </div>

                <div>
                    <label for="name" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Full Name (English)') }}</label>
                    <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('name') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="name">@error('name'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="name_bn" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Full Name (Bengali)') }}</label>
                    <input type="text" name="name_bn" id="name_bn" value="{{ old('name_bn', $user->name_bn) }}" required
                           placeholder="{{ __('বাংলায় পূর্ণ নাম লিখুন') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('name_bn') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="name_bn">@error('name_bn'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="father_name" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __("Father's Name") }}</label>
                    <input type="text" name="father_name" id="father_name" value="{{ old('father_name', $user->father_name) }}"
                           placeholder="{{ __("Father's Name") }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('father_name') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="father_name">@error('father_name'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="mother_name" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __("Mother's Name") }}</label>
                    <input type="text" name="mother_name" id="mother_name" value="{{ old('mother_name', $user->mother_name) }}"
                           placeholder="{{ __("Mother's Name") }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('mother_name') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="mother_name">@error('mother_name'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="email" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Email Address') }}</label>
                    <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('email') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="email">@error('email'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="nid" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('National ID (NID)') }}</label>
                    <input type="text" name="nid" id="nid" value="{{ old('nid', $user->nid) }}"
                           placeholder="{{ __('10 or 17-digit NID number') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('nid') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="nid">@error('nid'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="dob" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Date of Birth') }}</label>
                    @php $dobFormatted = $user->dob ? \Carbon\Carbon::parse($user->dob)->format('Y-m-d') : ''; @endphp
                    <input type="date" name="dob" id="dob" value="{{ old('dob', $dobFormatted) }}"
                           max="{{ now()->subYears(18)->format('Y-m-d') }}" min="1900-01-01"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('dob') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="dob">@error('dob'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="phone" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Mobile Number (BD 11 Digits)') }}</label>
                    <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" maxlength="11"
                           placeholder="01712345678"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('phone') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="phone">@error('phone'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="marital_status" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Marital Status') }}</label>
                    <select name="marital_status" id="marital_status"
                            class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('marital_status') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                        <option value="">{{ __('Select') }}</option>
                        @foreach(['Married' => __('Married'), 'Single' => __('Single'), 'Divorced' => __('Divorced'), 'Widowed' => __('Widowed')] as $msVal => $msLabel)
                            <option value="{{ $msVal }}" {{ old('marital_status', $user->marital_status) === $msVal ? 'selected' : '' }}>{{ $msLabel }}</option>
                        @endforeach
                    </select>
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="marital_status">@error('marital_status'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="spouse_name" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Spouse Name') }} <span id="spouse-required-star" class="text-rose-500 {{ old('marital_status', $user->marital_status) === 'Married' ? '' : 'hidden' }}">*</span></label>
                    <input type="text" name="spouse_name" id="spouse_name" value="{{ old('spouse_name', $user->spouse_name) }}"
                           placeholder="{{ __('Spouse Name') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('spouse_name') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="spouse_name">@error('spouse_name'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="religion" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Religion') }}</label>
                    <input type="text" name="religion" id="religion" value="{{ old('religion', $user->religion) }}"
                           placeholder="{{ __('e.g. Islam, Hindu, Christian') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('religion') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="religion">@error('religion'){{ $message }}@enderror</span>
                </div>
            </div>
        </div>

        <!-- TAB 2: ADDRESS -->
        <div class="profile-panel hidden bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" id="panel-address">
            <div class="px-4 sm:px-5 py-3 border-b border-slate-100 bg-slate-50 flex flex-wrap justify-between items-center gap-2">
                <span class="text-[11px] font-semibold uppercase text-slate-900 tracking-widest">{{ __('Address Information') }}</span>
                <button type="submit" data-submit-tab="address"
                        class="px-4 sm:px-5 py-1.5 bg-gov-green hover:bg-gov-light text-white text-[11px] font-bold rounded-lg transition-colors shadow-sm">
                    {{ __('Save Profile') }}
                </button>
            </div>
            <div class="p-4 sm:p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="district_id" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('District') }}</label>
                        <select name="district_id" id="district_id"
                                class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('district_id') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                            <option value="">{{ __('Select District') }}</option>
                            @foreach($districts as $d)
                                <option value="{{ $d->id }}" {{ (old('district_id', $user->district_id) == $d->id) ? 'selected' : '' }}>{{ ($isBn && !empty($d->bn_name)) ? $d->bn_name : $d->name }}</option>
                            @endforeach
                        </select>
                        <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="district_id">@error('district_id'){{ $message }}@enderror</span>
                    </div>
                    <div>
                        <label for="upazila_id" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Upazila / Thana') }}</label>
                        <select name="upazila_id" id="upazila_id"
                                class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('upazila_id') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                            <option value="">{{ __('Select Upazila') }}</option>
                        </select>
                        <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="upazila_id">@error('upazila_id'){{ $message }}@enderror</span>
                    </div>
                </div>
                <div>
                    <label for="present_address" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Present Address') }}</label>
                    <textarea name="present_address" id="present_address" rows="2"
                              placeholder="{{ __('House No, Road, Area, City') }}"
                              class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('present_address') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">{{ old('present_address', $user->present_address) }}</textarea>
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="present_address">@error('present_address'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="permanent_address" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Permanent Address') }}</label>
                    <textarea name="permanent_address" id="permanent_address" rows="2"
                              placeholder="{{ __('Village, Thana, District') }}"
                              class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('permanent_address') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">{{ old('permanent_address', $user->permanent_address) }}</textarea>
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="permanent_address">@error('permanent_address'){{ $message }}@enderror</span>
                </div>
            </div>
        </div>

        <!-- TAB 3: EDUCATION & INCOME -->
        <div class="profile-panel hidden bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" id="panel-education">
            <div class="px-4 sm:px-5 py-3 border-b border-slate-100 bg-slate-50 flex flex-wrap justify-between items-center gap-2">
                <span class="text-[11px] font-semibold uppercase text-slate-900 tracking-widest">{{ __('Education, Occupation & Income') }}</span>
                <button type="submit" data-submit-tab="education"
                        class="px-4 sm:px-5 py-1.5 bg-gov-green hover:bg-gov-light text-white text-[11px] font-bold rounded-lg transition-colors shadow-sm">
                    {{ __('Save Profile') }}
                </button>
            </div>
            <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label for="edu_qualification" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Educational Qualification') }}</label>
                    <input type="text" name="edu_qualification" id="edu_qualification" value="{{ old('edu_qualification', $user->edu_qualification) }}"
                           placeholder="{{ __('e.g. HSC, Bachelor\'s, MBA') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('edu_qualification') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="edu_qualification">@error('edu_qualification'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="occupation" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Occupation') }}</label>
                    <input type="text" name="occupation" id="occupation" value="{{ old('occupation', $user->occupation) }}"
                           placeholder="{{ __('e.g. Business Owner, Government Officer') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('occupation') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="occupation">@error('occupation'){{ $message }}@enderror</span>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="employer_address" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Employer / Office Address') }}</label>
                    <input type="text" name="employer_address" id="employer_address" value="{{ old('employer_address', $user->employer_address) }}"
                           placeholder="{{ __('Office/employer address') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('employer_address') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="employer_address">@error('employer_address'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="annual_income" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Annual Income (BDT)') }}</label>
                    <input type="number" name="annual_income" id="annual_income" min="0" step="1" value="{{ old('annual_income', $user->annual_income) }}"
                           placeholder="{{ __('e.g. 500000') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('annual_income') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="annual_income">@error('annual_income'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="tin_number" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('TIN Number') }}</label>
                    <input type="text" name="tin_number" id="tin_number" maxlength="12" value="{{ old('tin_number', $user->tin_number) }}"
                           placeholder="{{ __('12-digit TIN code') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('tin_number') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="tin_number">@error('tin_number'){{ $message }}@enderror</span>
                </div>
            </div>
        </div>

        <!-- TAB 4: SECURITY -->
        <div class="profile-panel hidden bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" id="panel-security">
            <div class="px-4 sm:px-5 py-3 border-b border-slate-100 bg-slate-50 flex flex-wrap justify-between items-center gap-2">
                <span class="text-[11px] font-semibold uppercase text-slate-900 tracking-widest">{{ __('Security & Password') }}</span>
                <button type="submit" data-submit-tab="security"
                        class="px-4 sm:px-5 py-1.5 bg-gov-green hover:bg-gov-light text-white text-[11px] font-bold rounded-lg transition-colors shadow-sm">
                    {{ __('Save Profile') }}
                </button>
            </div>
            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label for="current_password" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Current Password') }}</label>
                    <input type="password" name="current_password" id="current_password"
                           placeholder="{{ __('Required to change password') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('current_password') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="current_password">@error('current_password'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="password" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('New Password') }}</label>
                    <input type="password" name="password" id="password" minlength="6"
                           placeholder="{{ __('Leave blank to keep current') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('password') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="password">@error('password'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="password_confirmation" class="block text-[11px] font-semibold uppercase text-slate-900 mb-1.5">{{ __('Confirm New Password') }}</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" minlength="6"
                           placeholder="{{ __('Leave blank to keep current') }}"
                           class="w-full px-3.5 py-2.5 text-xs rounded-lg border {{ $errors->has('password_confirmation') ? 'border-rose-400' : 'border-slate-200' }} outline-none focus:ring-1 focus:ring-gov-green bg-white">
                    <span class="text-[11px] text-rose-500 font-semibold mt-0.5 block js-error" data-for="password_confirmation">@error('password_confirmation'){{ $message }}@enderror</span>
                </div>
            </div>
        </div>

    </form>
</div>
@endsection

@section('scripts')
<script>
    const isBn = {{ $isBn ? 'true' : 'false' }};
    const i18n = {
        loading: "{{ __('Loading...') }}",
        selectDistrictFirst: "{{ __('Select District First') }}",
        selectUpazila: "{{ __('Select Upazila / Thana') }}",
        failedLoadUpazilas: "{{ __('Unable to load upazilas. Please try again.') }}",
        noFileChosen: "{{ __('No file chosen') }}",
        fieldRequired: "{{ __('This field is required.') }}",
        nameEnValid: "{{ __('Full Name (English) must contain only English letters.') }}",
        nameBnValid: "{{ __('Full Name (Bengali) must contain valid Bengali characters.') }}",
        emailValid: "{{ __('Please enter a valid email address.') }}",
        phoneValid: "{{ __('The mobile number must be a valid 11-digit Bangladeshi phone number (e.g. 01712345678).') }}",
        nidValid: "{{ __('National ID (NID) must be exactly 10 or 17 digits.') }}",
        dobValid: "{{ __('Applicant must be at least 18 years old and Date of Birth cannot be in the future.') }}",
        spouseRequired: "{{ __('Spouse Name is required when Marital Status is Married.') }}",
        photoTypeInvalid: "{{ __('Profile photo must be a JPG, PNG, or WEBP image.') }}",
        photoSizeInvalid: "{{ __('Profile photo must not exceed 2MB.') }}",
        incomeNegative: "{{ __('Annual income cannot be negative.') }}",
        tinValid: "{{ __('TIN number must be a valid 12-digit numeric code.') }}",
        curPassRequired: "{{ __('Current password is required to change your password.') }}",
        newPassRequired: "{{ __('New password is required.') }}",
        passMin6: "{{ __('The password must be at least 6 characters.') }}",
        passMismatch: "{{ __('Confirm new password does not match.') }}",
        validationBanner: "{{ __('Please fix the highlighted field error(s) below before saving.') }}",
        securityBanner: "{{ __('Please fix the highlighted password error(s) below.') }}"
    };
    const MAX_DOB_DATE = "{{ now()->subYears(18)->format('Y-m-d') }}";
    const ALLOWED_PHOTO_EXTS = ['jpg', 'jpeg', 'png', 'webp'];
    const ALLOWED_PHOTO_MIMES = ['image/jpeg', 'image/png', 'image/webp'];
    const MAX_PHOTO_BYTES = 2 * 1024 * 1024;
    const EN_NAME_PATTERN = /^[A-Za-z\s.\-'\/&]+$/;
    const EN_LETTER_CHECK = /[A-Za-z]/;
    const BN_NAME_PATTERN = /^[\u0980-\u09FF\s().,:\-\/'’]+$/;
    const BN_LETTER_CHECK = /[\u0985-\u09B9\u09DC-\u09DF\u09CE]/;

    function getCurrentActiveTab() {
        const activeInput = document.getElementById('active_tab');
        return (activeInput && activeInput.value) ? activeInput.value : 'personal';
    }

    function switchTab(tabName) {
        const activeInput = document.getElementById('active_tab');
        if (activeInput) {
            activeInput.value = tabName;
        }

        document.querySelectorAll('.profile-panel').forEach(p => p.classList.add('hidden'));

        const panel = document.getElementById(`panel-${tabName}`);
        if (panel) panel.classList.remove('hidden');

        document.querySelectorAll('.profile-tab').forEach(btn => {
            const isActive = btn.dataset.tab === tabName;
            btn.className = isActive
                ? 'profile-tab flex items-center space-x-1.5 px-3.5 py-2 rounded-lg text-[11px] font-semibold uppercase transition-all focus:outline-none bg-gov-green text-white shadow-sm'
                : 'profile-tab flex items-center space-x-1.5 px-3.5 py-2 rounded-lg text-[11px] font-semibold uppercase transition-all focus:outline-none text-slate-500 hover:bg-slate-50';
        });

        checkAndHideIncompleteError(tabName);
    }

    document.getElementById('district_id')?.addEventListener('change', function () {
        loadUpazilas(this.value);
    });

    function loadUpazilas(districtId, selectedUpazilaId = null) {
        const sel = document.getElementById('upazila_id');
        if (!sel) return;
        sel.innerHTML = `<option value="">${i18n.loading}</option>`;
        sel.disabled = true;

        if (!districtId) { sel.innerHTML = `<option value="">${i18n.selectDistrictFirst}</option>`; return; }

        fetch(`/api/districts/${districtId}/upazilas`)
            .then(r => {
                if (!r.ok) {
                    throw new Error(`HTTP ${r.status}`);
                }
                return r.json();
            })
            .then(data => {
                sel.innerHTML = `<option value="">${i18n.selectUpazila}</option>`;
                data.forEach(u => {
                    const sel2 = selectedUpazilaId && parseInt(u.id) === parseInt(selectedUpazilaId) ? 'selected' : '';
                    const upzName = (isBn && u.bn_name) ? u.bn_name : u.name;
                    sel.innerHTML += `<option value="${u.id}" ${sel2}>${upzName}</option>`;
                });
                sel.disabled = false;
            })
            .catch(() => {
                sel.innerHTML = `<option value="">${i18n.failedLoadUpazilas}</option>`;
                sel.disabled = false;
            });
    }

    function validateProfilePhotoFile(file) {
        if (!file) return null;
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const validExt = ALLOWED_PHOTO_EXTS.includes(ext);
        const validMime = !file.type || ALLOWED_PHOTO_MIMES.includes(file.type.toLowerCase());
        if (!validExt || !validMime) {
            return i18n.photoTypeInvalid;
        }
        if (file.size > MAX_PHOTO_BYTES) {
            return i18n.photoSizeInvalid;
        }
        return null;
    }

    function showIncompleteError(tabName = null) {
        const box = document.getElementById('profile-incomplete-error');
        const txt = document.getElementById('profile-incomplete-error-text');
        const currentTab = tabName || getCurrentActiveTab();
        if (txt) {
            txt.textContent = currentTab === 'security' ? i18n.securityBanner : i18n.validationBanner;
        }
        if (box) box.classList.remove('hidden');
    }

    function hideIncompleteError() {
        const box = document.getElementById('profile-incomplete-error');
        if (box) box.classList.add('hidden');
    }

    function checkAndHideIncompleteError(targetTab = null) {
        const tabName = targetTab || getCurrentActiveTab();
        const panel = document.getElementById(`panel-${tabName}`);
        if (!panel) return;

        const invalidInputs = panel.querySelectorAll('.border-rose-400');
        const activeErrorSpans = Array.from(panel.querySelectorAll('.js-error')).filter(s => s.textContent.trim() !== '');

        if (invalidInputs.length > 0 || activeErrorSpans.length > 0) {
            showIncompleteError();
        } else {
            hideIncompleteError();
        }
    }

    function validateTab(tabName) {
        let isValid = true;
        let firstInvalidEl = null;

        const panel = document.getElementById(`panel-${tabName}`);
        if (!panel) return true;

        panel.querySelectorAll('input, select, textarea').forEach(el => {
            el.classList.remove('border-rose-400');
            const errorSpan = panel.querySelector(`.js-error[data-for="${el.name}"]`);
            if (errorSpan) errorSpan.textContent = '';
        });

        if (tabName === 'personal') {
            const requiredFields = panel.querySelectorAll('[required]');
            requiredFields.forEach(el => {
                const filled = el.value !== null && el.value.trim() !== '';
                const errorSpan = panel.querySelector(`.js-error[data-for="${el.name}"]`);

                if (!filled) {
                    isValid = false;
                    el.classList.add('border-rose-400');
                    if (errorSpan) errorSpan.textContent = el.dataset.requiredMessage || i18n.fieldRequired;
                    if (!firstInvalidEl) firstInvalidEl = el;
                }
            });

            const photoInput = document.getElementById('profile_photo');
            if (photoInput && photoInput.files && photoInput.files[0]) {
                const photoErr = validateProfilePhotoFile(photoInput.files[0]);
                if (photoErr) {
                    isValid = false;
                    photoInput.classList.add('border-rose-400');
                    const errorSpan = panel.querySelector('.js-error[data-for="profile_photo"]');
                    if (errorSpan) errorSpan.textContent = photoErr;
                    if (!firstInvalidEl) firstInvalidEl = photoInput;
                }
            }

            const nameInput = document.getElementById('name');
            if (nameInput && nameInput.value.trim() !== '') {
                const v = nameInput.value.trim();
                if (!EN_NAME_PATTERN.test(v) || !EN_LETTER_CHECK.test(v)) {
                    isValid = false;
                    nameInput.classList.add('border-rose-400');
                    const errorSpan = panel.querySelector('.js-error[data-for="name"]');
                    if (errorSpan) errorSpan.textContent = i18n.nameEnValid;
                    if (!firstInvalidEl) firstInvalidEl = nameInput;
                }
            }

            const nameBnInput = document.getElementById('name_bn');
            if (nameBnInput && nameBnInput.value.trim() !== '') {
                const v = nameBnInput.value.trim();
                if (!BN_NAME_PATTERN.test(v) || !BN_LETTER_CHECK.test(v)) {
                    isValid = false;
                    nameBnInput.classList.add('border-rose-400');
                    const errorSpan = panel.querySelector('.js-error[data-for="name_bn"]');
                    if (errorSpan) errorSpan.textContent = i18n.nameBnValid;
                    if (!firstInvalidEl) firstInvalidEl = nameBnInput;
                }
            }

            const emailInput = document.getElementById('email');
            if (emailInput && emailInput.value.trim() !== '') {
                const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailPattern.test(emailInput.value.trim())) {
                    isValid = false;
                    emailInput.classList.add('border-rose-400');
                    const errorSpan = panel.querySelector('.js-error[data-for="email"]');
                    if (errorSpan) errorSpan.textContent = i18n.emailValid;
                    if (!firstInvalidEl) firstInvalidEl = emailInput;
                }
            }

            const phoneInput = document.getElementById('phone');
            if (phoneInput && phoneInput.value.trim() !== '') {
                const phonePattern = /^01[3-9]\d{8}$/;
                if (!phonePattern.test(phoneInput.value.trim())) {
                    isValid = false;
                    phoneInput.classList.add('border-rose-400');
                    const errorSpan = panel.querySelector('.js-error[data-for="phone"]');
                    if (errorSpan) errorSpan.textContent = i18n.phoneValid;
                    if (!firstInvalidEl) firstInvalidEl = phoneInput;
                }
            }

            const nidInput = document.getElementById('nid');
            if (nidInput && nidInput.value.trim() !== '') {
                const nidPattern = /^(\d{10}|\d{17})$/;
                if (!nidPattern.test(nidInput.value.trim())) {
                    isValid = false;
                    nidInput.classList.add('border-rose-400');
                    const errorSpan = panel.querySelector('.js-error[data-for="nid"]');
                    if (errorSpan) errorSpan.textContent = i18n.nidValid;
                    if (!firstInvalidEl) firstInvalidEl = nidInput;
                }
            }

            const dobInput = document.getElementById('dob');
            if (dobInput && dobInput.value.trim() !== '') {
                if (dobInput.value > MAX_DOB_DATE || dobInput.value < '1900-01-01') {
                    isValid = false;
                    dobInput.classList.add('border-rose-400');
                    const errorSpan = panel.querySelector('.js-error[data-for="dob"]');
                    if (errorSpan) errorSpan.textContent = i18n.dobValid;
                    if (!firstInvalidEl) firstInvalidEl = dobInput;
                }
            }

            const maritalSelect = document.getElementById('marital_status');
            const spouseInput = document.getElementById('spouse_name');
            if (maritalSelect && maritalSelect.value === 'Married' && spouseInput && spouseInput.value.trim() === '') {
                isValid = false;
                spouseInput.classList.add('border-rose-400');
                const errorSpan = panel.querySelector('.js-error[data-for="spouse_name"]');
                if (errorSpan) errorSpan.textContent = i18n.spouseRequired;
                if (!firstInvalidEl) firstInvalidEl = spouseInput;
            }
        } else if (tabName === 'address' || tabName === 'education') {
            const requiredFields = panel.querySelectorAll('[required]');
            requiredFields.forEach(el => {
                const filled = el.value !== null && el.value.trim() !== '';
                const errorSpan = panel.querySelector(`.js-error[data-for="${el.name}"]`);

                if (!filled) {
                    isValid = false;
                    el.classList.add('border-rose-400');
                    if (errorSpan) errorSpan.textContent = el.dataset.requiredMessage || i18n.fieldRequired;
                    if (!firstInvalidEl) firstInvalidEl = el;
                }
            });

            if (tabName === 'education') {
                const incomeInput = document.getElementById('annual_income');
                if (incomeInput && incomeInput.value.trim() !== '') {
                    const num = Number(incomeInput.value);
                    if (Number.isNaN(num) || num < 0) {
                        isValid = false;
                        incomeInput.classList.add('border-rose-400');
                        const errorSpan = panel.querySelector('.js-error[data-for="annual_income"]');
                        if (errorSpan) errorSpan.textContent = i18n.incomeNegative;
                        if (!firstInvalidEl) firstInvalidEl = incomeInput;
                    }
                }

                const tinInput = document.getElementById('tin_number');
                if (tinInput && tinInput.value.trim() !== '') {
                    if (!/^\d{12}$/.test(tinInput.value.trim())) {
                        isValid = false;
                        tinInput.classList.add('border-rose-400');
                        const errorSpan = panel.querySelector('.js-error[data-for="tin_number"]');
                        if (errorSpan) errorSpan.textContent = i18n.tinValid;
                        if (!firstInvalidEl) firstInvalidEl = tinInput;
                    }
                }
            }
        } else if (tabName === 'security') {
            const currentPass = document.getElementById('current_password');
            const newPass = document.getElementById('password');
            const confirmPass = document.getElementById('password_confirmation');

            const curVal = currentPass ? currentPass.value : '';
            const newVal = newPass ? newPass.value : '';
            const confVal = confirmPass ? confirmPass.value : '';

            if (curVal === '') {
                isValid = false;
                if (currentPass) currentPass.classList.add('border-rose-400');
                const errorSpan = panel.querySelector('.js-error[data-for="current_password"]');
                if (errorSpan) errorSpan.textContent = i18n.curPassRequired;
                if (!firstInvalidEl) firstInvalidEl = currentPass;
            }

            if (newVal === '') {
                isValid = false;
                if (newPass) newPass.classList.add('border-rose-400');
                const errorSpan = panel.querySelector('.js-error[data-for="password"]');
                if (errorSpan) errorSpan.textContent = i18n.newPassRequired;
                if (!firstInvalidEl) firstInvalidEl = newPass;
            } else if (newVal.length < 6) {
                isValid = false;
                if (newPass) newPass.classList.add('border-rose-400');
                const errorSpan = panel.querySelector('.js-error[data-for="password"]');
                if (errorSpan) errorSpan.textContent = i18n.passMin6;
                if (!firstInvalidEl) firstInvalidEl = newPass;
            }

            if (newVal !== '' && confVal !== newVal) {
                isValid = false;
                if (confirmPass) confirmPass.classList.add('border-rose-400');
                const errorSpan = panel.querySelector('.js-error[data-for="password_confirmation"]');
                if (errorSpan) errorSpan.textContent = i18n.passMismatch;
                if (!firstInvalidEl) firstInvalidEl = confirmPass || newPass;
            }
        }

        if (!isValid) {
            showIncompleteError(tabName);
            if (firstInvalidEl) {
                firstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        } else {
            hideIncompleteError();
        }

        return isValid;
    }

    window.addEventListener('DOMContentLoaded', () => {
        const dist = document.getElementById('district_id');
        if (dist && dist.value) {
            loadUpazilas(dist.value, "{{ $user->upazila_id }}");
        }

        let initialTab = "{{ old('active_tab', session('active_tab', '')) }}";
        if (!initialTab) {
            @if($errors->hasAny(['current_password', 'password', 'password_confirmation']))
                initialTab = 'security';
            @elseif($errors->hasAny(['district_id', 'upazila_id', 'present_address', 'permanent_address']))
                initialTab = 'address';
            @elseif($errors->hasAny(['edu_qualification', 'occupation', 'employer_address', 'annual_income', 'tin_number']))
                initialTab = 'education';
            @else
                initialTab = 'personal';
            @endif
        }

        switchTab(initialTab);

        document.getElementById('marital_status')?.addEventListener('change', function () {
            const star = document.getElementById('spouse-required-star');
            if (star) {
                star.classList.toggle('hidden', this.value !== 'Married');
            }
        });

        document.getElementById('profile_photo')?.addEventListener('change', function () {
            const file = this.files && this.files[0];
            const filenameEl = document.getElementById('profile-photo-filename');
            const errorSpan = document.querySelector('.js-error[data-for="profile_photo"]');
            if (filenameEl) {
                filenameEl.textContent = file ? file.name : i18n.noFileChosen;
            }
            if (file) {
                const photoErr = validateProfilePhotoFile(file);
                if (photoErr) {
                    this.classList.add('border-rose-400');
                    if (errorSpan) errorSpan.textContent = photoErr;
                    showIncompleteError('personal');
                    return;
                }
                this.classList.remove('border-rose-400');
                if (errorSpan) errorSpan.textContent = '';
                checkAndHideIncompleteError('personal');
                const reader = new FileReader();
                reader.onload = function (e) {
                    const img = document.getElementById('profile-photo-preview');
                    const initials = document.getElementById('profile-photo-initials');
                    if (img) {
                        img.src = e.target.result;
                        img.classList.remove('hidden');
                    }
                    if (initials) {
                        initials.classList.add('hidden');
                    }
                };
                reader.readAsDataURL(file);
            }
        });

        document.querySelectorAll('#profile-form input:not([type="file"]), #profile-form select, #profile-form textarea').forEach(el => {
            const clearError = function () {
                if (el.classList.contains('border-rose-400')) {
                    el.classList.remove('border-rose-400');
                }
                const errorSpan = document.querySelector(`.js-error[data-for="${el.name}"]`);
                if (errorSpan) errorSpan.textContent = '';
                checkAndHideIncompleteError();
            };
            el.addEventListener('input', clearError);
            el.addEventListener('change', clearError);
        });

        document.querySelectorAll('#profile-form button[type="submit"]').forEach(btn => {
            btn.addEventListener('click', function () {
                const submitTab = this.dataset.submitTab || getCurrentActiveTab();
                const activeInput = document.getElementById('active_tab');
                if (activeInput) activeInput.value = submitTab;
            });
        });

        const form = document.getElementById('profile-form');
        form?.addEventListener('submit', function (e) {
            const currentTab = getCurrentActiveTab();
            if (!validateTab(currentTab)) {
                e.preventDefault();
            }
        });
    });
</script>
@endsection
