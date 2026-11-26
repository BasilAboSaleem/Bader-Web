@extends('layouts.dashboard')

@section('title', $family->head_name . ' — ' . __('dashboard.module.beneficiaries'))

@php
  use App\Models\BeneficiaryAppeal;

  $card = 'rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] lg:p-6';
  $cardTitle = 'mb-4 border-b border-gray-100 pb-3 text-base font-semibold text-gray-900 dark:border-gray-800 dark:text-white';
  $label = 'text-theme-xs text-gray-500 dark:text-gray-400';
  $value = 'mt-0.5 text-theme-sm font-medium text-gray-800 dark:text-white/90';
  $matchedHead = in_array('head', $matchedRoles, true);
  $matchedWife = in_array('wife', $matchedRoles, true);
  $leadWithWife = $matchedWife && ! $matchedHead && filled($family->wife_name);
  $title = $leadWithWife ? $family->wife_name : $family->head_name;
  $titleId = $leadWithWife ? $family->wife_national_id : $family->national_id;
  $titleRole = $leadWithWife ? 'wife' : 'head';
  $benefits = $family->appeals->where('status', BeneficiaryAppeal::STATUS_DISBURSED);
  $statusTone = [
      BeneficiaryAppeal::STATUS_WAITING => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300',
      BeneficiaryAppeal::STATUS_FIELD_RESEARCH => 'bg-warning-50 text-warning-700 dark:bg-warning-500/10 dark:text-warning-400',
      BeneficiaryAppeal::STATUS_DISBURSED => 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400',
      BeneficiaryAppeal::STATUS_REJECTED => 'bg-error-50 text-error-600 dark:bg-error-500/10 dark:text-error-400',
  ];
  $household = [
      [__('beneficiaries.family_type'), $family->family_type ? __('beneficiaries.family_type.'.$family->family_type) : null],
      [__('beneficiaries.family_size'), $family->family_size],
      [__('beneficiaries.phone'), $family->phone, true],
      [__('beneficiaries.residence_status'), $family->residence_status ? __('beneficiaries.residence_status.'.$family->residence_status) : null],
      [__('beneficiaries.area'), $family->area ? __('beneficiaries.area.'.$family->area) : null],
      [__('beneficiaries.original_residence'), $family->original_residence ? __('beneficiaries.area.'.$family->original_residence) : null],
      [__('beneficiaries.displacement_type'), $family->displacement_type ? __('beneficiaries.displacement_type.'.$family->displacement_type) : null],
      [__('beneficiaries.shelter'), $family->shelter],
  ];
