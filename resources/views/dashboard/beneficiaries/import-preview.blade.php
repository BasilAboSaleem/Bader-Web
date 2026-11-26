@extends('layouts.dashboard')

@section('title', __('beneficiaries.import.preview_title') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('beneficiaries.import.preview_title') }}</h1>
    <p class="mt-1 text-theme-sm text-gray-500">{{ __('beneficiaries.import.preview_intro') }}</p>
  </div>

  <section class="rounded-2xl border border-error-200 bg-white p-5 dark:border-error-500/20 dark:bg-white/[0.03]">
    <h2 class="font-bold text-error-700">{{ __('beneficiaries.import.rejected', ['count' => count($preview['reject'])]) }}</h2>
    @if ($preview['reject'] === [])
      <p class="mt-2 text-theme-sm text-gray-500">{{ __('beneficiaries.import.none') }}</p>
    @else
      <ul class="mt-3 space-y-2 text-theme-sm text-gray-700 dark:text-gray-300">
        @foreach ($preview['reject'] as $row)
          <li>{{ __('beneficiaries.import.row', ['line' => $row['line'], 'name' => $row['name'], 'id' => $row['national_id']]) }} — {{ $row['reason'] }}</li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
    <h2 class="font-bold text-gray-900 dark:text-white">{{ __('beneficiaries.import.linked', ['count' => count($preview['link'])]) }}</h2>
    @if ($preview['link'] === [])
      <p class="mt-2 text-theme-sm text-gray-500">{{ __('beneficiaries.import.none') }}</p>
    @else
      <ul class="mt-3 space-y-3 text-theme-sm text-gray-700 dark:text-gray-300">
        @foreach ($preview['link'] as $row)
          <li>
            <p>{{ __('beneficiaries.import.row', ['line' => $row['line'], 'name' => $row['name'], 'id' => $row['national_id']]) }}</p>
            @if ($row['appeal'])
              <p class="text-gray-500">{{ __('beneficiaries.appeal.will_record', ['need' => __('beneficiaries.appeal.need.'.$row['appeal']['need']), 'status' => __('beneficiaries.appeal.status.'.$row['appeal']['status'])]) }}</p>
            @endif
            @if ($row['differences'] === [])
              <p class="text-gray-500">{{ __('beneficiaries.import.same_record') }}</p>
            @else
              <ul class="mt-1 list-disc ps-5">
                @foreach ($row['differences'] as $difference)
                  <li>{{ $difference }}</li>
                @endforeach
              </ul>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
    <h2 class="font-bold text-gray-900 dark:text-white">{{ __('beneficiaries.import.ready', ['count' => count($preview['create'])]) }}</h2>
    @if ($preview['create'] === [])
      <p class="mt-2 text-theme-sm text-gray-500">{{ __('beneficiaries.import.none') }}</p>
    @else
      <ul class="mt-3 space-y-1 text-theme-sm text-gray-700 dark:text-gray-300">
        @foreach ($preview['create'] as $row)
          <li>
            {{ __('beneficiaries.import.row', ['line' => $row['line'], 'name' => $row['data']['head_name'], 'id' => $row['data']['national_id']]) }}
            @if ($row['appeal'])
              <span class="text-gray-500">— {{ __('beneficiaries.appeal.will_record', ['need' => __('beneficiaries.appeal.need.'.$row['appeal']['need']), 'status' => __('beneficiaries.appeal.status.'.$row['appeal']['status'])]) }}</span>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <div class="flex flex-wrap gap-3">
    @if ($preview['create'] !== [] || collect($preview['link'])->contains(fn ($row) => $row['appeal'] !== null))
      <form method="POST" action="{{ route('dashboard.beneficiaries.import.confirm') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $preview['token'] }}">
        <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiaries.import.confirm') }}</button>
      </form>
    @endif
    <a href="{{ route('dashboard.beneficiaries.import') }}" class="inline-flex h-11 items-center rounded-lg border border-gray-300 px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">{{ __('beneficiaries.import.back') }}</a>
  </div>
</div>
@endsection
