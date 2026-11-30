@extends('layouts.dashboard')

@section('title', __('beneficiaries.import.preview_title') . ' — ' . __('brand.name'))

@section('content')
<div class="space-y-6">
  <div>
    <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ __('beneficiaries.import.preview_title') }}</h1>
    <p class="mt-1 text-theme-sm text-gray-500">{{ __('beneficiaries.import.preview_intro') }}</p>
  </div>

  <section class="rounded-2xl border border-error-200 bg-white p-5 dark:border-error-500/20 dark:bg-white/[0.03]">
    <h2 id="beneficiary-reject-heading" class="font-bold text-error-700" data-template="{{ __('beneficiaries.import.rejected', ['count' => ':count']) }}">{{ __('beneficiaries.import.rejected', ['count' => count($preview['reject'])]) }}</h2>
    <p id="beneficiary-reject-empty" @class(['mt-2 text-theme-sm text-gray-500', 'hidden' => $preview['reject'] !== []])>{{ __('beneficiaries.import.none') }}</p>
    <ul id="beneficiary-reject-list" @class(['mt-3 space-y-2 text-theme-sm text-gray-700 dark:text-gray-300', 'hidden' => $preview['reject'] === []])>
      @foreach ($preview['reject'] as $row)
        @php($rowLabel = __('beneficiaries.import.row', ['line' => $row['line'], 'name' => $row['name'], 'id' => $row['national_id']]))
        <li class="flex flex-wrap items-center justify-between gap-2" data-line="{{ $row['line'] }}" data-label="{{ $rowLabel }}">
          <span>{{ $rowLabel }} — {{ $row['reason'] }}</span>
          @if ($row['can_accept'] ?? false)
            <button type="button" class="beneficiary-accept inline-flex h-8 shrink-0 items-center rounded-lg border border-error-300 px-3 text-theme-xs font-medium text-error-700 hover:bg-error-50">{{ __('beneficiaries.import.accept') }}</button>
          @endif
        </li>
      @endforeach
    </ul>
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
    <h2 id="beneficiary-ready-heading" class="font-bold text-gray-900 dark:text-white" data-template="{{ __('beneficiaries.import.ready', ['count' => ':count']) }}">{{ __('beneficiaries.import.ready', ['count' => count($preview['create'])]) }}</h2>
    <p id="beneficiary-ready-empty" @class(['mt-2 text-theme-sm text-gray-500', 'hidden' => $preview['create'] !== []])>{{ __('beneficiaries.import.none') }}</p>
    <ul id="beneficiary-ready-list" @class(['mt-3 space-y-1 text-theme-sm text-gray-700 dark:text-gray-300', 'hidden' => $preview['create'] === []])>
      @foreach ($preview['create'] as $row)
        <li>
          {{ __('beneficiaries.import.row', ['line' => $row['line'], 'name' => $row['data']['head_name'], 'id' => $row['data']['national_id']]) }}
          @if ($row['appeal'])
            <span class="text-gray-500">— {{ __('beneficiaries.appeal.will_record', ['need' => __('beneficiaries.appeal.need.'.$row['appeal']['need']), 'status' => __('beneficiaries.appeal.status.'.$row['appeal']['status'])]) }}</span>
          @endif
        </li>
      @endforeach
    </ul>
  </section>

  <div class="flex flex-wrap gap-3">
    @php($importHasWork = $preview['create'] !== [] || collect($preview['link'])->contains(fn ($row) => $row['appeal'] !== null))
    <form id="beneficiary-import-confirm" method="POST" action="{{ route('dashboard.beneficiaries.import.confirm') }}" @class(['hidden' => ! $importHasWork])>
      @csrf
      <input type="hidden" name="token" value="{{ $preview['token'] }}">
      <div id="beneficiary-accept-lines"></div>
      <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-brand-500 px-5 text-theme-sm font-medium text-white hover:bg-brand-600">{{ __('beneficiaries.import.confirm') }}</button>
    </form>
    <a href="{{ route('dashboard.beneficiaries.import') }}" class="inline-flex h-11 items-center rounded-lg border border-gray-300 px-4 text-theme-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">{{ __('beneficiaries.import.back') }}</a>
  </div>
</div>
<script>
  document.querySelectorAll('.beneficiary-accept').forEach((button) => {
    button.addEventListener('click', () => {
      const item = button.closest('li');
      const readyList = document.getElementById('beneficiary-ready-list');
      const rejectList = document.getElementById('beneficiary-reject-list');

      if (!item || !readyList || !rejectList) {
        return;
      }

      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'accept_lines[]';
      input.value = item.dataset.line || '';
      document.getElementById('beneficiary-accept-lines').appendChild(input);

      item.textContent = item.dataset.label || '';
      item.className = '';
      readyList.appendChild(item);
      readyList.classList.remove('hidden');
      document.getElementById('beneficiary-ready-empty').classList.add('hidden');
      document.getElementById('beneficiary-import-confirm').classList.remove('hidden');

      const rejectCount = rejectList.children.length;
      rejectList.classList.toggle('hidden', rejectCount === 0);
      document.getElementById('beneficiary-reject-empty').classList.toggle('hidden', rejectCount !== 0);

      const rejectHeading = document.getElementById('beneficiary-reject-heading');
      const readyHeading = document.getElementById('beneficiary-ready-heading');
      rejectHeading.textContent = rejectHeading.dataset.template.replace(':count', String(rejectCount));
      readyHeading.textContent = readyHeading.dataset.template.replace(':count', String(readyList.children.length));
    });
  });
</script>
@endsection
