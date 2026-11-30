@extends('layouts.dashboard')

@section('title', $group->name . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ $group->name }}</h1>
      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('sponsors.report.cases_count', ['count' => $assigned->count()]) }}</p>
    </div>
    <a href="{{ route('dashboard.reports.finance.groups.index') }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">{{ __('sponsors.report.groups') }}</a>
  </div>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  @if (session('assignment_refusals'))
    <div class="rounded-xl border border-error-200 p-4 text-theme-sm font-medium text-error-600">
      <p>{{ __('sponsors.report.group_refused_title') }}</p>
      <ul class="mt-2 space-y-1">
        @foreach (session('assignment_refusals') as $refusal)
          <li>{{ $refusal }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @error('orphan_family_id')
    <div class="rounded-xl border border-error-200 p-4 text-theme-sm font-medium text-error-600">{{ $message }}</div>
  @enderror

  <form action="{{ route('dashboard.reports.finance.groups.update', $group) }}" method="POST" class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
    @csrf
    @method('PUT')
    <label class="block">
      <span class="mb-1 block text-theme-xs text-gray-500">{{ __('sponsors.report.group_name') }}</span>
      <input type="text" name="name" value="{{ old('name', $group->name) }}" required maxlength="120" class="h-11 rounded-lg border border-gray-300 bg-transparent px-3 dark:border-gray-700 dark:bg-gray-900">
    </label>
    <button type="submit" class="h-11 rounded-lg bg-gray-900 px-4 text-theme-sm font-medium text-white dark:bg-white dark:text-gray-900">{{ __('sponsors.report.group_rename') }}</button>
  </form>

  <form action="{{ route('dashboard.reports.finance.groups.families.attach-many', $group) }}" method="POST" class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
    @csrf
    <label class="block">
      <span class="mb-1 block text-theme-xs text-gray-500">{{ __('sponsors.report.group_bulk') }}</span>
      <span class="mb-2 block text-theme-xs text-gray-500">{{ __('sponsors.report.group_bulk_hint') }}</span>
      <textarea name="national_ids" required class="rounded-lg border border-gray-300 bg-transparent px-3 py-2 dark:border-gray-700 dark:bg-gray-900" style="width:100%;min-height:9rem">{{ old('national_ids') }}</textarea>
    </label>
    @error('national_ids')
      <p class="mt-2 text-theme-sm font-medium text-error-600">{{ $message }}</p>
    @enderror
    <button type="submit" class="mt-3 h-11 rounded-lg bg-gray-900 px-4 text-theme-sm font-medium text-white dark:bg-white dark:text-gray-900">{{ __('sponsors.report.group_bulk_submit') }}</button>
  </form>

  <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
    <label class="block">
      <span class="mb-1 block text-theme-xs text-gray-500">{{ __('sponsors.report.group_search') }}</span>
      <input type="text" name="q" value="{{ $search }}" class="h-11 rounded-lg border border-gray-300 bg-transparent px-3 dark:border-gray-700 dark:bg-gray-900">
    </label>
    <button type="submit" class="h-11 rounded-lg bg-gray-900 px-4 text-theme-sm font-medium text-white dark:bg-white dark:text-gray-900">{{ __('sponsors.report.group_search_button') }}</button>
  </form>

  @if ($search !== '')
    <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
      @forelse ($matches as $family)
        <form action="{{ route('dashboard.reports.finance.groups.families.attach', $group) }}" method="POST" class="flex flex-wrap items-center justify-between gap-3 py-2">
          @csrf
          <input type="hidden" name="orphan_family_id" value="{{ $family->id }}">
          <span class="text-theme-sm text-gray-700 dark:text-gray-300">{{ $family->display_name }}</span>
          <button type="submit" class="text-theme-xs font-medium text-brand-600 hover:underline">{{ __('sponsors.report.group_assign') }}</button>
        </form>
      @empty
        <p class="text-theme-sm text-gray-500">{{ __('sponsors.report.group_no_matches') }}</p>
      @endforelse
    </div>
  @endif

  <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 class="text-theme-sm font-semibold text-gray-900 dark:text-white">{{ __('sponsors.report.group_cases') }}</h2>
      @unless ($assigned->isEmpty())
        <form action="{{ route('dashboard.reports.finance.groups.families.detach-all', $group) }}" method="POST" onsubmit="return confirm('{{ __('sponsors.report.group_confirm_remove_all') }}')">
          @csrf
          @method('DELETE')
          <button type="submit" class="inline-flex h-10 items-center rounded-lg border border-error-200 px-4 text-theme-sm font-medium text-error-600 hover:bg-error-50">{{ __('sponsors.report.group_remove_all') }}</button>
        </form>
      @endunless
    </div>
    @if ($assigned->isEmpty())
      <p class="mt-3 text-theme-sm text-gray-500">{{ __('sponsors.report.group_empty') }}</p>
    @else
      <ul class="mt-3 divide-y divide-gray-100 dark:divide-gray-800">
        @foreach ($assigned as $family)
          <li class="flex flex-wrap items-center justify-between gap-3 py-2 text-theme-sm">
            <span>{{ $family->display_name }}</span>
            <form action="{{ route('dashboard.reports.finance.groups.families.detach', [$group, $family]) }}" method="POST">
              @csrf
              @method('DELETE')
              <button type="submit" class="text-theme-xs font-medium text-error-600 hover:underline">{{ __('sponsors.report.group_remove') }}</button>
            </form>
          </li>
        @endforeach
      </ul>
    @endif
  </div>

  <form action="{{ route('dashboard.reports.finance.groups.destroy', $group) }}" method="POST" onsubmit="return confirm('{{ __('sponsors.report.group_confirm_delete') }}')">
    @csrf
    @method('DELETE')
    <button type="submit" class="inline-flex h-10 items-center rounded-lg border border-error-200 px-4 text-theme-sm font-medium text-error-600 hover:bg-error-50">{{ __('sponsors.report.group_delete') }}</button>
  </form>
</div>
@endsection
