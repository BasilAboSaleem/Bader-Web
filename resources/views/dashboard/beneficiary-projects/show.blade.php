@extends('layouts.dashboard')

@section('title', $project->name . ' — ' . __('dashboard.module.beneficiary_projects'))

@php
  use App\Models\BeneficiaryProjectFamily;

  $inputClass = 'h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-theme-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
  $labelClass = 'mb-1.5 block text-theme-sm font-medium text-gray-700 dark:text-gray-400';
  $card = 'rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]';
  $receiptCounts = [
      BeneficiaryProjectFamily::RECEIPT_RECEIVED => 0,
      BeneficiaryProjectFamily::RECEIPT_WAITING => 0,
      BeneficiaryProjectFamily::RECEIPT_ABSENT => 0,
  ];
  foreach ($families as $linkedFamily) {
      $status = $linkedFamily->pivot->receipt_status;
      if (array_key_exists($status, $receiptCounts)) {
          $receiptCounts[$status]++;
      }
  }
  $receiptBadge = [
      BeneficiaryProjectFamily::RECEIPT_RECEIVED => 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400',
      BeneficiaryProjectFamily::RECEIPT_WAITING => 'bg-warning-50 text-warning-700 dark:bg-warning-500/10 dark:text-warning-400',
      BeneficiaryProjectFamily::RECEIPT_ABSENT => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300',
  ];
