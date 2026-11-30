@extends('reports.layouts.print')

@section('title', $project->name.' — '.__('beneficiary_projects.report_print'))

@section('subtitle', __('beneficiary_projects.report_print'))

@section('content')
  <h2>{{ $project->name }}</h2>
  <table class="data">
    <tbody>
      <tr>
        <th>{{ __('beneficiary_projects.report_status') }}</th>
        <td>{{ $project->isClosed() ? __('beneficiary_projects.status_closed') : __('beneficiary_projects.status_open') }}</td>
      </tr>
      <tr>
        <th>{{ __('beneficiary_projects.started_on') }}</th>
        <td>{{ $project->started_on?->toDateString() ?? '—' }}</td>
      </tr>
      <tr>
        <th>{{ __('beneficiary_projects.ended_on') }}</th>
        <td>{{ $project->ended_on?->toDateString() ?? '—' }}</td>
      </tr>
      <tr>
        <th>{{ __('beneficiary_projects.note') }}</th>
        <td>{{ $project->note ?: '—' }}</td>
      </tr>
      <tr>
        <th>{{ __('beneficiary_projects.needs') }}</th>
        <td>{{ $project->needLabel() !== '' ? $project->needLabel() : '—' }}</td>
      </tr>
    </tbody>
  </table>

  <h2>{{ __('beneficiary_projects.report_summary') }}</h2>
  <table class="data">
    <tbody>
      <tr>
        <th>{{ __('beneficiary_projects.report_total') }}</th>
        <td>{{ $counts['total'] }}</td>
      </tr>
      <tr>
        <th>{{ __('beneficiary_projects.receipt.received') }}</th>
        <td>{{ $counts['received'] }}</td>
      </tr>
      <tr>
        <th>{{ __('beneficiary_projects.receipt.absent') }}</th>
        <td>{{ $counts['absent'] }}</td>
      </tr>
      <tr>
        <th>{{ __('beneficiary_projects.receipt.waiting') }}</th>
        <td>{{ $counts['waiting'] }}</td>
      </tr>
    </tbody>
  </table>

  <h2>{{ __('beneficiary_projects.report_print') }}</h2>
  <table class="sheet-table">
    <thead>
      <tr>
        <th>{{ __('beneficiary_projects.report_row') }}</th>
        <th>{{ __('beneficiaries.head_name') }}</th>
        <th>{{ __('beneficiaries.national_id') }}</th>
        <th>{{ __('beneficiary_projects.receipt_status') }}</th>
        <th>{{ __('beneficiary_projects.receipt_date') }}</th>
        <th>{{ __('beneficiary_projects.receipt_note') }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($families as $family)
        <tr>
          <td>{{ $loop->iteration }}</td>
          <td>{{ $family->head_name }}</td>
          <td>{{ $family->national_id }}</td>
          <td>{{ __('beneficiary_projects.receipt.'.$family->pivot->receipt_status) }}</td>
          <td>{{ $family->pivot->receipt_date?->toDateString() ?? '—' }}</td>
          <td>{{ $family->pivot->receipt_note ?: '—' }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="6">{{ __('beneficiary_projects.none_attached') }}</td>
        </tr>
      @endforelse
    </tbody>
  </table>
@endsection
