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
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $need = (string) $request->query('need', '');
        $term = trim((string) $request->query('q', ''));
        $statuses = ['', 'disbursed', 'pending', 'rejected'];

        if (! in_array($status, $statuses, true)) {
            $status = '';
        }

        if (! in_array($need, BeneficiaryAppeal::NEEDS, true)) {
            $need = '';
        }

        $appeals = BeneficiaryAppeal::query()
            ->with('family')
            ->when($status === 'disbursed', fn ($query) => $query->where('status', BeneficiaryAppeal::STATUS_DISBURSED))
            ->when($status === 'pending', fn ($query) => $query->whereIn('status', [
                BeneficiaryAppeal::STATUS_WAITING,
                BeneficiaryAppeal::STATUS_FIELD_RESEARCH,
            ]))
            ->when($status === 'rejected', fn ($query) => $query->where('status', BeneficiaryAppeal::STATUS_REJECTED))
            ->when($need !== '', function ($query) use ($need): void {
                $query->where(function ($query) use ($need): void {
                    $query->whereJsonContains('needs', $need)->orWhere('need', $need);
                });
            })
            ->when($term !== '', fn ($query) => $query->whereHas('family', fn ($query) => $query->matching($term)))
            ->orderByDesc('appealed_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('dashboard.beneficiaries.appeals', [
            'appeals' => $appeals,
            'status' => $status,
            'need' => $need,
            'term' => $term,
            'needs' => BeneficiaryAppeal::NEEDS,
        ]);
    }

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
