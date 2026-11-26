@extends('layouts.dashboard')

@section('title', ($isEdit ? __('dashboard.edit') : __('beneficiaries.appeal.add')) . ' — ' . $family->head_name)

@php
  $card = 'rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] lg:p-6';
  $cardTitle = 'mb-4 border-b border-gray-100 pb-3 text-base font-semibold text-gray-900 dark:border-gray-800 dark:text-white';
  $inputClass = 'h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-theme-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
  $labelClass = 'mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400';
  $value = function (string $field) use ($appeal) {
      $current = $appeal->{$field};

      if ($current instanceof \Illuminate\Support\Carbon) {
          $current = $current->toDateString();
      }

      return old($field, $current);
  };
  $selectedNeeds = old('needs', $appeal->selectedNeeds());
  $selectedNeeds = is_array($selectedNeeds) ? $selectedNeeds : [];
  $status = (string) $value('status');
@endphp

@section('content')
<div class="space-y-6">
  <div>
    <a href="{{ route('dashboard.beneficiaries.show', $family) }}" class="text-theme-xs text-gray-500 hover:text-brand-500">{{ $family->head_name }}</a>
    <h1 class="mt-1 text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ $isEdit ? __('beneficiaries.appeal.edit') : __('beneficiaries.appeal.add') }}</h1>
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

  <form method="POST" action="{{ $isEdit ? route('dashboard.beneficiaries.appeals.update', [$family, $appeal]) : route('dashboard.beneficiaries.appeals.store', $family) }}" class="space-y-6">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <section class="{{ $card }}">
      <h2 class="{{ $cardTitle }}">{{ __('beneficiaries.appeal.heading') }}</h2>
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
          <label for="appealed_on" class="{{ $labelClass }}">{{ __('beneficiaries.appeal.date') }} <span class="text-error-500">*</span></label>
          <input type="date" id="appealed_on" name="appealed_on" value="{{ $value('appealed_on') }}" required class="{{ $inputClass }}">
        </div>
        <div>
          <label for="status" class="{{ $labelClass }}">{{ __('beneficiaries.appeal.status') }} <span class="text-error-500">*</span></label>
          <select id="status" name="status" required class="{{ $inputClass }}">
            @foreach (\App\Models\BeneficiaryAppeal::STATUSES as $option)
              <option value="{{ $option }}" @selected($status === $option)>{{ __('beneficiaries.appeal.status.'.$option) }}</option>
            @endforeach
          </select>
        </div>
      </div>
    </section>

    <section class="{{ $card }}">
      <h2 class="{{ $cardTitle }}">{{ __('beneficiaries.appeal.need') }} <span class="text-error-500">*</span></h2>
      <p class="mb-4 text-theme-xs text-gray-500 dark:text-gray-400">{{ __('beneficiaries.appeal.needs_hint') }}</p>
      <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach (\App\Models\BeneficiaryAppeal::NEEDS as $need)
          <label class="block cursor-pointer">
            <input type="checkbox" name="needs[]" value="{{ $need }}" @checked(in_array($need, $selectedNeeds, true)) class="peer sr-only">
            <span class="flex h-11 w-full items-center justify-center rounded-lg border border-gray-200 bg-gray-50 px-3 text-center text-theme-sm font-medium text-gray-700 peer-checked:border-brand-500 peer-checked:bg-brand-500 peer-checked:text-white peer-focus-visible:ring-3 peer-focus-visible:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:peer-checked:border-brand-500 dark:peer-checked:bg-brand-500 dark:peer-checked:text-white">{{ __('beneficiaries.appeal.need.'.$need) }}</span>
          </label>
        @endforeach
      </div>
    </section>

    <section class="{{ $card }}" data-appeal-panel="disbursed" @if ($status !== \App\Models\BeneficiaryAppeal::STATUS_DISBURSED) hidden @endif>
      <h2 class="{{ $cardTitle }}">{{ __('beneficiaries.appeal.disbursement') }}</h2>
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
          <label for="disbursement" class="{{ $labelClass }}">{{ __('beneficiaries.appeal.disbursement') }}</label>
          <input type="text" id="disbursement" name="disbursement" value="{{ $value('disbursement') }}" maxlength="255" class="{{ $inputClass }}">
        </div>
        <div>
          <label for="disbursed_on" class="{{ $labelClass }}">{{ __('beneficiaries.appeal.disbursed_on') }}</label>
          <input type="date" id="disbursed_on" name="disbursed_on" value="{{ $value('disbursed_on') }}" class="{{ $inputClass }}">
        </div>
      </div>
    </section>

    <section class="{{ $card }}" data-appeal-panel="rejected" @if ($status !== \App\Models\BeneficiaryAppeal::STATUS_REJECTED) hidden @endif>
      <h2 class="{{ $cardTitle }}">{{ __('beneficiaries.appeal.rejection_reason') }}</h2>
      <label for="rejection_reason" class="{{ $labelClass }}">{{ __('beneficiaries.appeal.rejection_reason') }}</label>
      <textarea id="rejection_reason" name="rejection_reason" rows="3" maxlength="2000" class="{{ $inputClass }} h-auto">{{ $value('rejection_reason') }}</textarea>
    </section>

    <div class="flex flex-wrap gap-2">
      <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('dashboard.save') }}</button>
      <a href="{{ route('dashboard.beneficiaries.show', $family) }}" class="inline-flex h-11 items-center rounded-lg border border-gray-300 bg-white px-5 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('dashboard.cancel') }}</a>
    </div>
  </form>
</div>
<script>
  (function () {
    var status = document.getElementById('status');
    if (!status) return;
    var sync = function () {
      document.querySelectorAll('[data-appeal-panel]').forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-appeal-panel') !== status.value;
      });
    };
    status.addEventListener('change', sync);
    sync();
  })();
</script>
@endsection
