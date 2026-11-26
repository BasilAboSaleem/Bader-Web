<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\BeneficiaryFamily;
use App\Models\BeneficiaryProject;
use App\Models\BeneficiaryProjectFamily;
use App\Support\SimpleSpreadsheet;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class BeneficiaryProjectReportController extends Controller
{
    public function roster(BeneficiaryProject $beneficiaryProject): View
    {
        $families = $this->families($beneficiaryProject);

        return view('reports.beneficiary-project-roster', [
            'project' => $beneficiaryProject,
            'families' => $families,
            'counts' => $this->counts($families),
        ]);
    }

    public function export(BeneficiaryProject $beneficiaryProject): Response
    {
        $rows = $this->families($beneficiaryProject)
            ->map(fn (BeneficiaryFamily $family): array => [
                $family->head_name,
                $family->national_id,
                __('beneficiary_projects.receipt.'.$family->pivot->receipt_status),
                $family->pivot->receipt_date?->toDateString() ?? '',
            ])
            ->all();

        $bytes = SimpleSpreadsheet::xlsxBytes([
            __('beneficiaries.head_name'),
            __('beneficiaries.national_id'),
            __('beneficiary_projects.receipt_status'),
            __('beneficiary_projects.receipt_date'),
        ], $rows, __('beneficiary_projects.report_sheet'));

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="bader-project-'.$beneficiaryProject->id.'-roster.xlsx"',
        ]);
    }

    /**
     * @return Collection<int, BeneficiaryFamily>
     */
    private function families(BeneficiaryProject $project): Collection
    {
        return $project->families()->orderBy('head_name')->get();
    }

    /**
     * @param  Collection<int, BeneficiaryFamily>  $families
     * @return array{total: int, received: int, absent: int, waiting: int}
     */
    private function counts(Collection $families): array
    {
        $status = fn (string $value): int => $families
            ->filter(fn (BeneficiaryFamily $family): bool => $family->pivot->receipt_status === $value)
            ->count();

        return [
            'total' => $families->count(),
            'received' => $status(BeneficiaryProjectFamily::RECEIPT_RECEIVED),
            'absent' => $status(BeneficiaryProjectFamily::RECEIPT_ABSENT),
            'waiting' => $status(BeneficiaryProjectFamily::RECEIPT_WAITING),
        ];
    }
}
