@extends('layouts.dashboard')

@section('title', ($isEdit ? __('dashboard.edit') : __('beneficiaries.add')) . ' — ' . __('dashboard.module.beneficiaries'))

@php
  $inputClass = 'h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-theme-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
  $labelClass = 'mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400';
  $value = fn (string $field) => old($field, $family->{$field});
@endphp

@section('content')
<div class="space-y-6">
  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ $isEdit ? __('dashboard.edit') : __('beneficiaries.add') }}</h1>
    <a href="{{ route('dashboard.beneficiaries.index') }}" class="mt-1 inline-block text-theme-xs text-gray-500 hover:text-brand-500">{{ __('dashboard.module.beneficiaries') }}</a>
  </div>

  @if ($errors->any())
    <div class="rounded-xl border border-error-500/20 bg-error-50 p-4 text-theme-sm text-error-700 dark:bg-error-500/10 dark:text-error-400">
      <ul class="list-disc space-y-1 ps-5">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ $isEdit ? route('dashboard.beneficiaries.update', $family) : route('dashboard.beneficiaries.store') }}" class="space-y-6">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="grid grid-cols-1 gap-5 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] md:grid-cols-2 lg:p-6">
      <div>
        <label for="head_name" class="{{ $labelClass }}">{{ __('beneficiaries.head_name') }} <span class="text-error-500">*</span></label>
        <input type="text" id="head_name" name="head_name" value="{{ $value('head_name') }}" required maxlength="255" class="{{ $inputClass }}">
      </div>
      <div>
        <label for="national_id" class="{{ $labelClass }}">{{ __('beneficiaries.national_id') }} <span class="text-error-500">*</span></label>
        <input type="text" id="national_id" name="national_id" value="{{ $value('national_id') }}" required maxlength="20" inputmode="numeric" dir="ltr" class="{{ $inputClass }}">
      </div>
      <div>
        <label for="wife_name" class="{{ $labelClass }}">{{ __('beneficiaries.wife_name') }}</label>
        <input type="text" id="wife_name" name="wife_name" value="{{ $value('wife_name') }}" maxlength="255" class="{{ $inputClass }}">
      </div>
      <div>
        <label for="wife_national_id" class="{{ $labelClass }}">{{ __('beneficiaries.wife_national_id') }}</label>
        <input type="text" id="wife_national_id" name="wife_national_id" value="{{ $value('wife_national_id') }}" maxlength="20" inputmode="numeric" dir="ltr" class="{{ $inputClass }}">
      </div>
      <div>
        <label for="family_type" class="{{ $labelClass }}">{{ __('beneficiaries.family_type') }}</label>
        <select id="family_type" name="family_type" class="{{ $inputClass }}">
          <option value="">{{ __('beneficiaries.optional') }}</option>
          @foreach (\App\Models\BeneficiaryFamily::FAMILY_TYPES as $type)
            <option value="{{ $type }}" @selected($value('family_type') === $type)>{{ __('beneficiaries.family_type.'.$type) }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label for="family_size" class="{{ $labelClass }}">{{ __('beneficiaries.family_size') }}</label>
        <input type="number" id="family_size" name="family_size" value="{{ $value('family_size') }}" min="1" max="50" class="{{ $inputClass }}">
      </div>
      <div>
        <label for="phone" class="{{ $labelClass }}">{{ __('beneficiaries.phone') }}</label>
        <input type="text" id="phone" name="phone" value="{{ $value('phone') }}" maxlength="30" dir="ltr" class="{{ $inputClass }}">
      </div>
      <div>
        <label for="residence_status" class="{{ $labelClass }}">{{ __('beneficiaries.residence_status') }}</label>
        <select id="residence_status" name="residence_status" class="{{ $inputClass }}">
          <option value="">{{ __('beneficiaries.optional') }}</option>
          @foreach (\App\Models\BeneficiaryFamily::RESIDENCE_STATUSES as $status)
            <option value="{{ $status }}" @selected($value('residence_status') === $status)>{{ __('beneficiaries.residence_status.'.$status) }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label for="area" class="{{ $labelClass }}">{{ __('beneficiaries.area') }}</label>
        <select id="area" name="area" class="{{ $inputClass }}">
          <option value="">{{ __('beneficiaries.optional') }}</option>
          @foreach (\App\Models\BeneficiaryFamily::AREA_GROUPS as $governorate => $areas)
            <optgroup label="{{ __('beneficiaries.governorate.'.$governorate) }}">
              @foreach ($areas as $area)
                <option value="{{ $area }}" @selected($value('area') === $area)>{{ __('beneficiaries.area.'.$area) }}</option>
              @endforeach
            </optgroup>
          @endforeach
        </select>
      </div>
      <div>
        <label for="shelter" class="{{ $labelClass }}">{{ __('beneficiaries.shelter') }}</label>
        <input type="text" id="shelter" name="shelter" value="{{ $value('shelter') }}" maxlength="255" class="{{ $inputClass }}">
      </div>
      <div>
        <label for="displacement_type" class="{{ $labelClass }}">{{ __('beneficiaries.displacement_type') }}</label>
        <select id="displacement_type" name="displacement_type" class="{{ $inputClass }}">
          <option value="">{{ __('beneficiaries.optional') }}</option>
          @foreach (\App\Models\BeneficiaryFamily::DISPLACEMENT_TYPES as $type)
            <option value="{{ $type }}" @selected($value('displacement_type') === $type)>{{ __('beneficiaries.displacement_type.'.$type) }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label for="original_residence" class="{{ $labelClass }}">{{ __('beneficiaries.original_residence') }}</label>
        <select id="original_residence" name="original_residence" class="{{ $inputClass }}">
          <option value="">{{ __('beneficiaries.optional') }}</option>
          @foreach (\App\Models\BeneficiaryFamily::AREA_GROUPS as $governorate => $areas)
            <optgroup label="{{ __('beneficiaries.governorate.'.$governorate) }}">
              @foreach ($areas as $origin)
                <option value="{{ $origin }}" @selected($value('original_residence') === $origin)>{{ __('beneficiaries.area.'.$origin) }}</option>
              @endforeach
            </optgroup>
          @endforeach
        </select>
      </div>
    </div>

    <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('dashboard.save') }}</button>
  </form>
</div>
@endsection
