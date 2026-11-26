@extends('layouts.dashboard')

@section('title', $project->name . ' — ' . __('dashboard.module.beneficiary_projects'))

@php
  $inputClass = 'h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-theme-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
  $labelClass = 'mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400';
@endphp

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <div class="flex flex-wrap items-center gap-2">
        <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ $project->name }}</h1>
        <span class="rounded-full px-2.5 py-1 text-theme-xs font-medium {{ $project->isClosed() ? 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' : 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400' }}">{{ $project->isClosed() ? __('beneficiary_projects.status_closed') : __('beneficiary_projects.status_open') }}</span>
      </div>
      <a href="{{ route('dashboard.beneficiary-projects.index') }}" class="mt-1 inline-block text-theme-xs text-gray-500 hover:text-brand-500">{{ __('dashboard.module.beneficiary_projects') }}</a>
    </div>
    <div class="flex gap-2">
      <a href="{{ route('dashboard.beneficiary-projects.edit', $project) }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('dashboard.edit') }}</a>
      <form method="POST" action="{{ route('dashboard.beneficiary-projects.destroy', $project) }}" onsubmit="return confirm('{{ __('dashboard.confirm_delete') }}')">
        @csrf
        @method('DELETE')
        <button type="submit" class="inline-flex h-10 items-center rounded-lg border border-error-200 bg-error-50 px-4 text-theme-sm font-medium text-error-600">{{ __('dashboard.delete') }}</button>
      </form>
    </div>
  </div>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700">{{ session('status') }}</div>
  @endif

  @if ($errors->any())
    <div class="rounded-xl border border-error-500/20 bg-error-50 p-4 text-theme-sm text-error-700">
      <ul class="list-disc space-y-1 ps-5">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
    <dl class="flex flex-wrap justify-start gap-x-10 gap-y-4">
      <div>
        <dt class="text-theme-xs text-gray-500">{{ __('beneficiary_projects.started_on') }}</dt>
        <dd class="mt-1 text-theme-sm font-medium text-gray-800 dark:text-white/90">@if ($project->started_on)<span dir="ltr">{{ $project->started_on->toDateString() }}</span>@else—@endif</dd>
      </div>
      <div>
        <dt class="text-theme-xs text-gray-500">{{ __('beneficiary_projects.ended_on') }}</dt>
        <dd class="mt-1 text-theme-sm font-medium text-gray-800 dark:text-white/90">@if ($project->ended_on)<span dir="ltr">{{ $project->ended_on->toDateString() }}</span>@else—@endif</dd>
      </div>
    </dl>
    <a href="{{ $project->drive_url }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-block text-theme-sm font-medium text-brand-500 hover:text-brand-600" dir="ltr">{{ __('beneficiary_projects.open_drive') }}</a>
    @if ($project->note)
      <p class="mt-3 text-theme-sm text-gray-600 dark:text-gray-300">{{ $project->note }}</p>
    @endif
    @if ($project->started_on === null)
      <p class="mt-5 border-t border-gray-100 pt-5 text-theme-sm text-gray-500 dark:border-gray-800">{{ __('beneficiary_projects.needs_start') }}</p>
    @elseif (! $project->isClosed())
      <form method="POST" action="{{ route('dashboard.beneficiary-projects.close', $project) }}" class="mt-5 flex flex-wrap items-end justify-start gap-3 border-t border-gray-100 pt-5 dark:border-gray-800">
        @csrf
        <div class="w-full sm:w-56">
          <label for="ended_on" class="{{ $labelClass }}">{{ __('beneficiary_projects.ended_on') }} <span class="text-error-500">*</span></label>
          <input type="date" id="ended_on" name="ended_on" value="{{ old('ended_on') }}" required class="{{ $inputClass }} text-end">
        </div>
        <button type="submit" class="inline-flex h-11 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('beneficiary_projects.close') }}</button>
        <p class="w-full text-theme-xs text-gray-500">{{ __('beneficiary_projects.close_hint') }}</p>
      </form>
    @endif
  </section>

  <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
    <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ __('beneficiary_projects.reports') }}</h2>
    <p class="mt-1 text-theme-sm text-gray-500">{{ __('beneficiary_projects.reports_intro') }}</p>
    <div class="mt-4 flex flex-wrap gap-3">
      <a href="{{ route('dashboard.beneficiary-projects.reports.roster', $project) }}" target="_blank" rel="noopener" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiary_projects.report_print') }}</a>
      <a href="{{ route('dashboard.beneficiary-projects.reports.roster.export', $project) }}" class="inline-flex h-11 items-center rounded-lg border border-gray-300 bg-white px-5 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('beneficiary_projects.report_excel') }}</a>
    </div>
  </section>

  <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
    <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ __('beneficiary_projects.attach_title') }}</h2>
    <p class="mt-1 text-theme-sm text-gray-500">{{ __('beneficiary_projects.attach_intro') }}</p>
    <form method="POST" action="{{ route('dashboard.beneficiary-projects.assign.preview', $project) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
      @csrf
      <div>
        <label for="national_ids" class="{{ $labelClass }}">{{ __('beneficiary_projects.ids') }}</label>
        <textarea id="national_ids" name="national_ids" rows="4" class="{{ $inputClass }} h-auto" dir="ltr" placeholder="{{ __('beneficiary_projects.ids_placeholder') }}">{{ old('national_ids') }}</textarea>
      </div>
      <div>
        <label for="file" class="{{ $labelClass }}">{{ __('beneficiary_projects.file') }}</label>
        <input type="file" id="file" name="file" accept=".xlsx,.csv,.txt" class="{{ $inputClass }}">
      </div>
      <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiary_projects.preview') }}</button>
    </form>
  </section>

  <section class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="flex flex-wrap items-end justify-between gap-3 px-5 pt-5">
      <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ __('beneficiary_projects.attached_list', ['count' => $families->count()]) }}</h2>
      @if ($families->isNotEmpty())
        <label class="w-full sm:max-w-xs">
          <span class="{{ $labelClass }}">{{ __('beneficiary_projects.linked_search') }}</span>
          <input type="search" data-linked-filter autocomplete="off" placeholder="{{ __('beneficiary_projects.linked_search_placeholder') }}" class="{{ $inputClass }}">
        </label>
      @endif
    </div>
    <div class="mt-3 overflow-x-auto">
      <table class="w-full">
        <thead>
          <tr class="border-b border-gray-100 dark:border-gray-800">
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiaries.head_name') }}</th>
            <th class="px-5 py-4 text-center text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiaries.national_id') }}</th>
            <th class="px-5 py-4 text-start text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('beneficiary_projects.receipt_status') }}</th>
            <th class="px-5 py-4 text-end text-theme-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('dashboard.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @forelse ($families as $family)
            <tr data-family-find="{{ mb_strtolower(trim($family->head_name.' '.$family->wife_name.' '.$family->national_id.' '.$family->wife_national_id)) }}">
              <td class="px-5 py-4 text-theme-sm font-medium text-gray-800 dark:text-white/90">
                <a href="{{ route('dashboard.beneficiaries.show', $family) }}" class="hover:text-brand-500">{{ $family->head_name }}</a>
              </td>
              <td class="px-5 py-4 text-center text-theme-sm text-gray-600 dark:text-gray-300"><span dir="ltr">{{ $family->national_id }}</span></td>
              <td class="px-5 py-4" colspan="2">
                <form method="POST" action="{{ route('dashboard.beneficiary-projects.families.receipt', [$project, $family]) }}" class="flex flex-wrap items-end justify-end gap-2">
                  @csrf
                  @method('PATCH')
                  <label class="min-w-36">
                    <span class="mb-1 block text-theme-xs text-gray-500">{{ __('beneficiary_projects.receipt_status') }}</span>
                    <select name="receipt_status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-theme-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                      @foreach (\App\Models\BeneficiaryProjectFamily::RECEIPT_STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('receipt_status', $family->pivot->receipt_status) === $status)>{{ __('beneficiary_projects.receipt.'.$status) }}</option>
                      @endforeach
                    </select>
                  </label>
                  <label class="min-w-40 flex-1">
                    <span class="mb-1 block text-theme-xs text-gray-500">{{ __('beneficiary_projects.receipt_note') }}</span>
                    <input type="text" name="receipt_note" value="{{ old('receipt_note', $family->pivot->receipt_note) }}" maxlength="2000" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-theme-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                  </label>
                  <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-brand-500 px-3 text-theme-xs font-medium text-white hover:bg-brand-600">{{ __('beneficiary_projects.receipt_save') }}</button>
                  <a href="{{ route('dashboard.beneficiaries.edit', $family) }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-3 text-theme-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('beneficiary_projects.edit_family') }}</a>
                </form>
                <form method="POST" action="{{ route('dashboard.beneficiary-projects.families.detach', [$project, $family]) }}" class="mt-2 text-end">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="inline-flex items-center rounded-lg border border-error-200 bg-error-50 px-3 py-2 text-theme-xs font-medium text-error-600">{{ __('beneficiary_projects.detach') }}</button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="px-5 py-12 text-center text-theme-sm text-gray-400">{{ __('beneficiary_projects.none_attached') }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <p class="px-5 py-4 text-theme-sm text-gray-400" data-linked-empty hidden>{{ __('beneficiary_projects.linked_no_match') }}</p>
  </section>
  @if ($families->isNotEmpty())
    <script>
      (function () {
        var input = document.querySelector('[data-linked-filter]');
        var rows = Array.prototype.slice.call(document.querySelectorAll('[data-family-find]'));
        var empty = document.querySelector('[data-linked-empty]');
        if (!input) return;
        var digits = { '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9', '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9' };
        var normalize = function (value) {
          return String(value || '').toLowerCase().replace(/[٠-٩۰-۹]/g, function (digit) { return digits[digit] || digit; }).replace(/\s+/g, '');
        };
        var apply = function () {
          var term = normalize(input.value);
          var shown = 0;
          rows.forEach(function (row) {
            var match = term === '' || normalize(row.getAttribute('data-family-find')).indexOf(term) !== -1;
            row.hidden = !match;
            if (match) shown += 1;
          });
          if (empty) empty.hidden = shown !== 0;
        };
        input.addEventListener('input', apply);
      })();
    </script>
  @endif
</div>
@endsection
