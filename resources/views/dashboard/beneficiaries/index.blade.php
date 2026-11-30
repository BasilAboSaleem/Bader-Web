@extends('layouts.dashboard')

@section('title', __('dashboard.module.beneficiaries') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('dashboard.module.beneficiaries') }}</h1>
      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('dashboard.module.beneficiaries_desc') }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
    <a href="{{ route('dashboard.beneficiaries.appeals.index') }}"
      class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
      {{ __('beneficiaries.appeal.list') }}
    </a>
    <a href="{{ route('dashboard.beneficiary-reports.index') }}"
      class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
      {{ __('beneficiary_reports.title') }}
    </a>
    <a href="{{ route('dashboard.beneficiary-projects.index') }}"
      class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
      {{ __('dashboard.module.beneficiary_projects') }}
    </a>
    <a href="{{ route('dashboard.beneficiaries.import') }}"
      class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
      {{ __('beneficiaries.import.action') }}
    </a>
    <a href="{{ route('dashboard.beneficiaries.create') }}"
      class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 transition">
      <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
      <span>{{ __('beneficiaries.add') }}</span>
    </a>
    </div>
  </div>

  @if (session('status'))
    <div class="flex items-center gap-3 rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">
      <span>{{ session('status') }}</span>
    </div>
  @endif

  <form method="GET" action="{{ route('dashboard.beneficiaries.index') }}" class="flex flex-wrap items-end gap-3">
    <label class="min-w-72 flex-1">
      <span class="mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400">{{ __('beneficiaries.search') }}</span>
      <input type="search" name="q" value="{{ $term }}" placeholder="{{ __('beneficiaries.search_placeholder') }}"
        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-theme-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
    </label>
    <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-4 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiaries.search_submit') }}</button>
  </form>

  <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="overflow-x-auto">
      <table class="w-full">
        <thead>
          <tr class="border-b border-gray-100 dark:border-gray-800">
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiaries.person') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiaries.national_id') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiaries.family_type') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiaries.area') }}</th>
            <th class="px-5 py-4 text-end text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('dashboard.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @forelse ($families as $family)
            @php
              $roles = $term === '' ? ['head'] : $family->matchedRoles($term);
              if ($roles === []) {
                  $roles = ['head'];
              }
            @endphp
            <tr>
              <td class="px-5 py-4 text-theme-sm">
                @foreach ($roles as $role)
                  <p class="font-medium text-gray-800 dark:text-white/90">
                    {{ $role === 'wife' ? $family->wife_name : $family->head_name }}
                    <span class="ms-1 text-theme-xs font-normal text-gray-500">{{ __('beneficiaries.role.'.$role) }}</span>
                  </p>
                @endforeach
                @foreach ($family->benefits as $benefit)
                  <p class="mt-1 text-theme-xs text-success-700">{{ __('beneficiaries.appeal.benefit_line', ['item' => $benefit->disbursement, 'need' => $benefit->needLabel(), 'date' => $benefit->disbursed_on?->toDateString()]) }}</p>
                @endforeach
              </td>
              <td class="px-5 py-4 text-theme-sm text-gray-600 dark:text-gray-300" dir="ltr">
                @foreach ($roles as $role)
                  <p>{{ $role === 'wife' ? $family->wife_national_id : $family->national_id }}</p>
                @endforeach
              </td>
              <td class="px-5 py-4 text-theme-sm text-gray-500">{{ $family->family_type ? __('beneficiaries.family_type.'.$family->family_type) : '—' }}</td>
              <td class="px-5 py-4 text-theme-sm text-gray-500">{{ $family->area ? __('beneficiaries.area.'.$family->area) : '—' }}</td>
              <td class="px-5 py-4">
                <div class="flex items-center justify-end gap-2">
                  <a href="{{ route('dashboard.beneficiaries.show', ['beneficiaryFamily' => $family, 'q' => $term]) }}"
                    class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    {{ __('beneficiaries.view') }}
                  </a>
                  <a href="{{ route('dashboard.beneficiaries.edit', $family) }}"
                    class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    {{ __('dashboard.edit') }}
                  </a>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="px-5 py-12 text-center text-theme-sm text-gray-400">
                {{ $term === '' ? __('beneficiaries.empty') : __('beneficiaries.no_results') }}
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($families->hasPages())
      <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">{{ $families->links() }}</div>
    @endif
  </div>
</div>
@endsection
