@extends('layouts.dashboard')

@section('title', __('dashboard.module.orphans') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">

  <div class="flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0 max-w-3xl">
      <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('dashboard.module.orphans') }}</h1>
      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('dashboard.module.orphans_desc') }}</p>
    </div>
    @if (auth()->user()?->canManageOrphans())
      <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('orphan-registration') }}" target="_blank" rel="noopener"
          class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
          {{ __('orphans.public_form_link') }}
        </a>
        <a href="{{ route('dashboard.orphans.import') }}"
          class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
          <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L9 8m4-4v12"/></svg>
          <span>{{ __('orphans.import.action') }}</span>
        </a>
        <a href="{{ route('dashboard.orphans.create') }}"
          class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-theme-sm font-medium text-white shadow-theme-xs hover:bg-brand-600">
          <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
          <span>{{ __('orphans.add_manually') }}</span>
        </a>
      </div>
    @endif
  </div>

  @if (session('status'))
    <div class="flex items-center gap-3 rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">
      <svg class="size-5 shrink-0 text-success-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      <span>{{ session('status') }}</span>
    </div>
  @endif

  @php
    $fieldClass = 'h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-theme-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
    $filtersActive = $search !== '' || $type !== '' || $area !== '' || $members !== null;
    $canManageOrphans = auth()->user()?->canManageOrphans() ?? false;
  @endphp

  <section class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="flex flex-wrap gap-2 border-b border-gray-100 px-4 py-4 dark:border-gray-800 sm:px-5">
      @foreach (\App\Models\OrphanFamily::REVIEW_STATUSES as $status)
        <a href="{{ route('dashboard.orphans.index', array_filter(['status' => $status, 'q' => $search, 'type' => $type, 'area' => $area, 'members' => $members])) }}"
          class="inline-flex min-h-10 items-center gap-2 rounded-lg px-4 text-theme-sm font-medium {{ $currentStatus === $status ? 'bg-brand-500 text-white' : 'border border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300' }}">
          {{ __('orphans.review_tab.'.$status) }}
          <span class="rounded-md px-1.5 text-theme-xs {{ $currentStatus === $status ? 'bg-white/20' : 'bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">{{ $statusCounts[$status] ?? 0 }}</span>
        </a>
      @endforeach
    </div>

    <form method="GET" action="{{ route('dashboard.orphans.index') }}" class="space-y-4 px-4 py-5 sm:px-5">
      <input type="hidden" name="status" value="{{ $currentStatus }}">
      <div class="flex items-center justify-between gap-3">
        <h2 class="text-theme-sm font-bold text-gray-900 dark:text-white">{{ __('orphan_filters.heading') }}</h2>
        <p class="text-theme-xs font-medium text-gray-500 dark:text-gray-400">{{ __('orphan_filters.results', ['count' => $families->total()]) }}</p>
      </div>
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <label class="block">
          <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('orphans.search') }}</span>
          <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('orphans.search_placeholder') }}" aria-label="{{ __('orphans.search_placeholder') }}" class="{{ $fieldClass }}">
        </label>
        <label class="block">
          <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('orphan_filters.type') }}</span>
          <select name="type" class="{{ $fieldClass }}">
            <option value="">{{ __('orphan_filters.any_type') }}</option>
            @foreach (\App\Models\OrphanFamily::TYPES as $caseType)
              <option value="{{ $caseType }}" @selected($type === $caseType)>{{ __('orphans.type.'.$caseType) }}</option>
            @endforeach
          </select>
        </label>
        <label class="block">
          <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('orphan_filters.area') }}</span>
          <select name="area" class="{{ $fieldClass }}">
            <option value="">{{ __('orphan_filters.any_area') }}</option>
            @foreach (config('bader.residence_areas') as $governorate => $areas)
              <optgroup label="{{ __('orphans.governorate.'.$governorate) }}">
                @foreach ($areas as $areaKey)
                  <option value="{{ $areaKey }}" @selected($area === $areaKey)>{{ __('orphans.area.'.$areaKey) }}</option>
                @endforeach
              </optgroup>
            @endforeach
          </select>
        </label>
        <label class="block">
          <span class="mb-1.5 block text-theme-xs font-medium text-gray-600 dark:text-gray-400">{{ __('orphan_filters.members') }}</span>
          <select name="members" class="{{ $fieldClass }}">
            <option value="">{{ __('orphan_filters.any_members') }}</option>
            @for ($count = 1; $count <= \App\Models\OrphanFamily::MAX_ORPHANS; $count++)
              <option value="{{ $count }}" @selected($members === $count)>{{ $count }}</option>
            @endfor
          </select>
        </label>
      </div>
      <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('orphan_filters.apply') }}</button>
        @if ($filtersActive)
          <a href="{{ route('dashboard.orphans.index', ['status' => $currentStatus]) }}" class="inline-flex h-11 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ __('orphan_filters.clear') }}</a>
        @endif
      </div>
    </form>

    <div class="overflow-x-auto border-t border-gray-100 dark:border-gray-800">
      <table class="w-full">
        <thead>
          <tr class="border-b border-gray-100 dark:border-gray-800">
            <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('orphans.column.name') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('orphans.column.type') }}</th>
            <th class="px-5 py-4 text-center text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('orphans.column.orphans_count') }}</th>
            <th class="px-5 py-4 text-center text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('orphans.column.status') }}</th>
            <th class="px-5 py-4 text-center text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('orphans.column.submitted_at') }}</th>
            <th class="px-5 py-4 text-end text-theme-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('dashboard.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @forelse ($families as $family)
            @php
              $needsReview = $canManageOrphans && $family->review_status === \App\Models\OrphanFamily::REVIEW_PENDING;
            @endphp
            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
              <td class="px-5 py-4 text-start align-middle">
                @php
                  $applicantName = $family->type === \App\Models\OrphanFamily::TYPE_ORPHAN ? trim((string) $family->contact_name) : '';
                  $caseName = $applicantName !== '' ? $applicantName : $family->display_name;
                  $childNames = $family->type === \App\Models\OrphanFamily::TYPE_ORPHAN
                    ? $family->orphans->sortBy('id')->pluck('full_name')->filter(fn (mixed $name): bool => is_string($name) && $name !== '')->implode('، ')
                    : '';
                @endphp
                <a href="{{ route('dashboard.orphans.show', $family) }}" class="text-theme-sm font-medium text-gray-800 hover:text-brand-500 dark:text-white/90">{{ $caseName }}</a>
                @if ($childNames !== '' && $childNames !== $caseName)
                  <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">{{ $childNames }}</p>
                @endif
                <p class="mt-1 font-mono text-theme-xs text-gray-500 dark:text-gray-400" dir="ltr">{{ $family->code }}</p>
              </td>
              <td class="px-5 py-4 text-start align-middle">
                <p class="text-theme-sm text-gray-700 dark:text-gray-300">{{ __('orphans.type.'.$family->type) }}</p>
                <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">{{ __('orphans.source.'.$family->source) }}</p>
              </td>
              <td class="px-5 py-4 text-center align-middle text-theme-sm font-medium text-gray-700 dark:text-gray-300">{{ $family->orphans_count }}</td>
              <td class="px-5 py-4 text-center align-middle">
                <x-dashboard.orphan-status :status="$family->currentStatus()" />
              </td>
              <td class="px-5 py-4 text-center align-middle text-theme-xs text-gray-500 dark:text-gray-400" dir="ltr">{{ $family->created_at->format('Y-m-d') }}</td>
              <td class="px-5 py-4 text-end align-middle">
                <div class="flex items-center justify-end gap-2">
                  <a href="{{ route('dashboard.orphans.show', $family) }}"
                    class="inline-flex h-9 items-center rounded-lg px-3 text-theme-xs font-medium {{ $needsReview ? 'bg-brand-500 text-white hover:bg-brand-600' : 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                    {{ $needsReview ? __('orphans.review_action') : __('orphans.view') }}
                  </a>
                  @if ($canManageOrphans)
                    <a href="{{ route('dashboard.orphans.edit', $family) }}"
                      class="inline-flex h-9 items-center rounded-lg border border-gray-300 bg-white px-3 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                      {{ __('dashboard.edit') }}
                    </a>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="px-5 py-12 text-center text-theme-sm text-gray-400 dark:text-gray-600">{{ __('dashboard.no_records') }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($families->hasPages())
      <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">{{ $families->links() }}</div>
    @endif
  </section>

</div>
@endsection
