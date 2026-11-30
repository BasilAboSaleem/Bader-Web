@extends('reports.layouts.print')

@section('print_styles')
  .sheet { max-width: 210mm; }
  table.sheet-table { width: 100%; table-layout: fixed; font-size: 8pt; }
  table.sheet-table th, table.sheet-table td { padding: 1.2mm 1mm; line-height: 1.25; overflow-wrap: anywhere; }
  table.sheet-table th.col-index, table.sheet-table td.col-index { width: 6mm; padding-inline: .4mm; overflow-wrap: normal; }
  table.sheet-table th.col-name, table.sheet-table td.col-name,
  table.sheet-table th.col-phone, table.sheet-table td.col-phone,
  table.sheet-table th.col-started, table.sheet-table td.col-started { white-space: nowrap; overflow-wrap: normal; word-break: keep-all; }
  table.sheet-table th.col-sponsor, table.sheet-table td.col-sponsor { white-space: normal; overflow-wrap: normal; word-break: keep-all; }
  @media print {
    @page { size: A4 portrait; margin: 4mm; }
    html, body { height: auto; overflow: visible; }
    .sheet { height: auto; display: block; }
    .brand { padding-bottom: 1.5mm; margin-bottom: 1.5mm; }
    .brand img { height: 32px; }
    .brand h1 { font-size: 12pt; }
    .brand p { font-size: 9pt; }
    .finance-one-page { display: block; }
    .sheet-body { overflow: visible; }
    .sheet-banner, .sheet-sub { padding: 1.6mm; font-size: 10pt; }
    table.sheet-table { height: auto; font-size: 8.25pt; }
    table.sheet-table th, table.sheet-table td { padding: .3mm .3mm; }
    table.sheet-table th.col-started, table.sheet-table td.col-started { padding-inline: .2mm; font-size: 7.5pt; }
    .totals { position: relative; z-index: 1; margin: 1.2mm 0 0; font-size: 10pt; text-align: center; background: #fff; }
    .report-footer { position: fixed; left: 12mm; bottom: 42mm; float: none; clear: none; margin: 0; width: 72px; height: 72px; }
    .report-footer .report-seal { width: 72px; height: 72px; transform: none !important; }
  }
@endsection

@section('title', __('sponsors.report.finance_period'))

@section('subtitle')
  {{ __('sponsors.report.project_title') }}
@endsection

@section('content')
  <div class="finance-one-page">
    @include('reports.partials.month-spreadsheet', [
        'year' => $year,
        'month' => $month,
        'rows' => $rows,
        'print' => true,
        'audience' => $audience ?? null,
    ])
  </div>
  <script>
    function fitFinanceReportToOnePage() {
      const page = document.querySelector('.finance-one-page');

      if (!page) {
        return;
      }

      page.style.transform = 'none';
      const millimeter = 96 / 25.4;
      const pageHeight = 270 * millimeter;
      const pageWidth = 202 * millimeter;
      const scale = Math.min(1, pageHeight / page.scrollHeight, pageWidth / page.scrollWidth);

      if (scale < 1) {
        page.style.transformOrigin = 'top center';
        page.style.transform = 'scale(' + scale + ')';
      }
    }

    window.addEventListener('beforeprint', fitFinanceReportToOnePage);
    window.addEventListener('afterprint', function () {
      const page = document.querySelector('.finance-one-page');

      if (page) {
        page.style.transform = '';
      }
    });
  </script>
@endsection
