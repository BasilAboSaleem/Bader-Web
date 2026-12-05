@extends('layouts.dashboard')

@section('title', $reversal->reversal_number . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  @include('dashboard.warehouse.partials.back', ['href' => route('dashboard.warehouse-reversals.index')])

  <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('warehouse.reversal') }}</h1>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  <dl class="grid grid-cols-1 gap-5 rounded-2xl border border-gray-200 bg-white p-5 md:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]">
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.reversal_number') }}</dt>
      <dd class="mt-1 text-start text-theme-sm text-gray-800 dark:text-white/90">{{ $reversal->reversal_number }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.item') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">
        <a href="{{ route('dashboard.warehouse-items.show', $reversal->item) }}" class="hover:text-brand-500">{{ $reversal->item->name }}</a>
      </dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.reversal_of') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">
        @if ($reversal->correctsReceipt())
          <a href="{{ route('dashboard.warehouse-receipts.show', $reversal->receipt) }}" class="hover:text-brand-500">{{ __('warehouse.receipt') }} {{ $reversal->receipt->document_number }}</a>
        @else
          <a href="{{ route('dashboard.warehouse-issues.show', $reversal->issue) }}" class="hover:text-brand-500">{{ __('warehouse.issue') }} {{ $reversal->issue->issue_number }}</a>
        @endif
      </dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.quantity') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ \App\Models\WarehouseReceipt::formatQuantity($reversal->quantity) }} {{ __('warehouse.unit.'.$reversal->item->unit) }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.effect') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $reversal->correctsReceipt() ? __('warehouse.reversal_deducts') : __('warehouse.reversal_restores') }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.reversed_on') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $reversal->reversed_on->format('Y-m-d') }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.reversed_by') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $reversal->reversed_by }}</dd>
    </div>
    <div class="md:col-span-2">
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.reason') }}</dt>
      <dd class="mt-1 whitespace-pre-line text-theme-sm text-gray-800 dark:text-white/90">{{ $reversal->reason }}</dd>
    </div>
  </dl>
</div>
@endsection
