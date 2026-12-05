<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\BeneficiaryFamily;
use App\Models\BeneficiaryProject;
use App\Models\BeneficiaryProjectFamily;
use App\Support\BeneficiaryBenefitReport;
use App\Support\SimpleSpreadsheet;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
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

    public function export(Request $request, BeneficiaryProject $beneficiaryProject): Response
    {
        $kind = $request->validate([
            'kind' => ['nullable', 'string', Rule::in(['short', 'detail'])],
        ])['kind'] ?? 'short';
        $detailed = $kind === 'detail';
        $rows = $this->families($beneficiaryProject)
            ->map(function (BeneficiaryFamily $family) use ($detailed): array {
                $date = $family->pivot->receipt_date?->toDateString() ?? '';

                if (! $detailed) {
                    return [
                        $family->head_name,
                        $family->national_id,
                        $date,
                        $family->family_size === null ? '' : (string) $family->family_size,
                    ];
                }

                return [
                    ...BeneficiaryBenefitReport::familyValues($family),
                    __('beneficiary_projects.receipt.'.$family->pivot->receipt_status),
                    $date,
                    (string) ($family->pivot->receipt_note ?? ''),
                ];
            })
            ->all();
        $headers = $detailed
            ? [
                ...BeneficiaryBenefitReport::familyHeaders(),
                __('beneficiary_projects.receipt_status'),
                __('beneficiary_projects.receipt_date'),
                __('beneficiary_projects.receipt_note'),
            ]
            : [
                __('beneficiaries.head_name'),
                __('beneficiaries.national_id'),
                __('beneficiary_projects.receipt_date'),
                __('beneficiaries.family_size'),
            ];

        $bytes = SimpleSpreadsheet::xlsxBytes($headers, $rows, __('beneficiary_projects.report_sheet'), true);

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="bader-project-'.$beneficiaryProject->id.'-'.($detailed ? 'detail' : 'short').'.xlsx"',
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
