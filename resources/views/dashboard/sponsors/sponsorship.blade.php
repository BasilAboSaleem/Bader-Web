@extends('layouts.dashboard')

@section('title', __('sponsors.history_edit').' — '.__('brand.name'))

@php
  $inputClass = 'h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-theme-sm text-gray-800 shadow-theme-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
  $labelClass = 'mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400';
@endphp

@section('content')
<div class="space-y-6">
  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('sponsors.history_edit') }}</h1>
    <nav class="mt-1 flex flex-wrap items-center gap-1.5 text-theme-xs text-gray-500 dark:text-gray-400">
      <a href="{{ route('dashboard.sponsors.show', $sponsor) }}" class="hover:text-brand-500">{{ $sponsor->name }}</a>
      <svg class="size-3 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
      <span>{{ $sponsorship->beneficiaryName() }}</span>
    </nav>
  </div>

  <form method="POST" action="{{ route('dashboard.sponsors.sponsorships.update', [$sponsor, $sponsorship]) }}" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] lg:p-6">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div>
        <label for="monthly_amount" class="{{ $labelClass }}">{{ __('sponsors.column.monthly_amount') }} <span class="text-error-500">*</span></label>
        <input type="number" id="monthly_amount" name="monthly_amount" value="{{ old('monthly_amount', $sponsorship->monthly_amount) }}" required min="0.01" step="0.01" dir="ltr" class="{{ $inputClass }}">
        @error('monthly_amount') <p class="mt-1 text-theme-xs text-error-600">{{ $message }}</p> @enderror
      </div>
      <div>
        <label for="currency" class="{{ $labelClass }}">{{ __('sponsors.field.preferred_currency') }} <span class="text-error-500">*</span></label>
        <select id="currency" name="currency" required class="{{ $inputClass }}">
          @foreach (config('bader.sponsorship_currencies') as $currency)
            <option value="{{ $currency }}" @selected(old('currency', $sponsorship->currency) === $currency)>{{ __('sponsors.currency.'.$currency) }}</option>
          @endforeach
        </select>
        @error('currency') <p class="mt-1 text-theme-xs text-error-600">{{ $message }}</p> @enderror
      </div>
      <div>
        <label for="started_at" class="{{ $labelClass }}">{{ __('sponsors.field.started_at') }} <span class="text-error-500">*</span></label>
        <input type="date" id="started_at" name="started_at" value="{{ old('started_at', $sponsorship->started_at->toDateString()) }}" required class="{{ $inputClass }} text-end">
        @error('started_at') <p class="mt-1 text-theme-xs text-error-600">{{ $message }}</p> @enderror
      </div>
      <div>
        <label for="ended_at" class="{{ $labelClass }}">{{ __('sponsors.field.ended_at') }} <span class="text-error-500">*</span></label>
        <input type="date" id="ended_at" name="ended_at" value="{{ old('ended_at', $sponsorship->ended_at->toDateString()) }}" required class="{{ $inputClass }} text-end">
        @error('ended_at') <p class="mt-1 text-theme-xs text-error-600">{{ $message }}</p> @enderror
      </div>
      <div>
        <label for="renewal_type" class="{{ $labelClass }}">{{ __('sponsors.field.renewal_type') }} <span class="text-error-500">*</span></label>
        <select id="renewal_type" name="renewal_type" required class="{{ $inputClass }}">
          @foreach (\App\Models\Sponsorship::RENEWAL_TYPES as $type)
            <option value="{{ $type }}" @selected(old('renewal_type', $sponsorship->renewal_type) === $type)>{{ __('sponsors.renewal.'.$type) }}</option>
          @endforeach
        </select>
        @error('renewal_type') <p class="mt-1 text-theme-xs text-error-600">{{ $message }}</p> @enderror
      </div>
      <div>
        <label for="planned_ended_at" class="{{ $labelClass }}">{{ __('sponsors.field.planned_ended_at') }}</label>
        <input type="date" id="planned_ended_at" name="planned_ended_at" value="{{ old('planned_ended_at', $sponsorship->planned_ended_at?->toDateString()) }}" class="{{ $inputClass }} text-end">
        @error('planned_ended_at') <p class="mt-1 text-theme-xs text-error-600">{{ $message }}</p> @enderror
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
      <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('dashboard.save') }}</button>
      <a href="{{ route('dashboard.sponsors.show', $sponsor) }}" class="inline-flex h-11 items-center text-theme-sm text-gray-500 hover:text-brand-500">{{ __('dashboard.cancel') }}</a>
    </div>
  </form>
</div>
@endsection
