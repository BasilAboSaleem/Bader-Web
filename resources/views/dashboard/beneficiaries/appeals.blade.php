@extends('layouts.dashboard')

@section('title', __('beneficiaries.appeal.list') . ' — ' . __('brand.name'))

@php
  use App\Models\BeneficiaryAppeal;

  $inputClass = 'h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-theme-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
  $statusTone = [
      BeneficiaryAppeal::STATUS_WAITING => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300',
      BeneficiaryAppeal::STATUS_FIELD_RESEARCH => 'bg-warning-50 text-warning-700 dark:bg-warning-500/10 dark:text-warning-400',
      BeneficiaryAppeal::STATUS_DISBURSED => 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400',
      BeneficiaryAppeal::STATUS_REJECTED => 'bg-error-50 text-error-600 dark:bg-error-500/10 dark:text-error-400',
  ];
@endphp

@section('content')
<div class="space-y-6">
  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('beneficiaries.appeal.list') }}</h1>
    <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('beneficiaries.appeal.list_intro') }}</p>
  </div>

  <form method="GET" action="{{ route('dashboard.beneficiaries.appeals.index') }}" class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:grid-cols-2 lg:grid-cols-4">
    <label>
      <span class="mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400">{{ __('beneficiaries.search') }}</span>
      <input type="search" name="q" value="{{ $term }}" placeholder="{{ __('beneficiaries.search_placeholder') }}" class="{{ $inputClass }}">
    </label>
    <label>
      <span class="mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400">{{ __('beneficiaries.appeal.filter_status') }}</span>
      <select name="status" class="{{ $inputClass }}">
        <option value="" @selected($status === '')>{{ __('beneficiaries.appeal.filter_all') }}</option>
        <option value="disbursed" @selected($status === 'disbursed')>{{ __('beneficiaries.appeal.status.disbursed') }}</option>
        <option value="pending" @selected($status === 'pending')>{{ __('beneficiaries.appeal.filter_pending') }}</option>
        <option value="rejected" @selected($status === 'rejected')>{{ __('beneficiaries.appeal.status.rejected') }}</option>
      </select>
    </label>
    <label>
      <span class="mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400">{{ __('beneficiaries.appeal.filter_need') }}</span>
      <select name="need" class="{{ $inputClass }}">
        <option value="" @selected($need === '')>{{ __('beneficiaries.appeal.filter_all') }}</option>
        @foreach ($needs as $option)
          <option value="{{ $option }}" @selected($need === $option)>{{ __('beneficiaries.appeal.need.'.$option) }}</option>
        @endforeach
      </select>
    </label>
    <div class="flex items-end">
      <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiaries.appeal.filter') }}</button>
    </div>
  </form>

  <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="overflow-x-auto">
      <table class="w-full">
        <thead>
          <tr class="border-b border-gray-100 dark:border-gray-800">
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiaries.head_name') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiaries.national_id') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiaries.appeal.date') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiaries.appeal.need') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiaries.appeal.status') }}</th>
            <th class="px-5 py-4 text-end text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('dashboard.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @forelse ($appeals as $appeal)
            <tr>
              <td class="px-5 py-4 text-theme-sm font-medium text-gray-800 dark:text-white/90">
                @if ($appeal->family)
                  <a href="{{ route('dashboard.beneficiaries.show', $appeal->family) }}" class="hover:text-brand-500">{{ $appeal->family->head_name }}</a>
                @else
                  —
                @endif
              </td>
              <td class="px-5 py-4 text-theme-sm text-gray-500" dir="ltr">{{ $appeal->family?->national_id }}</td>
              <td class="px-5 py-4 text-theme-sm text-gray-500" dir="ltr">{{ $appeal->appealed_on?->toDateString() }}</td>
              <td class="px-5 py-4 text-theme-sm text-gray-700 dark:text-gray-300">{{ $appeal->needLabel() }}</td>
              <td class="px-5 py-4">
                <span class="rounded-full px-2.5 py-1 text-theme-xs font-medium {{ $statusTone[$appeal->status] ?? $statusTone[BeneficiaryAppeal::STATUS_WAITING] }}">{{ __('beneficiaries.appeal.status.'.$appeal->status) }}</span>
                @if ($appeal->status === BeneficiaryAppeal::STATUS_DISBURSED && $appeal->disbursement)
                  <p class="mt-1 text-theme-xs text-gray-500">{{ $appeal->disbursement }}</p>
                @endif
              </td>
              <td class="px-5 py-4 text-end">
                @if ($appeal->family)
                  <a href="{{ route('dashboard.beneficiaries.appeals.edit', [$appeal->family, $appeal]) }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('dashboard.edit') }}</a>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="px-5 py-12 text-center text-theme-sm text-gray-400">{{ __('beneficiaries.appeal.list_empty') }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($appeals->hasPages())
      <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">{{ $appeals->links() }}</div>
    @endif
  </div>
</div>
@endsection
