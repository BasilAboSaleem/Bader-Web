@extends('layouts.dashboard')

@section('title', __('beneficiary_reports.title') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('beneficiary_reports.title') }}</h1>
    <p class="mt-1 max-w-3xl text-theme-sm text-gray-500 dark:text-gray-400">{{ __('beneficiary_reports.intro') }}</p>
  </div>

  <form method="GET" action="{{ route('dashboard.beneficiary-reports.index') }}" class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
    <label for="need" class="mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400">{{ __('beneficiary_reports.need') }}</label>
    <div class="flex flex-wrap items-center gap-3">
      <select id="need" name="need" class="h-11 min-w-56 rounded-lg border border-gray-300 bg-transparent px-4 text-theme-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
        @foreach ($needs as $option)
          <option value="{{ $option }}" @selected($option === $need)>{{ __('beneficiaries.appeal.need.'.$option) }}</option>
        @endforeach
      </select>
      <button type="submit" class="inline-flex h-11 items-center rounded-lg border border-gray-300 px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">{{ __('beneficiary_reports.show') }}</button>
    </div>
    <p class="mt-4 text-theme-sm font-medium text-gray-800 dark:text-white/90">{{ __('beneficiary_reports.count', ['count' => $count]) }}</p>
    <div class="mt-4 flex flex-wrap gap-2">
      <a href="{{ route('dashboard.beneficiary-reports.summary', ['need' => $need]) }}" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-4 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiary_reports.summary') }}</a>
      <a href="{{ route('dashboard.beneficiary-reports.detail', ['need' => $need]) }}" class="inline-flex h-11 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('beneficiary_reports.detail') }}</a>
    </div>
  </form>
</div>
@endsection
