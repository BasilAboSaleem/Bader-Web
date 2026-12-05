@extends('layouts.dashboard')

@section('title', $issue->issue_number . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  @include('dashboard.warehouse.partials.back', ['href' => route('dashboard.warehouse-issues.index')])

  <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('warehouse.issue') }}</h1>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  <dl class="grid grid-cols-1 gap-5 rounded-2xl border border-gray-200 bg-white p-5 md:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]">
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.issue_number') }}</dt>
      <dd class="mt-1 text-start text-theme-sm text-gray-800 dark:text-white/90">{{ $issue->issue_number }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.item') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">
        <a href="{{ route('dashboard.warehouse-items.show', $issue->item) }}" class="hover:text-brand-500">{{ $issue->item->name }}</a>
      </dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.quantity') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ \App\Models\WarehouseReceipt::formatQuantity($issue->quantity) }} {{ __('warehouse.unit.'.$issue->item->unit) }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.issued_on') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $issue->issued_on->format('Y-m-d') }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.recipient') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $issue->recipient }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.manager_name') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $issue->manager_name }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.manager_phone') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $issue->manager_phone }}</dd>
    </div>
    <div>
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.beneficiaries_count') }}</dt>
      <dd class="mt-1 text-theme-sm text-gray-800 dark:text-white/90">{{ $issue->beneficiaries_count }}</dd>
    </div>
    <div class="md:col-span-2">
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.notes') }}</dt>
      <dd class="mt-1 whitespace-pre-line text-theme-sm text-gray-800 dark:text-white/90">{{ $issue->notes ?: '—' }}</dd>
    </div>
    <div class="md:col-span-2">
      <dt class="text-theme-xs text-gray-500">{{ __('warehouse.field.roster') }}</dt>
      <dd class="mt-2">
        @if ($issue->roster_path)
          <a href="{{ route('dashboard.warehouse-issues.roster', $issue) }}" class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-theme-sm font-medium text-gray-800 hover:border-brand-300 hover:text-brand-700 dark:border-gray-700 dark:bg-white/[0.02] dark:text-white/90 dark:hover:text-brand-400">
            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
              <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 3.5h6.5L19 8v12.5H8z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 3.5V8H19" />
              </svg>
            </span>
            <span class="min-w-0 truncate">{{ $issue->roster_name }}</span>
          </a>
        @else
          <span class="text-theme-sm text-gray-500">{{ __('warehouse.roster_none') }}</span>
        @endif
      </dd>
    </div>
  </dl>

  @if ($issue->reversal)
    <a href="{{ route('dashboard.warehouse-reversals.show', $issue->reversal) }}" class="block rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-theme-sm text-gray-700 hover:text-brand-600 dark:border-gray-700 dark:bg-white/[0.02] dark:text-gray-300">
      {{ __('warehouse.reversed_as') }} <span class="font-medium">{{ $issue->reversal->reversal_number }}</span>
    </a>
  @else
    <a href="{{ route('dashboard.warehouse-issues.reverse', $issue) }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ __('warehouse.reverse') }}</a>
  @endif
</div>
@endsection
