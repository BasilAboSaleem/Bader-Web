@extends('layouts.dashboard')

@section('title', __('warehouse.reverse') . ' — ' . __('brand.name'))

@section('content')
@php
  $field = 'h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-theme-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
@endphp
<div class="space-y-6">
  @include('dashboard.warehouse.partials.back', ['href' => $backUrl])

  <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('warehouse.reverse') }}</h1>

  @if ($errors->any())
    <div class="rounded-xl border border-error-500/20 bg-error-50 p-4 text-theme-sm text-error-700 dark:bg-error-500/10 dark:text-error-400">
      <ul class="list-disc space-y-1 ps-5">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="rounded-2xl border border-gray-200 bg-gray-50 p-5 text-theme-sm text-gray-700 dark:border-gray-800 dark:bg-white/[0.02] dark:text-gray-300">
    <p>{{ __('warehouse.reversal_keeps_original') }}</p>
    <dl class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
      <div>
        <dt class="text-gray-500">{{ __('warehouse.field.item') }}</dt>
        <dd class="mt-1 font-medium text-gray-800 dark:text-white/90">{{ $item->name }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">{{ __('warehouse.reversal_of') }}</dt>
        <dd class="mt-1 text-start font-medium text-gray-800 dark:text-white/90">{{ $movementLabel }} {{ $movementNumber }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">{{ __('warehouse.field.quantity') }}</dt>
        <dd class="mt-1 font-medium text-gray-800 dark:text-white/90">{{ $quantity }} {{ __('warehouse.unit.'.$unit) }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">{{ __('warehouse.field.effect') }}</dt>
        <dd class="mt-1 font-medium text-gray-800 dark:text-white/90">{{ $effect }}</dd>
      </div>
    </dl>
  </div>

  <form method="POST" action="{{ $action }}" class="grid grid-cols-1 gap-5 rounded-2xl border border-gray-200 bg-white p-5 md:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]">
    @csrf
    <label class="block">
      <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.reversed_on') }}</span>
      <input type="date" name="reversed_on" value="{{ old('reversed_on', now()->toDateString()) }}" required min="{{ $movementDate }}" max="{{ now()->toDateString() }}" class="{{ $field }}">
    </label>
    <label class="block">
      <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.reversed_by') }}</span>
      <input type="text" name="reversed_by" value="{{ old('reversed_by') }}" required maxlength="255" class="{{ $field }}">
    </label>
    <label class="block md:col-span-2">
      <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('warehouse.field.reason') }}</span>
      <textarea name="reason" rows="3" required maxlength="2000" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">{{ old('reason') }}</textarea>
    </label>
    <div class="flex items-center gap-3 pt-2 md:col-span-2">
      <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('warehouse.reverse') }}</button>
      <a href="{{ $backUrl }}" class="text-theme-sm text-gray-500 hover:text-gray-800">{{ __('dashboard.cancel') }}</a>
    </div>
  </form>
</div>
@endsection
