@php
  use Carbon\CarbonImmutable;

  $print = $print ?? false;
  $monthLabel = CarbonImmutable::create($year, $month, 1)->translatedFormat('F Y');
  $th = $print ? '' : 'px-2 py-2 text-center align-middle text-theme-xs font-semibold text-gray-500 dark:text-gray-400';
  $td = $print ? '' : 'px-2 py-2 text-center align-middle text-theme-xs text-gray-700 dark:text-gray-300';
  $money = fn (?float $amount, string $currency): string => $amount === null
      ? '—'
      : number_format($amount, $amount == floor($amount) ? 0 : 2);
  $manage = ($manage ?? false) && ! $print;
  $columns = $manage ? 11 : 10;
  $audience = $audience ?? null;
  $groupId = $groupId ?? null;
  $reportTotal = round((float) $rows->sum(function (array $row): float {
      if (array_key_exists('count_in_total', $row)) {
          return $row['count_in_total'] ? (float) $row['month_amount'] : 0;
      }

      if (filled($row['prepaid_until'] ?? null)) {
          return 0;
      }

      return (float) $row['month_amount'];
  }), 2);
@endphp

<style>
  table.finance-month th.col-index,
  table.finance-month td.col-index { width: 1.5rem; max-width: 1.75rem; white-space: nowrap; padding-inline: .2rem; }
  table.finance-month th.col-name,
  table.finance-month td.col-name { white-space: nowrap; max-width: 16rem; }
  table.finance-month th.col-started,
  table.finance-month td.col-started { white-space: nowrap; min-width: 8.5rem; }
  table.finance-month th.col-sponsor,
  table.finance-month td.col-sponsor { min-width: 11rem; white-space: normal; }
  table.sheet-table col.col-index { width: 6mm; }
  table.sheet-table col.col-name { width: 52mm; }
  table.sheet-table col.col-phone { width: 17mm; }
  table.sheet-table col.col-started { width: 22mm; }
  table.sheet-table col.col-sponsor { width: 42mm; }
  table.finance-month th.col-phone,
  table.finance-month td.col-phone { white-space: nowrap; }
  table.sheet-table th.col-name,
  table.sheet-table td.col-name,
  table.sheet-table th.col-phone,
  table.sheet-table td.col-phone,
  table.sheet-table th.col-started,
  table.sheet-table td.col-started { white-space: nowrap; overflow-wrap: normal; word-break: keep-all; }
  table.sheet-table th.col-sponsor,
  table.sheet-table td.col-sponsor { white-space: normal; overflow-wrap: normal; word-break: keep-all; }
</style>

@if ($print)
  <div class="sheet-banner">{{ __('sponsors.report.project_title') }}</div>
  <div class="sheet-sub">{{ __('sponsors.report.month_statement', ['month' => $monthLabel]) }}</div>
@else
  <p class="text-theme-sm font-medium text-gray-700 dark:text-gray-300">
    {{ __('sponsors.report.month_statement', ['month' => $monthLabel]) }}
    — {{ __('sponsors.report.cases_count', ['count' => $rows->count()]) }}
    @if ($audience)
      — {{ $audience }}
    @endif
  </p>
@endif

