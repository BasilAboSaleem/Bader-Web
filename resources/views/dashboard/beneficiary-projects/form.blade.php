@extends('layouts.dashboard')

@section('title', ($isEdit ? __('dashboard.edit') : __('beneficiary_projects.add')) . ' — ' . __('dashboard.module.beneficiary_projects'))

@php
  $inputClass = 'h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-theme-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
  $labelClass = 'mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400';
  $value = function (string $field) use ($project) {
      $current = $project->{$field};

      if ($current instanceof \Illuminate\Support\Carbon) {
          $current = $current->toDateString();
      }

      return old($field, $current);
  };
  $selectedNeeds = old('needs', $project->selectedNeeds());
  $selectedNeeds = is_array($selectedNeeds) ? $selectedNeeds : [];
@endphp

@section('content')
<div class="space-y-6">
  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ $isEdit ? __('dashboard.edit') : __('beneficiary_projects.add') }}</h1>
    <a href="{{ route('dashboard.beneficiary-projects.index') }}" class="mt-1 inline-block text-theme-xs text-gray-500 hover:text-brand-500">{{ __('dashboard.module.beneficiary_projects') }}</a>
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

  <form method="POST" action="{{ $isEdit ? route('dashboard.beneficiary-projects.update', $project) : route('dashboard.beneficiary-projects.store') }}" class="space-y-6">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="grid grid-cols-1 gap-5 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:grid-cols-2 lg:p-6">
      <div class="sm:col-span-2">
        <label for="name" class="{{ $labelClass }}">{{ __('beneficiary_projects.name') }} <span class="text-error-500">*</span></label>
        <input type="text" id="name" name="name" value="{{ $value('name') }}" required maxlength="255" class="{{ $inputClass }}">
      </div>
      <div class="flex flex-wrap justify-start gap-5 sm:col-span-2">
        <div class="w-full sm:w-56">
          <label for="started_on" class="{{ $labelClass }}">{{ __('beneficiary_projects.started_on') }} <span class="text-error-500">*</span></label>
          <input type="date" id="started_on" name="started_on" value="{{ $value('started_on') }}" required class="{{ $inputClass }} text-end">
        </div>
        @if ($isEdit && $project->isClosed())
          <div class="w-full sm:w-56">
            <label for="ended_on" class="{{ $labelClass }}">{{ __('beneficiary_projects.ended_on') }} <span class="text-error-500">*</span></label>
            <input type="date" id="ended_on" name="ended_on" value="{{ $value('ended_on') }}" required class="{{ $inputClass }} text-end">
          </div>
        @endif
      </div>
      <div class="sm:col-span-2">
        <label for="drive_url" class="{{ $labelClass }}">{{ __('beneficiary_projects.drive_url') }} <span class="text-theme-xs font-normal text-gray-400">{{ __('beneficiaries.optional') }}</span></label>
        <input type="url" id="drive_url" name="drive_url" value="{{ $value('drive_url') }}" maxlength="500" dir="ltr" placeholder="https://drive.google.com/..." class="{{ $inputClass }}">
      </div>
      <div class="sm:col-span-2">
        <label for="note" class="{{ $labelClass }}">{{ __('beneficiary_projects.note') }} <span class="text-theme-xs font-normal text-gray-400">{{ __('beneficiaries.optional') }}</span></label>
        <textarea id="note" name="note" rows="3" maxlength="2000" class="{{ $inputClass }} h-auto">{{ $value('note') }}</textarea>
      </div>
      <div class="sm:col-span-2">
        <p class="{{ $labelClass }}">{{ __('beneficiary_projects.needs') }} <span class="text-theme-xs font-normal text-gray-400">{{ __('beneficiaries.optional') }}</span></p>
        <p class="mb-3 text-theme-xs text-gray-500 dark:text-gray-400">{{ __('beneficiary_projects.needs_hint') }}</p>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
          @foreach (\App\Models\BeneficiaryAppeal::NEEDS as $need)
            <label class="block cursor-pointer">
              <input type="checkbox" name="needs[]" value="{{ $need }}" @checked(in_array($need, $selectedNeeds, true)) class="peer sr-only">
              <span class="flex h-11 w-full items-center justify-center rounded-lg border border-gray-200 bg-gray-50 px-3 text-center text-theme-sm font-medium text-gray-700 peer-checked:border-brand-500 peer-checked:bg-brand-500 peer-checked:text-white peer-focus-visible:ring-3 peer-focus-visible:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:peer-checked:border-brand-500 dark:peer-checked:bg-brand-500 dark:peer-checked:text-white">{{ __('beneficiaries.appeal.need.'.$need) }}</span>
            </label>
          @endforeach
        </div>
      </div>
    </div>

    <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('dashboard.save') }}</button>
  </form>
</div>
@endsection
