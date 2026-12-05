@extends('layouts.dashboard')

@section('title', $receipt->item->name . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  @include('dashboard.warehouse.partials.back', ['href' => route('dashboard.warehouse-receipts.index')])

  <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('warehouse.receipt') }}</h1>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  <dl class="grid grid-cols-1 gap-5 rounded-2xl border border-gray-200 bg-white p-5 md:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]">
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.item') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">
        <a href="{{ route('dashboard.warehouse-items.show', $receipt->item) }}" class="hover:text-brand-500">{{ $receipt->item->name }}</a>
      </dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.quantity') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ \App\Models\WarehouseReceipt::formatQuantity($receipt->quantity) }} {{ __('warehouse.unit.'.$receipt->item->unit) }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.received_on') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $receipt->received_on->format('Y-m-d') }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.supplier') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $receipt->supplier }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.document_number') }}</dt>
      <dd class="mt-1 text-start text-theme-sm text-gray-800 dark:text-white/90">{{ $receipt->document_number }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.received_by') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $receipt->received_by }}</dd>
    </div>
    <div class="md:col-span-2">
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.notes') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $receipt->notes ?: '—' }}</dd>
    </div>
  </dl>

  <div class="flex flex-wrap items-center gap-2">
    @if ($receipt->reversal)
      <a href="{{ route('dashboard.warehouse-reversals.show', $receipt->reversal) }}" class="inline-flex h-10 items-center rounded-lg border border-gray-200 bg-gray-50 px-4 text-theme-sm text-gray-700 hover:text-brand-600 dark:border-gray-700 dark:bg-white/[0.02] dark:text-gray-300">
        {{ __('warehouse.reversed_as') }} <span class="font-medium">{{ $receipt->reversal->reversal_number }}</span>
      </a>
    @else
      <a href="{{ route('dashboard.warehouse-receipts.edit', $receipt) }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ __('dashboard.edit') }}</a>
      <a href="{{ route('dashboard.warehouse-receipts.reverse', $receipt) }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ __('warehouse.reverse') }}</a>
    @endif
  </div>
</div>
@endsection
