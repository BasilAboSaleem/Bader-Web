<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\BeneficiaryAppeal;
use App\Support\BeneficiaryBenefitReport;
use App\Support\SimpleSpreadsheet;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BeneficiaryBenefitReportController extends Controller
{
    public function index(Request $request): View
    {
        $requested = (string) $request->query('need', 'tarp');
        $need = in_array($requested, BeneficiaryAppeal::NEEDS, true) ? $requested : 'tarp';
        $rows = BeneficiaryBenefitReport::rows($need);

        return view('dashboard.beneficiary-reports.index', [
            'need' => $need,
            'needs' => BeneficiaryAppeal::NEEDS,
            'count' => $rows->count(),
        ]);
    }

    public function summary(Request $request): Response
    {
        $need = $this->need($request);
        $rows = BeneficiaryBenefitReport::rows($need);

        return $this->download(
            BeneficiaryBenefitReport::summaryHeaders(),
            BeneficiaryBenefitReport::summary($rows),
            $need,
            'summary',
        );
    }

    public function detail(Request $request): Response
    {
        $need = $this->need($request);
        $rows = BeneficiaryBenefitReport::rows($need);

        return $this->download(
            BeneficiaryBenefitReport::detailHeaders(),
            BeneficiaryBenefitReport::detail($rows),
            $need,
            'detail',
        );
    }

    private function need(Request $request): string
    {
        $data = $request->validate([
            'need' => ['required', 'string', Rule::in(BeneficiaryAppeal::NEEDS)],
        ], [], [
            'need' => __('beneficiary_reports.need'),
        ]);

        return $data['need'];
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    private function download(array $headers, array $rows, string $need, string $kind): Response
    {
        $bytes = SimpleSpreadsheet::xlsxBytes($headers, $rows, __('beneficiaries.appeal.need.'.$need), true);

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="bader-benefit-'.$need.'-'.$kind.'.xlsx"',
        ]);
    }
}
