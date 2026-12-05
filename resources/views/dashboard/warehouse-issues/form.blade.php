@extends('layouts.dashboard')

@section('title', __('warehouse.issue_add') . ' — ' . __('brand.name'))

@section('content')
@php
  $field = 'h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-theme-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
@endphp
<div class="space-y-6">
  @include('dashboard.warehouse.partials.back', ['href' => route('dashboard.warehouse-issues.index')])

  <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('warehouse.issue_add') }}</h1>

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
    <p class="rounded-xl border border-gray-200 bg-white p-4 text-theme-sm text-gray-600 dark:border-gray-800 dark:bg-white/[0.03] dark:text-gray-300">{{ __('warehouse.no_stock') }}</p>
  @else
    <form method="POST" action="{{ route('dashboard.warehouse-issues.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-5 rounded-2xl border border-gray-200 bg-white p-5 md:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]">
      @csrf
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.item') }}</span>
        <select name="warehouse_item_id" required class="{{ $field }}">
          <option value="">{{ __('warehouse.choose_item') }}</option>
          @foreach ($items as $item)
            <option value="{{ $item->id }}" @selected((int) old('warehouse_item_id', $selectedItem) === $item->id)>{{ $item->name }} — {{ $item->onHandQuantity() }} {{ __('warehouse.unit.'.$item->unit) }}</option>
          @endforeach
        </select>
      </label>
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.quantity') }}</span>
        <input type="number" name="quantity" value="{{ old('quantity') }}" required min="0.001" step="0.001" class="{{ $field }}">
      </label>
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.issued_on') }}</span>
        <input type="date" name="issued_on" value="{{ old('issued_on', now()->toDateString()) }}" required max="{{ now()->toDateString() }}" class="{{ $field }}">
      </label>
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.recipient') }}</span>
        <input type="text" name="recipient" value="{{ old('recipient') }}" required maxlength="255" class="{{ $field }}">
      </label>
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.manager_name') }}</span>
        <input type="text" name="manager_name" value="{{ old('manager_name') }}" required maxlength="255" class="{{ $field }}">
      </label>
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.manager_phone') }}</span>
        <input type="text" name="manager_phone" value="{{ old('manager_phone') }}" required maxlength="30" class="{{ $field }}">
      </label>
      <label class="block">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.beneficiaries_count') }}</span>
        <input type="number" name="beneficiaries_count" value="{{ old('beneficiaries_count') }}" required min="0" step="1" class="{{ $field }}">
      </label>
      <label class="block md:col-span-2">
        <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.notes') }}</span>
        <textarea name="notes" rows="3" maxlength="2000" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">{{ old('notes') }}</textarea>
      </label>
      <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-4 md:col-span-2 dark:border-gray-700 dark:bg-white/[0.02] @error('roster') border-error-400 @enderror">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
          <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M8 3.5h6.5L19 8v12.5H8z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 3.5V8H19M9.5 12.5h5M9.5 16h5" />
            </svg>
          </span>
          <div class="min-w-0 flex-1">
            <p class="text-theme-sm font-medium text-gray-800 dark:text-white/90">{{ __('warehouse.field.roster') }}</p>
            <p class="mt-1 text-theme-xs leading-5 text-gray-500">{{ __('warehouse.roster_hint') }}</p>
            <p id="roster-file-name" class="mt-2 hidden truncate text-theme-sm font-medium text-brand-700 dark:text-brand-400"></p>
          </div>
          <label class="inline-flex h-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-white px-4 text-theme-sm font-medium text-gray-800 ring-1 ring-gray-200 hover:bg-gray-100 dark:bg-gray-900 dark:text-white/90 dark:ring-gray-700 dark:hover:bg-gray-800">
            {{ __('warehouse.roster_choose') }}
            <input id="roster" type="file" name="roster" accept=".xlsx,.xls,.csv" class="sr-only" onchange="var name=document.getElementById('roster-file-name'); name.textContent=this.files[0]?this.files[0].name:''; name.classList.toggle('hidden', !this.files[0]);">
          </label>
        </div>
      </div>
      <div class="flex items-center gap-3 pt-2 md:col-span-2">
        <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('dashboard.save') }}</button>
        <a href="{{ route('dashboard.warehouse-issues.index') }}" class="text-theme-sm text-gray-500 hover:text-gray-800">{{ __('dashboard.cancel') }}</a>
      </div>
    </form>
  @endif
</div>
@endsection
