@extends('layouts.dashboard')

@section('title', __('dashboard.module.warehouse_reversals') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  @include('dashboard.warehouse.partials.back', ['href' => route('dashboard.warehouse-items.index')])

  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('dashboard.module.warehouse_reversals') }}</h1>
    <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('dashboard.module.warehouse_reversals_desc') }}</p>
  </div>

  <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <table class="min-w-full">
      <thead>
        <tr class="border-b border-gray-100 dark:border-gray-800">
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.reversal_number') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.reversed_on') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.item') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.reversal_of') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.quantity') }}</th>
          <th class="px-5 py-4 text-end text-theme-xs font-semibold text-gray-500">{{ __('dashboard.actions') }}</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
        @forelse ($reversals as $reversal)
          <tr>
            <td class="px-5 py-4 text-start text-theme-sm text-gray-700 dark:text-gray-300">{{ $reversal->reversal_number }}</td>
            <td class="px-5 py-4 text-theme-sm text-gray-700 dark:text-gray-300">{{ $reversal->reversed_on->format('Y-m-d') }}</td>
            <td class="px-5 py-4 text-theme-sm font-medium text-gray-800 dark:text-white/90">{{ $reversal->item->name }}</td>
            <td class="px-5 py-4 text-theme-sm text-gray-700 dark:text-gray-300">
              @if ($reversal->correctsReceipt())
                {{ __('warehouse.receipt') }} {{ $reversal->receipt->document_number }}
              @else
                {{ __('warehouse.issue') }} {{ $reversal->issue->issue_number }}
              @endif
            </td>
            <td class="px-5 py-4 text-theme-sm text-gray-700 dark:text-gray-300">{{ \App\Models\WarehouseReceipt::formatQuantity($reversal->quantity) }} {{ __('warehouse.unit.'.$reversal->item->unit) }}</td>
            <td class="px-5 py-4 text-end align-middle">
              <div class="flex items-center justify-end gap-2">
                <a href="{{ route('dashboard.warehouse-reversals.show', $reversal) }}" class="inline-flex h-9 items-center rounded-lg border border-gray-300 bg-white px-3 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('orphans.view') }}</a>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="px-5 py-8 text-center text-theme-sm text-gray-500">{{ __('warehouse.reversals_empty') }}</td>
          </tr>
        @endforelse
      </tbody>
    </table>
    @if ($reversals->hasPages())
      <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">{{ $reversals->links() }}</div>
    @endif
  </div>
</div>
@endsection
