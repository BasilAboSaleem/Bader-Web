@extends('layouts.dashboard')

@section('title', ($receipt ? __('warehouse.receipt_edit') : __('warehouse.receipt_add')) . ' — ' . __('brand.name'))

@section('content')
@php
  $field = 'h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-theme-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
@endphp
<div class="space-y-6">
  @include('dashboard.warehouse.partials.back', ['href' => $receipt ? route('dashboard.warehouse-receipts.show', $receipt) : route('dashboard.warehouse-receipts.index')])

  <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ $receipt ? __('warehouse.receipt_edit') : __('warehouse.receipt_add') }}</h1>

  @if ($errors->any())
    <div class="rounded-xl border border-error-500/20 bg-error-50 p-4 text-theme-sm text-error-700 dark:bg-error-500/10 dark:text-error-400">
      <ul class="list-disc space-y-1 ps-5">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @if ($items->isEmpty())
    <p class="rounded-xl border border-gray-200 bg-white p-4 text-theme-sm text-gray-600 dark:border-gray-800 dark:bg-white/[0.03] dark:text-gray-300">{{ __('warehouse.no_active_items') }}</p>
  @else
    <form method="POST" action="{{ $receipt ? route('dashboard.warehouse-receipts.update', $receipt) : route('dashboard.warehouse-receipts.store') }}" class="grid grid-cols-1 gap-5 rounded-2xl border border-gray-200 bg-white p-5 md:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]">
      @csrf
      @if ($receipt)
        @method('PUT')
      @endif
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.item') }}</span>
        <select name="warehouse_item_id" required class="{{ $field }}">
          <option value="">{{ __('warehouse.choose_item') }}</option>
          @foreach ($items as $item)
            <option value="{{ $item->id }}" @selected((int) old('warehouse_item_id', $receipt->warehouse_item_id ?? $selectedItem) === $item->id)>{{ $item->name }} — {{ __('warehouse.unit.'.$item->unit) }}</option>
          @endforeach
        </select>
      </label>
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.quantity') }}</span>
        <input type="number" name="quantity" value="{{ old('quantity', $receipt ? \App\Models\WarehouseReceipt::formatQuantity($receipt->quantity) : '') }}" required min="0.001" step="0.001" class="{{ $field }}">
      </label>
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.received_on') }}</span>
        <input type="date" name="received_on" value="{{ old('received_on', $receipt?->received_on?->toDateString() ?? now()->toDateString()) }}" required max="{{ now()->toDateString() }}" class="{{ $field }}">
      </label>
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.supplier') }}</span>
        <input type="text" name="supplier" value="{{ old('supplier', $receipt->supplier ?? '') }}" required maxlength="255" class="{{ $field }}">
      </label>
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.received_by') }}</span>
        <input type="text" name="received_by" value="{{ old('received_by', $receipt->received_by ?? auth()->user()->name) }}" required maxlength="255" class="{{ $field }}">
      </label>
      <label class="block md:col-span-2">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.notes') }}</span>
        <textarea name="notes" rows="3" maxlength="2000" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">{{ old('notes', $receipt->notes ?? '') }}</textarea>
      </label>
      <div class="flex items-center gap-3 pt-2 md:col-span-2">
        <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('dashboard.save') }}</button>
        <a href="{{ $receipt ? route('dashboard.warehouse-receipts.show', $receipt) : route('dashboard.warehouse-receipts.index') }}" class="text-theme-sm text-gray-500 hover:text-gray-800">{{ __('dashboard.cancel') }}</a>
      </div>
    </form>
  @endif
</div>
@endsection
