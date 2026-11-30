@extends('layouts.dashboard')

@section('title', __('sponsors.report.finance_period') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('sponsors.report.finance_period') }}</h1>
      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('sponsors.report.finance_month_hint') }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
      @if ($canManageFinance)
        <form action="{{ route('dashboard.reports.finance.month.destroy') }}" method="POST" onsubmit="return confirm('{{ __('sponsors.report.confirm_delete_month') }}')" @if ($selectedGroup) hidden @endif>
          @csrf
          @method('DELETE')
          <input type="hidden" name="year" value="{{ $year }}">
          <input type="hidden" name="month" value="{{ $month }}">
          <button type="submit" class="inline-flex h-10 items-center rounded-lg border border-error-200 px-4 text-theme-sm font-medium text-error-600 hover:bg-error-50">{{ __('sponsors.report.delete_month') }}</button>
        </form>
      @endif
      <a href="{{ route('dashboard.reports.finance.print', array_filter(['year' => $year, 'month' => $month, 'group' => $selectedGroup?->id])) }}" target="_blank" rel="noopener"
        class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2.5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('sponsors.report.print') }}</a>
    </div>
  </div>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  @if ($canManageFinance && $exclusions->isNotEmpty())
    <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
      <h2 class="text-theme-sm font-semibold text-gray-900 dark:text-white">{{ __('sponsors.report.excluded_title') }}</h2>
      <ul class="mt-3 divide-y divide-gray-100 dark:divide-gray-800">
        @foreach ($exclusions as $exclusion)
          <li class="flex flex-wrap items-center justify-between gap-3 py-2 text-theme-sm">
            <span>{{ $exclusion->family?->isWidowFamily() ? ($exclusion->family->mother_full_name ?: $exclusion->family->display_name) : ($exclusion->family->display_name ?? '—') }}</span>
            <form action="{{ route('dashboard.reports.finance.exclusions.destroy', $exclusion) }}" method="POST">
              @csrf
              @method('DELETE')
              @if ($selectedGroup)
                <input type="hidden" name="group" value="{{ $selectedGroup->id }}">
              @endif
              <button type="submit" class="text-theme-xs font-medium text-brand-600 hover:underline">{{ __('sponsors.report.restore') }}</button>
            </form>
          </li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
    <label class="block">
      <span class="mb-1 block text-theme-xs text-gray-500">{{ __('sponsors.disbursements.year') }}</span>
      <input type="number" name="year" value="{{ $year }}" min="2000" max="2100" class="h-11 w-28 rounded-lg border border-gray-300 bg-transparent px-3 dark:border-gray-700 dark:bg-gray-900">
    </label>
    <label class="block">
      <span class="mb-1 block text-theme-xs text-gray-500">{{ __('sponsors.disbursements.month') }}</span>
      <select name="month" class="h-11 rounded-lg border border-gray-300 bg-transparent px-3 dark:border-gray-700 dark:bg-gray-900">
        @for ($m = 1; $m <= 12; $m++)
          <option value="{{ $m }}" @selected($month === $m)>{{ $m }}</option>
        @endfor
      </select>
    </label>
    <label class="block">
      <span class="mb-1 block text-theme-xs text-gray-500">{{ __('sponsors.report.group') }}</span>
      <select name="group" class="h-11 rounded-lg border border-gray-300 bg-transparent px-3 dark:border-gray-700 dark:bg-gray-900">
        <option value="">{{ __('sponsors.report.group_all') }}</option>
        @foreach ($groups as $group)
          <option value="{{ $group->id }}" @selected($selectedGroup?->id === $group->id)>{{ $group->name }}</option>
        @endforeach
      </select>
    </label>
    <button type="submit" class="h-11 rounded-lg bg-gray-900 px-4 text-theme-sm font-medium text-white dark:bg-white dark:text-gray-900">{{ __('dashboard.filter') }}</button>
    @if ($canManageFinance)
      <a href="{{ route('dashboard.reports.finance.groups.index') }}" class="inline-flex h-11 items-center rounded-lg border border-gray-300 px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">{{ __('sponsors.report.groups') }}</a>
    @endif
  </form>

  @include('reports.partials.month-spreadsheet', [
      'year' => $year,
      'month' => $month,
      'rows' => $rows,
      'print' => false,
      'manage' => $canManageFinance,
      'audience' => $selectedGroup?->name,
      'groupId' => $selectedGroup?->id,
  ])
</div>
@endsection
