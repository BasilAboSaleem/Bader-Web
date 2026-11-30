@extends('layouts.dashboard')

@section('title', __('sponsors.report.groups') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('sponsors.report.groups') }}</h1>
      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('sponsors.report.groups_hint') }}</p>
    </div>
    <a href="{{ route('dashboard.reports.finance') }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">{{ __('sponsors.report.group_back') }}</a>
  </div>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  <form action="{{ route('dashboard.reports.finance.groups.store') }}" method="POST" class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
    @csrf
    <label class="block">
      <span class="mb-1 block text-theme-xs text-gray-500">{{ __('sponsors.report.group_name') }}</span>
      <input type="text" name="name" value="{{ old('name') }}" required maxlength="120" class="h-11 rounded-lg border border-gray-300 bg-transparent px-3 dark:border-gray-700 dark:bg-gray-900">
    </label>
    <button type="submit" class="h-11 rounded-lg bg-gray-900 px-4 text-theme-sm font-medium text-white dark:bg-white dark:text-gray-900">{{ __('sponsors.report.group_add') }}</button>
  </form>
  @error('name')
    <p class="text-theme-sm font-medium text-error-600">{{ $message }}</p>
  @enderror

  <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <ul class="divide-y divide-gray-100 dark:divide-gray-800">
      @foreach ($groups as $group)
        <li class="flex flex-wrap items-center justify-between gap-3 p-4">
          <a href="{{ route('dashboard.reports.finance.groups.show', $group) }}" class="text-theme-sm font-semibold text-gray-900 hover:underline dark:text-white">{{ $group->name }}</a>
          <span class="text-theme-sm text-gray-500">{{ __('sponsors.report.cases_count', ['count' => $group->families_count]) }}</span>
        </li>
      @endforeach
    </ul>
  </div>
</div>
@endsection
