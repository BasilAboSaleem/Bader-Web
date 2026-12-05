@extends('layouts.dashboard')

@section('title', ($isEdit ? __('dashboard.edit') : __('warehouse.add')) . ' — ' . __('brand.name'))

@section('content')
@php
  $field = 'h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-theme-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
@endphp
<div class="space-y-6">
  @include('dashboard.warehouse.partials.back', ['href' => route('dashboard.warehouse-items.index')])
  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ $isEdit ? __('dashboard.edit') : __('warehouse.add') }}</h1>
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

  <form method="POST" action="{{ $isEdit ? route('dashboard.warehouse-items.update', $item) : route('dashboard.warehouse-items.store') }}" class="grid grid-cols-1 gap-5 rounded-2xl border border-gray-200 bg-white p-5 md:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <label class="block">
      <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.name') }}</span>
      <input type="text" name="name" value="{{ old('name', $item->name) }}" required maxlength="255" class="{{ $field }}">
    </label>

    <label class="block">
      <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.category') }}</span>
      <input type="text" name="category" value="{{ old('category', $item->category) }}" required maxlength="100" class="{{ $field }}">
    </label>

    <label class="block">
      <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.unit') }}</span>
      @if ($isEdit)
        <p class="text-theme-sm text-gray-800 dark:text-white/90">{{ __('warehouse.unit.'.$item->unit) }}</p>
        <p class="mt-1 text-theme-xs text-gray-500">{{ __('warehouse.unit_locked') }}</p>
      @else
        <select name="unit" required class="{{ $field }}">
          <option value="">{{ __('warehouse.choose_unit') }}</option>
          @foreach (\App\Models\WarehouseItem::UNITS as $unit)
            <option value="{{ $unit }}" @selected(old('unit') === $unit)>{{ __('warehouse.unit.'.$unit) }}</option>
          @endforeach
        </select>
      @endif
    </label>

    <div class="flex items-center gap-3 pt-2 md:col-span-2">
      <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('dashboard.save') }}</button>
      <a href="{{ $isEdit ? route('dashboard.warehouse-items.show', $item) : route('dashboard.warehouse-items.index') }}" class="text-theme-sm text-gray-500 hover:text-gray-800">{{ __('dashboard.cancel') }}</a>
    </div>
  </form>
</div>
@endsection