<div @class(['overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]' => ! $print, 'sheet-body' => $print])>
  <table @class(['finance-month w-full' => ! $print, 'sheet-table finance-month' => $print])>
    @if ($print)
      <colgroup>
        <col class="col-index">
        <col class="col-name">
        <col style="width:17mm">
        <col class="col-phone">
        <col style="width:9mm">
        <col style="width:12mm">
        <col class="col-started">
        <col style="width:11mm">
        <col style="width:12mm">
        <col class="col-sponsor">
      </colgroup>
    @endif
    <thead>
      @if ($print)
        <tr class="group-head">
          <th rowspan="2" class="col-index">#</th>
          <th colspan="5">{{ __('sponsors.report.basic_data') }}</th>
          <th rowspan="2" class="col-started">{{ __('sponsors.report.col.started_at') }}</th>
          <th rowspan="2" class="amount-col">{{ __('sponsors.report.col.month_amount') }}</th>
          <th rowspan="2">{{ __('sponsors.report.col.paid_on') }}</th>
          <th rowspan="2" class="col-sponsor">{{ __('sponsors.report.col.sponsor') }}</th>
        </tr>
        <tr class="sub-head">
          <th class="col-name">{{ __('sponsors.report.col.widow_name') }}</th>
          <th>{{ __('sponsors.report.col.national_id') }}</th>
          <th class="col-phone">{{ __('sponsors.report.col.phone') }}</th>
          <th>{{ __('sponsors.report.col.orphans_count') }}</th>
          <th>{{ __('sponsors.report.col.estimated') }}</th>
        </tr>
      @else
        <tr class="border-b border-gray-100 dark:border-gray-800">
          <th class="{{ $th }} col-index">#</th>
          <th class="{{ $th }} col-name">{{ __('sponsors.report.col.widow_name') }}</th>
          <th class="{{ $th }}">{{ __('sponsors.report.col.national_id') }}</th>
          <th class="{{ $th }} col-phone">{{ __('sponsors.report.col.phone') }}</th>
          <th class="{{ $th }}">{{ __('sponsors.report.col.orphans_count') }}</th>
          <th class="{{ $th }}">{{ __('sponsors.report.col.estimated') }}</th>
          <th class="{{ $th }} col-started">{{ __('sponsors.report.col.started_at') }}</th>
          <th class="{{ $th }} bg-orange-50 text-orange-800 dark:bg-orange-500/10 dark:text-orange-300">{{ __('sponsors.report.col.month_amount') }}</th>
          <th class="{{ $th }}">{{ __('sponsors.report.col.paid_on') }}</th>
          <th class="{{ $th }} col-sponsor">{{ __('sponsors.report.col.sponsor') }}</th>
          @if ($manage)
            <th class="{{ $th }}">{{ __('sponsors.report.exclude') }}</th>
          @endif
        </tr>
      @endif
    </thead>
    <tbody @class(['divide-y divide-gray-100 dark:divide-gray-800' => ! $print])>
      @forelse ($rows as $index => $row)
        <tr>
          <td class="{{ $td }} col-index">{{ $index + 1 }}</td>
          <td class="{{ $td }} col-name">{{ $row['case_name'] }}</td>
          <td class="{{ $td }}" dir="ltr">{{ $row['national_id'] }}</td>
          <td class="{{ $td }} col-phone" dir="ltr">{{ $row['phone'] }}</td>
          <td class="{{ $td }}">{{ $row['orphans_count'] }}</td>
          <td class="{{ $td }}" dir="ltr">{{ $money($row['estimated_amount'], $row['currency']) }}</td>
          <td class="{{ $td }} col-started" dir="ltr">{{ $row['started_at'] ?: '—' }}</td>
          <td @class([$td, 'bg-orange-50 font-semibold text-orange-900 dark:bg-orange-500/10 dark:text-orange-200' => ! $print, 'amount-col' => $print]) dir="ltr">
            {{ $money($row['month_amount'], $row['currency']) }}
          </td>
          <td class="{{ $td }}"></td>
          <td class="{{ $td }} col-sponsor">
            {{ $row['sponsor_name'] }}
            @if ($row['prepaid_until'])
              <span @class(['mt-0.5 block text-theme-xs font-semibold text-brand-700 dark:text-brand-300' => ! $print])>{{ __('sponsors.prepaid_period', ['from' => $row['started_at'] ?: '—', 'until' => $row['prepaid_until']]) }}</span>
            @endif
          </td>
          @if ($manage)
            <td class="{{ $td }}">
              <form action="{{ route('dashboard.reports.finance.exclusions.store') }}" method="POST">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">
                <input type="hidden" name="month" value="{{ $month }}">
                <input type="hidden" name="orphan_family_id" value="{{ $row['family']->id }}">
                @if ($groupId)
                  <input type="hidden" name="group" value="{{ $groupId }}">
                @endif
                <button type="submit" class="text-theme-xs font-medium text-error-600 hover:underline">{{ __('sponsors.report.exclude') }}</button>
              </form>
            </td>
          @endif
        </tr>
      @empty
        <tr>
          <td class="{{ $td }}" colspan="{{ $columns }}">{{ __('sponsors.disbursements.empty') }}</td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>

<p @class(['mt-4 text-theme-sm font-semibold text-gray-900 dark:text-white' => ! $print, 'totals' => $print])>
  {{ __('sponsors.disbursements.totals') }}:
  <span dir="ltr">{{ number_format($reportTotal, $reportTotal == floor($reportTotal) ? 0 : 2) }}</span> {{ __('sponsors.currency.OMR') }}
</p>
