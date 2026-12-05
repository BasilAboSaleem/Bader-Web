@extends('layouts.dashboard')

@section('title', __('dashboard.module.warehouse_reports') . ' — ' . __('brand.name'))

@section('content')
@php
  $field = 'h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-theme-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
@endphp
<div class="space-y-8">
  @include('dashboard.warehouse.partials.back', ['href' => route('dashboard.warehouse-items.index')])

  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('dashboard.module.warehouse_reports') }}</h1>
    <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('dashboard.module.warehouse_reports_desc') }}</p>
  </div>

  @if ($errors->any())
    <div class="rounded-xl border border-error-500/20 bg-error-50 p-4 text-theme-sm text-error-700 dark:bg-error-500/10 dark:text-error-400">
      <ul class="list-disc space-y-1 ps-5">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="GET" action="{{ route('dashboard.warehouse-reports.index') }}" class="grid gap-4 rounded-2xl border border-gray-200 bg-white p-5 sm:grid-cols-4 dark:border-gray-800 dark:bg-white/[0.03]">
    <label class="block">
      <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.report_from') }}</span>
      <input type="date" name="from" value="{{ $from }}" class="{{ $field }}">
    </label>
    <label class="block">
      <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.report_to') }}</span>
      <input type="date" name="to" value="{{ $to }}" class="{{ $field }}">
    </label>
    <label class="block">
      <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.ledger') }}</span>
      <select name="item" class="{{ $field }}">
        <option value="">{{ __('warehouse.report_all_items') }}</option>
        @foreach ($items as $item)
          <option value="{{ $item->id }}" @selected($selectedItem?->id === $item->id)>{{ $item->name }}</option>
        @endforeach
      </select>
    </label>
    <div class="flex items-end">
      <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('warehouse.report_apply') }}</button>
    </div>
  </form>

  <section class="space-y-3">
    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('warehouse.on_hand_now') }}</h2>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-100 dark:border-gray-800">
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.item') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.category') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.unit') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.balance') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.status') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @forelse ($balances as $balance)
            <tr>
              <td class="px-5 py-3 text-theme-sm font-medium text-gray-800 dark:text-white/90">
                <a href="{{ route('dashboard.warehouse-items.show', $balance) }}" class="hover:text-brand-500">{{ $balance->name }}</a>
              </td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $balance->category }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ __('warehouse.unit.'.$balance->unit) }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $balance->onHandQuantity() }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $balance->isActive() ? __('warehouse.active_mark') : __('warehouse.stopped_mark') }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="px-5 py-6 text-center text-theme-sm text-gray-500">{{ __('warehouse.empty') }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <section class="space-y-3">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
      <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('warehouse.inbound_period') }}</h2>
      <p class="text-theme-sm text-gray-500">{{ __('warehouse.period_total') }}: {{ \App\Models\WarehouseReceipt::formatQuantity($receipts->sum('quantity')) }}</p>
    </div>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-100 dark:border-gray-800">
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.document_number') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.received_on') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.item') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.quantity') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.supplier') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.received_by') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @forelse ($receipts as $receipt)
            <tr>
              <td class="px-5 py-3 text-start text-theme-sm text-gray-700 dark:text-gray-300">
                <a href="{{ route('dashboard.warehouse-receipts.show', $receipt) }}" class="hover:text-brand-500">{{ $receipt->document_number }}</a>
                @if ($receipt->reversal)
                  <span class="ms-2 text-theme-xs text-gray-500">{{ __('warehouse.reversed_mark') }}</span>
                @endif
              </td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $receipt->received_on->format('Y-m-d') }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $receipt->item->name }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ \App\Models\WarehouseReceipt::formatQuantity($receipt->quantity) }} {{ __('warehouse.unit.'.$receipt->item->unit) }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $receipt->supplier }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $receipt->received_by }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="px-5 py-6 text-center text-theme-sm text-gray-500">{{ __('warehouse.report_empty') }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <section class="space-y-3">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
      <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('warehouse.outbound_period') }}</h2>
      <p class="text-theme-sm text-gray-500">{{ __('warehouse.period_total') }}: {{ \App\Models\WarehouseReceipt::formatQuantity($issues->sum('quantity')) }}</p>
    </div>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-100 dark:border-gray-800">
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.issue_number') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.issued_on') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.item') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.quantity') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.recipient') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.manager_name') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.beneficiaries_count') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.roster') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @forelse ($issues as $issue)
            <tr>
              <td class="px-5 py-3 text-start text-theme-sm text-gray-700 dark:text-gray-300">
                <a href="{{ route('dashboard.warehouse-issues.show', $issue) }}" class="hover:text-brand-500">{{ $issue->issue_number }}</a>
                @if ($issue->reversal)
                  <span class="ms-2 text-theme-xs text-gray-500">{{ __('warehouse.reversed_mark') }}</span>
                @endif
              </td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $issue->issued_on->format('Y-m-d') }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $issue->item->name }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ \App\Models\WarehouseReceipt::formatQuantity($issue->quantity) }} {{ __('warehouse.unit.'.$issue->item->unit) }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $issue->recipient }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $issue->manager_name }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $issue->beneficiaries_count }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">
                @if ($issue->roster_path)
                  <a href="{{ route('dashboard.warehouse-issues.roster', $issue) }}" class="font-medium text-brand-600 hover:underline dark:text-brand-400">{{ __('warehouse.roster_download') }}</a>
                @else
                  —
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="px-5 py-6 text-center text-theme-sm text-gray-500">{{ __('warehouse.report_empty') }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <section class="space-y-3">
    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('warehouse.reversals_period') }}</h2>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-100 dark:border-gray-800">
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.reversal_number') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.reversed_on') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.item') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.quantity') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.effect') }}</th>
            <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.reason') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @forelse ($reversals as $reversal)
            <tr>
              <td class="px-5 py-3 text-start text-theme-sm text-gray-700 dark:text-gray-300">
                <a href="{{ route('dashboard.warehouse-reversals.show', $reversal) }}" class="hover:text-brand-500">{{ $reversal->reversal_number }}</a>
              </td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $reversal->reversed_on->format('Y-m-d') }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $reversal->item->name }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ \App\Models\WarehouseReceipt::formatQuantity($reversal->quantity) }} {{ __('warehouse.unit.'.$reversal->item->unit) }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $reversal->correctsReceipt() ? __('warehouse.reversal_deducts') : __('warehouse.reversal_restores') }}</td>
              <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $reversal->reason }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="px-5 py-6 text-center text-theme-sm text-gray-500">{{ __('warehouse.report_empty') }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  @if ($ledger !== null)
    <section class="space-y-3">
      <div>
        <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('warehouse.ledger') }}: {{ $selectedItem->name }}</h2>
        <p class="mt-1 text-theme-sm text-gray-500">{{ __('warehouse.ledger_hint') }}</p>
      </div>
      <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="min-w-full">
          <thead>
            <tr class="border-b border-gray-100 dark:border-gray-800">
              <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.date') }}</th>
              <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.field.movement') }}</th>
              <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.quantity_in') }}</th>
              <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.quantity_out') }}</th>
              <th class="px-5 py-3 text-start text-theme-xs font-semibold text-gray-500">{{ __('warehouse.balance') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse ($ledger as $line)
              <tr>
                <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $line['date'] }}</td>
                <td class="px-5 py-3 text-start text-theme-sm text-gray-700 dark:text-gray-300">
                  <a href="{{ $line['href'] }}" class="hover:text-brand-500">{{ __('warehouse.movement.'.$line['kind']) }} {{ $line['number'] }}</a>
                </td>
                <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $line['in'] !== '' ? $line['in'] : '—' }}</td>
                <td class="px-5 py-3 text-theme-sm text-gray-700 dark:text-gray-300">{{ $line['out'] !== '' ? $line['out'] : '—' }}</td>
                <td class="px-5 py-3 text-theme-sm font-medium text-gray-800 dark:text-white/90">{{ $line['balance'] }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="px-5 py-6 text-center text-theme-sm text-gray-500">{{ __('warehouse.report_empty') }}</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  @endif
</div>
@endsection
