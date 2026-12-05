@extends('layouts.dashboard')

@section('title', $item->name . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  @include('dashboard.warehouse.partials.back', ['href' => route('dashboard.warehouse-items.index')])
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ $item->name }}</h1>
    </div>
    <a href="{{ route('dashboard.warehouse-items.edit', $item) }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ __('dashboard.edit') }}</a>
  </div>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  <dl class="grid grid-cols-1 gap-5 rounded-2xl border border-gray-200 bg-white p-5 md:grid-cols-2 lg:grid-cols-4 dark:border-gray-800 dark:bg-white/[0.03]">
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.category') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $item->category }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.unit') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ __('warehouse.unit.'.$item->unit) }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.status') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $item->isActive() ? __('warehouse.status.active') : __('warehouse.status.stopped') }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.on_hand') }}</dt>
      <dd class="mt-1 text-theme-sm font-medium text-gray-800 dark:text-white/90">{{ $item->onHandQuantity() }} {{ __('warehouse.unit.'.$item->unit) }}</dd>
    </div>
  </dl>

  <div class="flex flex-wrap items-center justify-between gap-3">
    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('warehouse.receipts') }}</h2>
    @if ($item->isActive())
      <a href="{{ route('dashboard.warehouse-receipts.create', ['item' => $item->id]) }}" class="inline-flex h-10 items-center rounded-lg bg-brand-500 px-4 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('warehouse.receipt_add') }}</a>
    @endif
  </div>

  <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <table class="min-w-full">
      <thead>
        <tr class="border-b border-gray-100 dark:border-gray-800">
          <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.document_number') }}</th>
          <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.received_on') }}</th>
          <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.quantity') }}</th>
          <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.supplier') }}</th>
          <th class="px-5 py-3 text-end text-theme-xs font-semibold text-gray-500">{{ __('dashboard.actions') }}</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
        @forelse ($item->receipts as $receipt)
          <tr>
            <td class="px-5 py-3 text-start text-theme-sm text-gray-700 dark:text-gray-300">
              {{ $receipt->document_number }}
              @if ($receipt->reversal)
                <span class="ms-2 text-theme-xs text-gray-500">{{ __('warehouse.reversed_mark') }}</span>
              @endif
            </td>
            <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $receipt->received_on->format('Y-m-d') }}</td>
            <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ \App\Models\WarehouseReceipt::formatQuantity($receipt->quantity) }}</td>
            <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $receipt->supplier }}</td>
            <td class="px-5 py-3 text-end align-middle">
              <div class="flex items-center justify-end gap-2">
                <a href="{{ route('dashboard.warehouse-receipts.show', $receipt) }}" class="inline-flex h-9 items-center rounded-lg border border-gray-300 bg-white px-3 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('orphans.view') }}</a>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="px-5 py-6 text-center text-theme-sm text-gray-500">{{ __('warehouse.receipts_empty') }}</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="flex flex-wrap items-center justify-between gap-3">
    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('warehouse.issues') }}</h2>
    @if ($item->isActive())
      <a href="{{ route('dashboard.warehouse-issues.create', ['item' => $item->id]) }}" class="inline-flex h-10 items-center rounded-lg bg-brand-500 px-4 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('warehouse.issue_add') }}</a>
    @endif
  </div>

  <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <table class="min-w-full">
      <thead>
        <tr class="border-b border-gray-100 dark:border-gray-800">
          <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.issue_number') }}</th>
          <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.issued_on') }}</th>
          <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.quantity') }}</th>
          <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.recipient') }}</th>
          <th class="px-5 py-3 text-end text-theme-xs font-semibold text-gray-500">{{ __('dashboard.actions') }}</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
        @forelse ($item->issues as $issue)
          <tr>
            <td class="px-5 py-3 text-start text-theme-sm text-gray-700 dark:text-gray-300">
              {{ $issue->issue_number }}
              @if ($issue->reversal)
                <span class="ms-2 text-theme-xs text-gray-500">{{ __('warehouse.reversed_mark') }}</span>
              @endif
            </td>
            <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $issue->issued_on->format('Y-m-d') }}</td>
            <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ \App\Models\WarehouseReceipt::formatQuantity($issue->quantity) }}</td>
            <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $issue->recipient }}</td>
            <td class="px-5 py-3 text-end align-middle">
              <div class="flex items-center justify-end gap-2">
                <a href="{{ route('dashboard.warehouse-issues.show', $issue) }}" class="inline-flex h-9 items-center rounded-lg border border-gray-300 bg-white px-3 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('orphans.view') }}</a>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="px-5 py-6 text-center text-theme-sm text-gray-500">{{ __('warehouse.issues_empty') }}</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <form method="POST" action="{{ $item->isActive() ? route('dashboard.warehouse-items.deactivate', $item) : route('dashboard.warehouse-items.activate', $item) }}">
    @csrf
    @method('PATCH')
    <button type="submit" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
      {{ $item->isActive() ? __('warehouse.stop') : __('warehouse.resume') }}
    </button>
  </form>
</div>
@endsection
