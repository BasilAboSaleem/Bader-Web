<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\BeneficiaryAppeal;
use App\Models\BeneficiaryFamily;
use App\Models\BeneficiaryProject;
use App\Models\BeneficiaryProjectFamily;
use App\Support\BeneficiaryProjectAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BeneficiaryProjectController extends Controller
{
    public function index(): View
    {
        $projects = BeneficiaryProject::query()
            ->withCount('families')
            ->orderBy('name')
            ->paginate(20);

        return view('dashboard.beneficiary-projects.index', [
            'projects' => $projects,
        ]);
    }

    public function create(): View
    {
        return view('dashboard.beneficiary-projects.form', [
            'project' => new BeneficiaryProject,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = BeneficiaryProject::create($this->validated($request));

        return redirect()
            ->route('dashboard.beneficiary-projects.show', $project)
            ->with('status', __('dashboard.saved_successfully'));
    }

    public function show(BeneficiaryProject $beneficiaryProject): View
    {
        $families = $beneficiaryProject->families()
            ->orderBy('head_name')
            ->get();

        return view('dashboard.beneficiary-projects.show', [
            'project' => $beneficiaryProject,
            'families' => $families,
        ]);
    }

    public function edit(BeneficiaryProject $beneficiaryProject): View
    {
        return view('dashboard.beneficiary-projects.form', [
            'project' => $beneficiaryProject,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, BeneficiaryProject $beneficiaryProject): RedirectResponse
    {
        $beneficiaryProject->update($this->validated($request, $beneficiaryProject));

        return redirect()
            ->route('dashboard.beneficiary-projects.show', $beneficiaryProject)
            ->with('status', __('dashboard.saved_successfully'));
    }

    public function close(Request $request, BeneficiaryProject $beneficiaryProject): RedirectResponse
    {
        if ($beneficiaryProject->isClosed()) {
            return redirect()->route('dashboard.beneficiary-projects.show', $beneficiaryProject);
        }

        if ($beneficiaryProject->started_on === null) {
            return redirect()
                ->route('dashboard.beneficiary-projects.show', $beneficiaryProject)
                ->withErrors(['ended_on' => __('beneficiary_projects.needs_start')]);
        }

        $data = $request->validate([
            'ended_on' => ['required', 'date', 'after_or_equal:'.$beneficiaryProject->started_on->toDateString()],
        ], [], [
            'ended_on' => __('beneficiary_projects.ended_on'),
        ]);

        DB::transaction(function () use ($beneficiaryProject, $data): void {
            $beneficiaryProject->update(['ended_on' => $data['ended_on']]);

            BeneficiaryProjectFamily::query()
                ->where('beneficiary_project_id', $beneficiaryProject->id)
                ->where('receipt_status', BeneficiaryProjectFamily::RECEIPT_WAITING)
                ->update([
                    'receipt_status' => BeneficiaryProjectFamily::RECEIPT_ABSENT,
                    'receipt_date' => now()->toDateString(),
                    'updated_at' => now(),
                ]);
        });

        return redirect()
            ->route('dashboard.beneficiary-projects.show', $beneficiaryProject)
            ->with('status', __('beneficiary_projects.closed'));
    }

    public function destroy(BeneficiaryProject $beneficiaryProject): RedirectResponse
    {
        $beneficiaryProject->delete();

        return redirect()
            ->route('dashboard.beneficiary-projects.index')
            ->with('status', __('dashboard.deleted_successfully'));
    }

    public function assignPreview(Request $request, BeneficiaryProject $beneficiaryProject): View
    {
        $request->validate([
            'national_ids' => ['nullable', 'string', 'max:50000'],
            'file' => ['nullable', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ], [], [
            'national_ids' => __('beneficiary_projects.ids'),
            'file' => __('beneficiary_projects.file'),
        ]);

        $preview = BeneficiaryProjectAssignment::inspect(
            $beneficiaryProject,
            (string) $request->input('national_ids', ''),
            $request->file('file'),
        );
        $request->session()->put('beneficiary_project_assign', $preview);

        return view('dashboard.beneficiary-projects.assign-preview', [
            'project' => $beneficiaryProject,
            'preview' => $preview,
        ]);
    }

    public function assignCommit(Request $request, BeneficiaryProject $beneficiaryProject): RedirectResponse
    {
        $preview = $request->session()->get('beneficiary_project_assign');
        $token = $request->string('token')->toString();

        if (! is_array($preview) || $token === '' || ($preview['token'] ?? null) !== $token || (int) ($preview['project_id'] ?? 0) !== $beneficiaryProject->id) {
            return redirect()
                ->route('dashboard.beneficiary-projects.show', $beneficiaryProject)
                ->withErrors(['national_ids' => __('beneficiary_projects.expired')]);
        }

        $familyIds = array_column($preview['attach'] ?? [], 'family_id');
        $attached = BeneficiaryProjectAssignment::store($beneficiaryProject, $familyIds);
        $request->session()->forget('beneficiary_project_assign');

        return redirect()
            ->route('dashboard.beneficiary-projects.show', $beneficiaryProject)
            ->with('status', __('beneficiary_projects.saved', ['count' => $attached]));
    }

    public function attach(Request $request, BeneficiaryProject $beneficiaryProject): RedirectResponse
    {
        $data = $request->validate([
            'family_id' => ['required', 'integer', Rule::exists('beneficiary_families', 'id')],
        ], [], [
            'family_id' => __('beneficiaries.person'),
        ]);

        $attached = BeneficiaryProjectAssignment::store($beneficiaryProject, [(int) $data['family_id']]);

        return redirect()
            ->route('dashboard.beneficiary-projects.show', $beneficiaryProject)
            ->with('status', $attached === 1
                ? __('beneficiary_projects.attached')
                : __('beneficiary_projects.already_one'));
    }

    public function detach(BeneficiaryProject $beneficiaryProject, BeneficiaryFamily $beneficiaryFamily): RedirectResponse
    {
        $beneficiaryProject->families()->detach($beneficiaryFamily->id);

        return redirect()
            ->route('dashboard.beneficiary-projects.show', $beneficiaryProject)
            ->with('status', __('beneficiary_projects.detached'));
    }

    public function updateReceipt(Request $request, BeneficiaryProject $beneficiaryProject, BeneficiaryFamily $beneficiaryFamily): RedirectResponse
    {
        if (! $beneficiaryProject->families()->whereKey($beneficiaryFamily->id)->exists()) {
            abort(404);
        }

        $data = $request->validate([
            'receipt_status' => ['required', Rule::in(BeneficiaryProjectFamily::RECEIPT_STATUSES)],
            'receipt_date' => ['nullable', 'date'],
            'receipt_note' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'receipt_status' => __('beneficiary_projects.receipt_status'),
            'receipt_date' => __('beneficiary_projects.receipt_date'),
            'receipt_note' => __('beneficiary_projects.receipt_note'),
        ]);

        $receiptDate = $data['receipt_date'] ?? null;

        if ($receiptDate === null && in_array($data['receipt_status'], [BeneficiaryProjectFamily::RECEIPT_RECEIVED, BeneficiaryProjectFamily::RECEIPT_ABSENT], true)) {
            $receiptDate = now()->toDateString();
        }

        $beneficiaryProject->families()->updateExistingPivot($beneficiaryFamily->id, [
            'receipt_status' => $data['receipt_status'],
            'receipt_date' => $receiptDate,
            'receipt_note' => $data['receipt_note'] ?? null,
        ]);

        return redirect()
            ->route('dashboard.beneficiary-projects.show', $beneficiaryProject)
            ->with('status', __('beneficiary_projects.receipt_saved'));
    }

    public function confirmReceipts(Request $request, BeneficiaryProject $beneficiaryProject): RedirectResponse
    {
        $data = $request->validate([
            'received_on' => ['required', 'date'],
            'shared_receipt_note' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'received_on' => __('beneficiary_projects.receipt_date'),
            'shared_receipt_note' => __('beneficiary_projects.shared_receipt_note'),
        ]);

        $note = trim((string) ($data['shared_receipt_note'] ?? ''));

        if ($note !== '') {
            $beneficiaryProject->update(['shared_receipt_note' => $note]);
        }

        $updated = BeneficiaryProjectFamily::query()
            ->where('beneficiary_project_id', $beneficiaryProject->id)
            ->update([
                'receipt_status' => BeneficiaryProjectFamily::RECEIPT_RECEIVED,
                'receipt_date' => $data['received_on'],
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('dashboard.beneficiary-projects.show', $beneficiaryProject)
            ->with('status', __('beneficiary_projects.receipt_all_saved', ['count' => $updated]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?BeneficiaryProject $project = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'drive_url' => ['nullable', 'url', 'max:500'],
            'note' => ['nullable', 'string', 'max:2000'],
            'needs' => ['nullable', 'array'],
            'needs.*' => ['string', 'distinct', Rule::in(BeneficiaryAppeal::NEEDS)],
            'started_on' => ['required', 'date'],
        ];

        if ($project?->isClosed()) {
            $rules['ended_on'] = ['required', 'date', 'after_or_equal:started_on'];
        }

        $data = $request->validate($rules, [], [
            'name' => __('beneficiary_projects.name'),
            'drive_url' => __('beneficiary_projects.drive_url'),
            'note' => __('beneficiary_projects.note'),
            'needs' => __('beneficiary_projects.needs'),
            'needs.*' => __('beneficiary_projects.needs'),
            'started_on' => __('beneficiary_projects.started_on'),
            'ended_on' => __('beneficiary_projects.ended_on'),
        ]);

        if (! $project?->isClosed()) {
            unset($data['ended_on']);
        }

        $data['drive_url'] = $data['drive_url'] ?? '';
        $needs = array_values(array_unique(array_filter(
            $data['needs'] ?? [],
            fn (mixed $need): bool => is_string($need) && $need !== '',
        )));
        $data['needs'] = $needs === [] ? null : $needs;

        return $data;
    }
}
