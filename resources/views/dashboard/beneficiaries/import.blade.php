@extends('layouts.dashboard')

@section('title', __('beneficiaries.import.title') . ' — ' . __('brand.name'))

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('beneficiaries.import.title') }}</h1>
      <a href="{{ route('dashboard.beneficiaries.index') }}" class="mt-1 inline-block text-theme-xs text-gray-500 hover:text-brand-500">{{ __('dashboard.module.beneficiaries') }}</a>
    </div>
    <a href="{{ route('dashboard.beneficiaries.import.template') }}" class="inline-flex h-11 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('beneficiaries.import.template') }}</a>
  </div>

  @if ($errors->any())
    <div class="rounded-xl border border-error-500/20 bg-error-50 p-4 text-theme-sm text-error-700" role="alert">
      <ul class="list-disc space-y-1 ps-5">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route('dashboard.beneficiaries.import.preview') }}" enctype="multipart/form-data" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
    @csrf
    <p class="text-theme-sm leading-relaxed text-gray-600 dark:text-gray-300">{{ __('beneficiaries.import.intro') }}</p>
    <label class="block">
      <span class="mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400">{{ __('beneficiaries.import.file') }}</span>
      <input type="file" name="file" accept=".xlsx,.csv,text/csv" required class="block w-full text-theme-sm text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:font-medium file:text-brand-700">
    </label>
    <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiaries.import.review') }}</button>
  </form>
</div>
@endsection
