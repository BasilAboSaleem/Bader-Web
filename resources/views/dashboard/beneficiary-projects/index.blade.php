@extends('layouts.dashboard')

@section('title', __('dashboard.module.beneficiary_projects') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('dashboard.module.beneficiary_projects') }}</h1>
      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ __('dashboard.module.beneficiary_projects_desc') }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
    <a href="{{ route('dashboard.beneficiary-reports.index') }}"
      class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
      {{ __('beneficiary_reports.title') }}
    </a>
    <a href="{{ route('dashboard.beneficiary-projects.create') }}"
      class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 transition">
      <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
      <span>{{ __('beneficiary_projects.add') }}</span>
    </a>
    </div>
  </div>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="overflow-x-auto">
      <table class="w-full">
        <thead>
          <tr class="border-b border-gray-100 dark:border-gray-800">
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiary_projects.name') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiary_projects.started_on') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiary_projects.ended_on') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiary_projects.families_count') }}</th>
            <th class="px-5 py-4 text-end text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('dashboard.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @forelse ($projects as $project)
            <tr>
              <td class="px-5 py-4 text-theme-sm font-medium text-gray-800 dark:text-white/90">
                {{ $project->name }}
                <span class="ms-2 rounded-full px-2 py-0.5 text-theme-xs font-medium {{ $project->isClosed() ? 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' : 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400' }}">{{ $project->isClosed() ? __('beneficiary_projects.status_closed') : __('beneficiary_projects.status_open') }}</span>
                @if ($project->needLabel() !== '')
                  <p class="mt-1 text-theme-xs text-gray-500">{{ $project->needLabel() }}</p>
                @endif
              </td>
              <td class="px-5 py-4 text-theme-sm text-gray-500">@if ($project->started_on)<span dir="ltr">{{ $project->started_on->toDateString() }}</span>@else—@endif</td>
              <td class="px-5 py-4 text-theme-sm text-gray-500">@if ($project->ended_on)<span dir="ltr">{{ $project->ended_on->toDateString() }}</span>@else—@endif</td>
              <td class="px-5 py-4 text-theme-sm text-gray-500">{{ $project->families_count }}</td>
              <td class="px-5 py-4 text-end">
                <a href="{{ route('dashboard.beneficiary-projects.show', $project) }}"
                  class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                  {{ __('beneficiaries.view') }}
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="px-5 py-12 text-center text-theme-sm text-gray-400">{{ __('beneficiary_projects.empty') }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($projects->hasPages())
      <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">{{ $projects->links() }}</div>
    @endif
  </div>
</div>
@endsection
