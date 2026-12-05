@extends('layouts.dashboard')

@section('title', __('dashboard.module.warehouse_issues') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  @include('dashboard.warehouse.partials.back', ['href' => route('dashboard.warehouse-items.index')])

  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('dashboard.module.warehouse_issues') }}</h1>
      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('dashboard.module.warehouse_issues_desc') }}</p>
    </div>
    <a href="{{ route('dashboard.warehouse-issues.create') }}" class="inline-flex h-10 items-center rounded-lg bg-brand-500 px-4 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('warehouse.issue_add') }}</a>
  </div>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <table class="min-w-full">
      <thead>
        <tr class="border-b border-gray-100 dark:border-gray-800">
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.issue_number') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.issued_on') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.item') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.quantity') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.recipient') }}</th>
          <th class="px-5 py-4 text-end text-theme-xs font-semibold text-gray-500">{{ __('dashboard.actions') }}</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
        @forelse ($issues as $issue)
          <tr>
            <td class="px-5 py-4 text-start text-theme-sm text-gray-700 dark:text-gray-300">{{ $issue->issue_number }}</td>
            <td class="px-5 py-4 text-theme-sm text-gray-700 dark:text-gray-300">{{ $issue->issued_on->format('Y-m-d') }}</td>
            <td class="px-5 py-4 text-theme-sm font-medium text-gray-800 dark:text-white/90">{{ $issue->item->name }}</td>
            <td class="px-5 py-4 text-theme-sm text-gray-700 dark:text-gray-300">{{ \App\Models\WarehouseReceipt::formatQuantity($issue->quantity) }} {{ __('warehouse.unit.'.$issue->item->unit) }}</td>
            <td class="px-5 py-4 text-theme-sm text-gray-700 dark:text-gray-300">{{ $issue->recipient }}</td>
            <td class="px-5 py-4 text-end align-middle">
              <div class="flex items-center justify-end gap-2">
                <a href="{{ route('dashboard.warehouse-issues.show', $issue) }}" class="inline-flex h-9 items-center rounded-lg border border-gray-300 bg-white px-3 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('orphans.view') }}</a>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="px-5 py-8 text-center text-theme-sm text-gray-500">{{ __('warehouse.issues_empty') }}</td>
          </tr>
        @endforelse
      </tbody>
    </table>
    @if ($issues->hasPages())
      <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">{{ $issues->links() }}</div>
    @endif
  </div>
</div>
@endsection