@endphp

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0">
      <a href="{{ route('dashboard.beneficiaries.index', ['q' => $term]) }}" class="text-theme-xs text-gray-500 hover:text-brand-500">{{ __('dashboard.module.beneficiaries') }}</a>
      <h1 class="mt-1 text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ $title }}</h1>
      <p class="mt-2 flex flex-wrap items-center gap-2 text-theme-sm text-gray-600 dark:text-gray-300">
        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-theme-xs font-medium text-gray-700 dark:bg-white/10 dark:text-gray-300">{{ __('beneficiaries.role.'.$titleRole) }}</span>
        @if ($titleId)
          <span class="font-medium" dir="ltr">{{ $titleId }}</span>
        @endif
        @if ($family->family_type)
          <span class="text-theme-xs text-gray-500">{{ __('beneficiaries.family_type.'.$family->family_type) }}</span>
        @endif
        @if ($family->area)
          <span class="text-theme-xs text-gray-500">{{ __('beneficiaries.area.'.$family->area) }}</span>
        @endif
      </p>
    </div>
    <div class="flex gap-2">
      <a href="{{ route('dashboard.beneficiaries.edit', $family) }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('dashboard.edit') }}</a>
      <form method="POST" action="{{ route('dashboard.beneficiaries.destroy', $family) }}" onsubmit="return confirm('{{ __('dashboard.confirm_delete') }}')">
        @csrf
        @method('DELETE')
        <button type="submit" class="inline-flex h-10 items-center rounded-lg border border-error-200 bg-error-50 px-4 text-theme-sm font-medium text-error-600">{{ __('dashboard.delete') }}</button>
      </form>
    </div>
  </div>

  @if (session('status'))
    <div class="rounded-xl border border-success-500/20 bg-success-50 p-4 text-theme-sm font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
  @endif

  <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <section class="{{ $card }} {{ $matchedHead ? 'ring-2 ring-brand-500' : '' }}">
      <div class="mb-4 flex items-center justify-between gap-3 border-b border-gray-100 pb-3 dark:border-gray-800">
        <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('beneficiaries.role.head') }}</h2>
        @if ($matchedHead)
          <span class="rounded-full bg-brand-500 px-2.5 py-1 text-theme-xs font-medium text-white">{{ __('beneficiaries.search_hit') }}</span>
        @endif
      </div>
      <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ $family->head_name }}</p>
      <p class="{{ $label }} mt-2">{{ __('beneficiaries.national_id') }}</p>
      <p class="{{ $value }}"><span dir="ltr">{{ $family->national_id }}</span></p>
    </section>

    <section class="{{ $card }} {{ $matchedWife ? 'ring-2 ring-brand-500' : '' }}">
      <div class="mb-4 flex items-center justify-between gap-3 border-b border-gray-100 pb-3 dark:border-gray-800">
        <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('beneficiaries.role.wife') }}</h2>
        @if ($matchedWife)
          <span class="rounded-full bg-brand-500 px-2.5 py-1 text-theme-xs font-medium text-white">{{ __('beneficiaries.search_hit') }}</span>
        @endif
      </div>
      @if ($family->wife_name || $family->wife_national_id)
        <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ $family->wife_name ?: '—' }}</p>
        <p class="{{ $label }} mt-2">{{ __('beneficiaries.wife_national_id') }}</p>
        <p class="{{ $value }}"><span dir="ltr">{{ $family->wife_national_id ?: '—' }}</span></p>
      @else
        <p class="text-theme-sm text-gray-400">—</p>
      @endif
    </section>
  </div>

  <section class="{{ $card }}">
    <h2 class="{{ $cardTitle }}">{{ __('beneficiaries.household') }}</h2>
    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
      @foreach ($household as $item)
        @php [$itemLabel, $itemValue] = $item; $ltr = $item[2] ?? false; @endphp
        <div>
          <dt class="{{ $label }}">{{ $itemLabel }}</dt>
          <dd @class([$value, 'text-gray-400' => $itemValue === null || $itemValue === ''])>@if ($ltr && $itemValue !== null && $itemValue !== '')<span dir="ltr">{{ $itemValue }}</span>@else{{ $itemValue !== null && $itemValue !== '' ? $itemValue : '—' }}@endif</dd>
        </div>
      @endforeach
    </dl>
  </section>

  <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
    <section class="{{ $card }}">
      <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3 dark:border-gray-800">
        <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('beneficiaries.appeal.heading') }}</h2>
        <a href="{{ route('dashboard.beneficiaries.appeals.create', $family) }}" class="inline-flex h-10 items-center rounded-lg bg-brand-500 px-4 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiaries.appeal.add') }}</a>
      </div>

      @if ($benefits->isNotEmpty())
        <div class="mb-4 rounded-xl border border-success-500/20 bg-success-50 p-4 dark:bg-success-500/10">
          <h3 class="text-theme-sm font-bold text-success-700">{{ __('beneficiaries.appeal.benefits') }}</h3>
          <ul class="mt-2 space-y-1 text-theme-sm text-success-700">
            @foreach ($benefits as $benefit)
              <li>{{ __('beneficiaries.appeal.benefit_line', ['item' => $benefit->disbursement, 'need' => $benefit->needLabel(), 'date' => $benefit->disbursed_on?->toDateString()]) }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="divide-y divide-gray-100 dark:divide-gray-800">
      @forelse ($family->appeals as $appeal)
        <div class="flex flex-wrap items-start justify-between gap-3 py-3 first:pt-0">
          <div class="min-w-0 text-theme-sm">
            <div class="flex flex-wrap gap-1.5">
              @foreach ($appeal->selectedNeeds() as $need)
                <span class="rounded-full bg-gray-100 px-2.5 py-1 text-theme-xs font-medium text-gray-700 dark:bg-white/10 dark:text-gray-200">{{ __('beneficiaries.appeal.need.'.$need) }}</span>
              @endforeach
            </div>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-theme-xs text-gray-500">
              <span dir="ltr">{{ $appeal->appealed_on?->toDateString() }}</span>
              <span class="rounded-full px-2 py-0.5 font-medium {{ $statusTone[$appeal->status] ?? $statusTone[BeneficiaryAppeal::STATUS_WAITING] }}">{{ __('beneficiaries.appeal.status.'.$appeal->status) }}</span>
            </p>
            @if ($appeal->status === BeneficiaryAppeal::STATUS_REJECTED && $appeal->rejection_reason)
              <p class="mt-1 text-theme-xs text-gray-600 dark:text-gray-300">{{ $appeal->rejection_reason }}</p>
            @endif
          </div>
          <div class="flex gap-2">
            <a href="{{ route('dashboard.beneficiaries.appeals.edit', [$family, $appeal]) }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('dashboard.edit') }}</a>
            <form method="POST" action="{{ route('dashboard.beneficiaries.appeals.destroy', [$family, $appeal]) }}" onsubmit="return confirm('{{ __('dashboard.confirm_delete') }}')">
              @csrf
              @method('DELETE')
              <button type="submit" class="inline-flex items-center rounded-lg border border-error-200 bg-error-50 px-3 py-2 text-theme-xs font-medium text-error-600">{{ __('dashboard.delete') }}</button>
            </form>
          </div>
        </div>
      @empty
        <p class="text-theme-sm text-gray-400">{{ __('beneficiaries.appeal.empty') }}</p>
      @endforelse
      </div>
    </section>

    <section class="{{ $card }}">
      <h2 class="{{ $cardTitle }}">{{ __('beneficiary_projects.family_projects') }}</h2>
      <div class="divide-y divide-gray-100 dark:divide-gray-800">
      @forelse ($family->projects as $project)
        <div class="flex flex-wrap items-center justify-between gap-2 py-3 first:pt-0">
          <a href="{{ route('dashboard.beneficiary-projects.show', $project) }}" class="text-theme-sm font-medium text-gray-800 hover:text-brand-500 dark:text-white/90">{{ $project->name }}</a>
          <span class="rounded-full bg-gray-100 px-2.5 py-1 text-theme-xs font-medium text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ __('beneficiary_projects.receipt.'.$project->pivot->receipt_status) }}</span>
        </div>
      @empty
        <p class="text-theme-sm text-gray-400">{{ __('beneficiary_projects.family_projects_empty') }}</p>
      @endforelse
      </div>
    </section>
  </div>
</div>
@endsection
