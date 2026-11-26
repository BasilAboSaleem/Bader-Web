@extends('layouts.dashboard')

@section('title', __('beneficiary_projects.preview_title') . ' — ' . $project->name)

@section('content')
<div class="space-y-6">
  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('beneficiary_projects.preview_title') }}</h1>
    <p class="mt-1 text-theme-sm text-gray-500">{{ $project->name }} — {{ __('beneficiary_projects.preview_intro') }}</p>
  </div>

  <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
    <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ __('beneficiary_projects.ready', ['count' => count($preview['attach'])]) }}</h2>
    @forelse ($preview['attach'] as $row)
      <p class="mt-2 text-theme-sm text-gray-700 dark:text-gray-300">{{ $row['name'] }} — <span dir="ltr">{{ $row['national_id'] }}</span>
        @if ($row['matched_as'] === 'wife')
          <span class="text-theme-xs text-gray-500">{{ __('beneficiaries.role.wife') }}</span>
        @endif
      </p>
    @empty
      <p class="mt-2 text-theme-sm text-gray-400">{{ __('beneficiary_projects.none') }}</p>
    @endforelse
  </section>

  <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
    <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ __('beneficiary_projects.missing', ['count' => count($preview['missing'])]) }}</h2>
    @forelse ($preview['missing'] as $id)
      <p class="mt-2 text-theme-sm text-gray-700 dark:text-gray-300" dir="ltr">{{ $id }}</p>
    @empty
      <p class="mt-2 text-theme-sm text-gray-400">{{ __('beneficiary_projects.none') }}</p>
    @endforelse
  </section>

  <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
    <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ __('beneficiary_projects.already', ['count' => count($preview['already'])]) }}</h2>
    @forelse ($preview['already'] as $row)
      <p class="mt-2 text-theme-sm text-gray-700 dark:text-gray-300">{{ $row['name'] }} — <span dir="ltr">{{ $row['national_id'] }}</span></p>
    @empty
      <p class="mt-2 text-theme-sm text-gray-400">{{ __('beneficiary_projects.none') }}</p>
    @endforelse
  </section>

  <div class="flex flex-wrap items-center gap-3">
    @if ($preview['attach'] !== [])
      <form method="POST" action="{{ route('dashboard.beneficiary-projects.assign.confirm', $project) }}">
        @csrf
        <input type="hidden" name="token" value="{{ $preview['token'] }}">
        <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiary_projects.confirm') }}</button>
      </form>
    @endif
    <a href="{{ route('dashboard.beneficiary-projects.show', $project) }}" class="inline-flex h-11 items-center text-theme-sm text-gray-500 hover:text-brand-500">{{ __('beneficiaries.import.back') }}</a>
  </div>
</div>
@endsection
