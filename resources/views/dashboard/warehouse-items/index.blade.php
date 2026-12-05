@extends('layouts.dashboard')

@section('title', __('dashboard.module.warehouse_items') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('dashboard.module.warehouse_items') }}</h1>
      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('dashboard.module.warehouse_items_desc') }}</p>
    </div>
    <a href="{{ route('dashboard.warehouse-items.create') }}" class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-theme-sm font-medium text-white hover:bg-brand-600">
      <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
      <span>{{ __('warehouse.add') }}</span>
    </a>
  </div>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  <form method="GET" class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
    <label class="block max-w-md">
      <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.search') }}</span>
      <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('warehouse.search_placeholder') }}" class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-theme-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
    </label>
    <button type="submit" class="mt-3 inline-flex h-10 items-center rounded-lg bg-gray-900 px-4 text-theme-sm font-medium text-white dark:bg-white dark:text-gray-900">{{ __('dashboard.filter') }}</button>
  </form>

  <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <table class="min-w-full">
      <thead>
        <tr class="border-b border-gray-100 dark:border-gray-800">
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('warehouse.field.name') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('warehouse.field.category') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('warehouse.field.unit') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('warehouse.field.on_hand') }}</th>
          <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('warehouse.field.status') }}</th>
          <th class="px-5 py-4 text-end text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('dashboard.actions') }}</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
        @forelse ($items as $item)
          <tr>
            <td class="px-5 py-4 text-theme-sm font-medium text-gray-800 dark:text-white/90">
              <a href="{{ route('dashboard.warehouse-items.show', $item) }}" class="hover:text-brand-500">{{ $item->name }}</a>
            </td>
            <td class="px-5 py-4 text-theme-sm text-gray-600 dark:text-gray-300">{{ $item->category }}</td>
            <td class="px-5 py-4 text-theme-sm text-gray-600 dark:text-gray-300">{{ __('warehouse.unit.'.$item->unit) }}</td>
            <td class="px-5 py-4 text-theme-sm font-medium text-gray-800 dark:text-white/90">{{ $item->onHandQuantity() }}</td>
            <td class="px-5 py-4 text-theme-sm">
              @if ($item->isActive())
                <span class="text-success-600 dark:text-success-400">{{ __('warehouse.status.active') }}</span>
              @else
                <span class="text-gray-500">{{ __('warehouse.status.stopped') }}</span>
              @endif
            </td>
            <td class="px-5 py-4 text-end align-middle">
              <div class="flex items-center justify-end gap-2">
                <a href="{{ route('dashboard.warehouse-items.show', $item) }}" class="inline-flex h-9 items-center rounded-lg border border-gray-300 bg-white px-3 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('orphans.view') }}</a>
                <a href="{{ route('dashboard.warehouse-items.edit', $item) }}" class="inline-flex h-9 items-center rounded-lg border border-gray-300 bg-white px-3 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('dashboard.edit') }}</a>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="px-5 py-8 text-center text-theme-sm text-gray-500">{{ __('warehouse.empty') }}</td>
          </tr>
        @endforelse
      </tbody>
    </table>
    @if ($items->hasPages())
      <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">{{ $items->links() }}</div>
    @endif
  </div>
</div>
@endsection
