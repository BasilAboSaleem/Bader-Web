<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\BeneficiaryAppeal;
use App\Models\BeneficiaryFamily;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BeneficiaryAppealController extends Controller
{
    public function create(BeneficiaryFamily $beneficiaryFamily): View
    {
        return view('dashboard.beneficiaries.appeal-form', [
            'family' => $beneficiaryFamily,
            'appeal' => new BeneficiaryAppeal([
                'appealed_on' => now()->toDateString(),
                'status' => BeneficiaryAppeal::STATUS_WAITING,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request, BeneficiaryFamily $beneficiaryFamily): RedirectResponse
    {
        $beneficiaryFamily->appeals()->create($this->validated($request));

        return redirect()
            ->route('dashboard.beneficiaries.show', $beneficiaryFamily)
            ->with('status', __('beneficiaries.appeal.saved'));
    }

    public function edit(BeneficiaryFamily $beneficiaryFamily, BeneficiaryAppeal $beneficiaryAppeal): View
    {
        $this->ensureOwned($beneficiaryFamily, $beneficiaryAppeal);

        return view('dashboard.beneficiaries.appeal-form', [
            'family' => $beneficiaryFamily,
            'appeal' => $beneficiaryAppeal,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, BeneficiaryFamily $beneficiaryFamily, BeneficiaryAppeal $beneficiaryAppeal): RedirectResponse
    {
        $this->ensureOwned($beneficiaryFamily, $beneficiaryAppeal);
        $beneficiaryAppeal->update($this->validated($request));

        return redirect()
            ->route('dashboard.beneficiaries.show', $beneficiaryFamily)
            ->with('status', __('beneficiaries.appeal.saved'));
    }

    public function destroy(BeneficiaryFamily $beneficiaryFamily, BeneficiaryAppeal $beneficiaryAppeal): RedirectResponse
    {
        $this->ensureOwned($beneficiaryFamily, $beneficiaryAppeal);
        $beneficiaryAppeal->delete();

        return redirect()
            ->route('dashboard.beneficiaries.show', $beneficiaryFamily)
            ->with('status', __('dashboard.deleted_successfully'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'appealed_on' => ['required', 'date'],
            'needs' => ['required', 'array', 'min:1'],
            'needs.*' => ['required', 'string', 'distinct', Rule::in(BeneficiaryAppeal::NEEDS)],
            'status' => ['required', Rule::in(BeneficiaryAppeal::STATUSES)],
            'disbursement' => ['nullable', 'string', 'max:255', 'required_if:status,'.BeneficiaryAppeal::STATUS_DISBURSED],
            'disbursed_on' => ['nullable', 'date', 'required_if:status,'.BeneficiaryAppeal::STATUS_DISBURSED],
            'rejection_reason' => ['nullable', 'string', 'max:2000', 'required_if:status,'.BeneficiaryAppeal::STATUS_REJECTED],
        ], [], [
            'appealed_on' => __('beneficiaries.appeal.date'),
            'needs' => __('beneficiaries.appeal.need'),
            'needs.*' => __('beneficiaries.appeal.need'),
            'status' => __('beneficiaries.appeal.status'),
            'disbursement' => __('beneficiaries.appeal.disbursement'),
            'disbursed_on' => __('beneficiaries.appeal.disbursed_on'),
            'rejection_reason' => __('beneficiaries.appeal.rejection_reason'),
        ]);

        if ($data['status'] !== BeneficiaryAppeal::STATUS_DISBURSED) {
            $data['disbursement'] = null;
            $data['disbursed_on'] = null;
        }

        if ($data['status'] !== BeneficiaryAppeal::STATUS_REJECTED) {
            $data['rejection_reason'] = null;
        }

        $data['needs'] = array_values(array_unique($data['needs']));
        $data['need'] = $data['needs'][0];

        return $data;
    }

    private function ensureOwned(BeneficiaryFamily $family, BeneficiaryAppeal $appeal): void
    {
        if ($appeal->beneficiary_family_id !== $family->id) {
            abort(404);
        }
    }
}