@endphp

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
      <div class="flex flex-wrap items-center gap-2">
        <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ $project->name }}</h1>
        <span class="rounded-full px-2.5 py-1 text-theme-xs font-medium {{ $project->isClosed() ? 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' : 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400' }}">{{ $project->isClosed() ? __('beneficiary_projects.status_closed') : __('beneficiary_projects.status_open') }}</span>
        @foreach ($project->selectedNeeds() as $need)
          <span class="rounded-full bg-gray-100 px-2.5 py-1 text-theme-xs font-medium text-gray-700 dark:bg-white/10 dark:text-gray-200">{{ __('beneficiaries.appeal.need.'.$need) }}</span>
        @endforeach
      </div>
      <nav class="mt-1 flex items-center gap-1.5 text-theme-xs text-gray-500 dark:text-gray-400">
        <a href="{{ route('dashboard.beneficiary-projects.index') }}" class="hover:text-brand-500">{{ __('dashboard.module.beneficiary_projects') }}</a>
        <svg class="size-3 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="truncate">{{ $project->name }}</span>
      </nav>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <a href="{{ route('dashboard.beneficiary-projects.reports.roster', $project) }}" target="_blank" rel="noopener" class="inline-flex h-10 items-center rounded-lg bg-brand-500 px-4 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiary_projects.report_print') }}</a>
      <details class="relative">
        <summary class="inline-flex h-10 cursor-pointer list-none items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 [&::-webkit-details-marker]:hidden">{{ __('beneficiary_projects.report_excel') }}</summary>
        <div class="absolute end-0 z-30 mt-2 w-80 rounded-xl border border-gray-200 bg-white p-2 shadow-lg dark:border-gray-700 dark:bg-gray-900">
          <a href="{{ route('dashboard.beneficiary-projects.reports.roster.export', ['beneficiaryProject' => $project, 'kind' => 'short']) }}" class="block rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-white/5">
            <span class="block text-theme-sm font-medium text-gray-800 dark:text-white/90">{{ __('beneficiary_projects.export_short') }}</span>
            <span class="mt-0.5 block text-theme-xs text-gray-500">{{ __('beneficiary_projects.export_short_hint') }}</span>
          </a>
          <a href="{{ route('dashboard.beneficiary-projects.reports.roster.export', ['beneficiaryProject' => $project, 'kind' => 'detail']) }}" class="block rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-white/5">
            <span class="block text-theme-sm font-medium text-gray-800 dark:text-white/90">{{ __('beneficiary_projects.export_detail') }}</span>
            <span class="mt-0.5 block text-theme-xs text-gray-500">{{ __('beneficiary_projects.export_detail_hint') }}</span>
          </a>
        </div>
      </details>
      <a href="{{ route('dashboard.beneficiary-projects.edit', $project) }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('dashboard.edit') }}</a>
      <form method="POST" action="{{ route('dashboard.beneficiary-projects.destroy', $project) }}" onsubmit="return confirm('{{ __('dashboard.confirm_delete') }}')">
        @csrf
        @method('DELETE')
        <button type="submit" class="inline-flex h-10 items-center rounded-lg border border-error-200 bg-error-50 px-4 text-theme-sm font-medium text-error-600 hover:bg-error-100 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400">{{ __('dashboard.delete') }}</button>
      </form>
    </div>
  </div>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  @if ($errors->any())
    <div class="rounded-xl border border-error-500/20 bg-error-50 p-4 text-theme-sm text-error-700 dark:bg-error-500/10 dark:text-error-400" role="alert">
      <ul class="list-disc space-y-1 ps-5">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <section class="{{ $card }} p-5 lg:p-6">
    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
      <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
        <dt class="text-theme-xs text-gray-500">{{ __('beneficiary_projects.report_total') }}</dt>
        <dd class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $families->count() }}</dd>
      </div>
      @foreach ($receiptCounts as $status => $count)
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
          <dt class="text-theme-xs text-gray-500">{{ __('beneficiary_projects.receipt.'.$status) }}</dt>
          <dd class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $count }}</dd>
        </div>
      @endforeach
    </dl>

    <dl class="mt-5 grid grid-cols-1 gap-4 border-t border-gray-100 pt-5 sm:grid-cols-2 dark:border-gray-800">
      <div>
        <dt class="text-theme-xs text-gray-500">{{ __('beneficiary_projects.started_on') }}</dt>
        <dd class="mt-1 text-theme-sm font-medium text-gray-800 dark:text-white/90">@if ($project->started_on)<span dir="ltr">{{ $project->started_on->toDateString() }}</span>@else—@endif</dd>
      </div>
      <div>
        <dt class="text-theme-xs text-gray-500">{{ __('beneficiary_projects.ended_on') }}</dt>
        <dd class="mt-1 text-theme-sm font-medium text-gray-800 dark:text-white/90">@if ($project->ended_on)<span dir="ltr">{{ $project->ended_on->toDateString() }}</span>@else—@endif</dd>
      </div>
    </dl>

    @if (filled($project->drive_url))
      <a href="{{ $project->drive_url }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-brand-500 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800">{{ __('beneficiary_projects.open_drive') }}</a>
    @endif
    @if ($project->note)
      <p class="mt-3 text-theme-sm text-gray-600 dark:text-gray-300">{{ $project->note }}</p>
    @endif

    @if ($project->started_on === null)
      <p class="mt-5 border-t border-gray-100 pt-5 text-theme-sm text-gray-500 dark:border-gray-800">{{ __('beneficiary_projects.needs_start') }}</p>
    @elseif (! $project->isClosed())
      <form method="POST" action="{{ route('dashboard.beneficiary-projects.close', $project) }}" class="mt-5 flex flex-wrap items-end gap-3 border-t border-gray-100 pt-5 dark:border-gray-800">
        @csrf
        <div class="w-full sm:w-56">
          <label for="ended_on" class="{{ $labelClass }}">{{ __('beneficiary_projects.ended_on') }} <span class="text-error-500">*</span></label>
          <input type="date" id="ended_on" name="ended_on" value="{{ old('ended_on') }}" required class="{{ $inputClass }} text-end">
        </div>
        <button type="submit" class="inline-flex h-11 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('beneficiary_projects.close') }}</button>
        <p class="w-full text-theme-xs text-gray-500">{{ __('beneficiary_projects.close_hint') }}</p>
      </form>
    @endif
  </section>

  <section class="{{ $card }}">
    <div class="flex flex-wrap items-end justify-between gap-3 px-5 pt-5 lg:px-6">
      <div>
        <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ __('beneficiary_projects.attached_list', ['count' => $families->count()]) }}</h2>
        <p class="mt-1 text-theme-sm text-gray-500">{{ __('beneficiary_projects.reports_intro') }}</p>
      </div>
      @if ($families->isNotEmpty())
        <label class="w-full sm:max-w-xs">
          <span class="{{ $labelClass }}">{{ __('beneficiary_projects.linked_search') }}</span>
          <input type="search" data-linked-filter autocomplete="off" placeholder="{{ __('beneficiary_projects.linked_search_placeholder') }}" class="{{ $inputClass }}">
        </label>
      @endif
    </div>

    @if ($families->isNotEmpty())
      <div class="px-5 pt-4">
      <form method="POST" action="{{ route('dashboard.beneficiary-projects.receipts.confirm', $project) }}" onsubmit="return confirm('{{ __('beneficiary_projects.receipt_all_confirm') }}')" class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <div class="w-full sm:w-56">
          <label for="received_on" class="{{ $labelClass }}">{{ __('beneficiary_projects.receipt_date') }} <span class="text-error-500">*</span></label>
          <input type="date" id="received_on" name="received_on" value="{{ old('received_on') }}" required class="{{ $inputClass }} text-end">
        </div>
        <div class="w-full sm:min-w-80 sm:flex-1">
          <label for="shared_receipt_note" class="{{ $labelClass }}">{{ __('beneficiary_projects.shared_receipt_note') }} <span class="text-theme-xs font-normal text-gray-400">{{ __('beneficiaries.optional') }}</span></label>
          <input type="text" id="shared_receipt_note" name="shared_receipt_note" value="{{ old('shared_receipt_note', $project->shared_receipt_note) }}" maxlength="2000" class="{{ $inputClass }}">
        </div>
        <button type="submit" class="inline-flex h-11 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-800 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">{{ __('beneficiary_projects.receipt_all') }}</button>
        <p class="w-full text-theme-xs text-gray-500">{{ __('beneficiary_projects.shared_receipt_note_hint') }}</p>
      </form>
      </div>
    @endif

    <div class="mt-4 divide-y divide-gray-100 border-t border-gray-100 dark:divide-gray-800 dark:border-gray-800">
      @forelse ($families as $family)
        <article data-family-find="{{ mb_strtolower(trim($family->head_name.' '.$family->wife_name.' '.$family->national_id.' '.$family->wife_national_id)) }}" class="px-5 py-4 lg:px-6">
          <div class="flex flex-wrap items-center gap-3">
            <div class="w-full shrink-0 sm:w-72">
              <a href="{{ route('dashboard.beneficiaries.show', $family) }}" class="text-theme-sm font-medium text-gray-800 hover:text-brand-500 dark:text-white/90">{{ $family->head_name }}</a>
              <div class="mt-1 flex flex-wrap items-center gap-2">
                <span dir="ltr" class="text-theme-xs text-gray-500">{{ $family->national_id }}</span>
                <span class="rounded-full px-2.5 py-1 text-theme-xs font-medium {{ $receiptBadge[$family->pivot->receipt_status] ?? $receiptBadge[BeneficiaryProjectFamily::RECEIPT_WAITING] }}">{{ __('beneficiary_projects.receipt.'.$family->pivot->receipt_status) }}</span>
                @if (filled($family->pivot->receipt_date))
                  <span dir="ltr" class="text-theme-xs text-gray-500">{{ $family->pivot->receipt_date->toDateString() }}</span>
                @endif
              </div>
            </div>
            <form method="POST" action="{{ route('dashboard.beneficiary-projects.families.receipt', [$project, $family]) }}" class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
              @csrf
              @method('PATCH')
              <label class="min-w-36 flex-1 sm:max-w-xs">
                <span class="sr-only">{{ __('beneficiary_projects.receipt_status') }}</span>
                <select name="receipt_status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-theme-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                  @foreach (BeneficiaryProjectFamily::RECEIPT_STATUSES as $status)
                    <option value="{{ $status }}" @selected(old('receipt_status', $family->pivot->receipt_status) === $status)>{{ __('beneficiary_projects.receipt.'.$status) }}</option>
                  @endforeach
                </select>
              </label>
              <label class="min-w-40 flex-1">
                <span class="sr-only">{{ __('beneficiary_projects.receipt_note') }}</span>
                <input type="text" name="receipt_note" value="{{ old('receipt_note', $family->pivot->receipt_note) }}" maxlength="2000" placeholder="{{ __('beneficiary_projects.receipt_note') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-theme-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
              </label>
              <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-brand-500 px-3 text-theme-xs font-medium text-white hover:bg-brand-600">{{ __('beneficiary_projects.receipt_save') }}</button>
              <a href="{{ route('dashboard.beneficiaries.edit', $family) }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-3 text-theme-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('beneficiary_projects.edit_family') }}</a>
            </form>
            <form method="POST" action="{{ route('dashboard.beneficiary-projects.families.detach', [$project, $family]) }}" onsubmit="return confirm('{{ __('beneficiary_projects.confirm_detach') }}')">
              @csrf
              @method('DELETE')
              <button type="submit" class="inline-flex h-10 items-center rounded-lg border border-error-200 bg-error-50 px-3 text-theme-xs font-medium text-error-600 hover:bg-error-100 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400">{{ __('beneficiary_projects.detach') }}</button>
            </form>
          </div>
        </article>
      @empty
        <p class="px-5 py-12 text-center text-theme-sm text-gray-400">{{ __('beneficiary_projects.none_attached') }}</p>
      @endforelse
    </div>
    <p class="px-5 py-4 text-theme-sm text-gray-400" data-linked-empty hidden>{{ __('beneficiary_projects.linked_no_match') }}</p>
  </section>

  <section class="{{ $card }} p-5 lg:p-6">
    <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ __('beneficiary_projects.attach_title') }}</h2>
    <p class="mt-1 text-theme-sm text-gray-500">{{ __('beneficiary_projects.attach_intro') }}</p>
    <form method="POST" action="{{ route('dashboard.beneficiary-projects.assign.preview', $project) }}" enctype="multipart/form-data" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
      @csrf
      <div class="sm:col-span-2">
        <label for="national_ids" class="{{ $labelClass }}">{{ __('beneficiary_projects.ids') }}</label>
        <textarea id="national_ids" name="national_ids" rows="4" class="{{ $inputClass }} h-auto" dir="ltr" placeholder="{{ __('beneficiary_projects.ids_placeholder') }}">{{ old('national_ids') }}</textarea>
      </div>
      <div>
        <label for="file" class="{{ $labelClass }}">{{ __('beneficiary_projects.file') }}</label>
        <input type="file" id="file" name="file" accept=".xlsx,.csv,.txt" class="{{ $inputClass }} h-auto py-2">
      </div>
      <div class="flex items-end">
        <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiary_projects.preview') }}</button>
      </div>
    </form>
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
