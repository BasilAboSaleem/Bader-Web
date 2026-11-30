<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\BeneficiaryFamily;
use App\Rules\PalestinianNationalId;
use App\Support\BeneficiaryImport;
use App\Support\PalestinianNationalId as PalestinianId;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BeneficiaryFamilyController extends Controller
{
    public function index(Request $request): View
    {
        $term = BeneficiaryFamily::searchTerm((string) $request->query('q', ''));

        $families = BeneficiaryFamily::query()
            ->with('benefits')
            ->when($term !== '', fn ($query) => $query->matching($term))
            ->orderBy('head_name')
            ->paginate(20)
            ->withQueryString();

        return view('dashboard.beneficiaries.index', [
            'families' => $families,
            'term' => $term,
        ]);
    }

    public function create(): View
    {
        return view('dashboard.beneficiaries.form', [
            'family' => new BeneficiaryFamily,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $family = BeneficiaryFamily::create($this->validated($request));

        return redirect()
            ->route('dashboard.beneficiaries.show', $family)
            ->with('status', __('dashboard.saved_successfully'));
    }

    public function show(Request $request, BeneficiaryFamily $beneficiaryFamily): View
    {
        $term = BeneficiaryFamily::searchTerm((string) $request->query('q', ''));

        $beneficiaryFamily->load(['projects', 'appeals']);

        return view('dashboard.beneficiaries.show', [
            'family' => $beneficiaryFamily,
            'term' => $term,
            'matchedRoles' => $term === '' ? [] : $beneficiaryFamily->matchedRoles($term),
        ]);
    }

    public function edit(BeneficiaryFamily $beneficiaryFamily): View
    {
        return view('dashboard.beneficiaries.form', [
            'family' => $beneficiaryFamily,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, BeneficiaryFamily $beneficiaryFamily): RedirectResponse
    {
        $beneficiaryFamily->update($this->validated($request, $beneficiaryFamily));

        return redirect()
            ->route('dashboard.beneficiaries.show', $beneficiaryFamily)
            ->with('status', __('dashboard.saved_successfully'));
    }

    public function importForm(): View
    {
        return view('dashboard.beneficiaries.import');
    }

    public function importTemplate(): Response
    {
        return response(BeneficiaryImport::templateBytes(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="bader-beneficiaries.xlsx"',
        ]);
    }

    public function importPreview(Request $request): View
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ], [], ['file' => __('beneficiaries.import.file')]);

        $preview = BeneficiaryImport::inspect($request->file('file'));
        $request->session()->put('beneficiary_import', $preview);

        return view('dashboard.beneficiaries.import-preview', ['preview' => $preview]);
    }

    public function importCommit(Request $request): RedirectResponse
    {
        $preview = $request->session()->get('beneficiary_import');
        $token = $request->string('token')->toString();

        if (! is_array($preview) || $token === '' || ($preview['token'] ?? null) !== $token) {
            return redirect()->route('dashboard.beneficiaries.import')
                ->withErrors(['file' => __('beneficiaries.import.expired')]);
        }

        $lines = $request->input('accept_lines', []);
        $preview = BeneficiaryImport::withAcceptedLines($preview, is_array($lines) ? $lines : []);
        $saved = BeneficiaryImport::store($preview);
        $request->session()->forget('beneficiary_import');

        return redirect()->route('dashboard.beneficiaries.index')
            ->with('status', __('beneficiaries.import.saved', $saved));
    }

    public function destroy(BeneficiaryFamily $beneficiaryFamily): RedirectResponse
    {
        $beneficiaryFamily->delete();

        return redirect()
            ->route('dashboard.beneficiaries.index')
            ->with('status', __('dashboard.deleted_successfully'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?BeneficiaryFamily $family = null): array
    {
        $familyId = $family?->id;
        $kept = array_values(array_filter([$family?->national_id, $family?->wife_national_id]));
        $nationalId = PalestinianId::canonical((string) $request->input('national_id', ''), $kept);
        $wifeInput = $request->input('wife_national_id');
        $wifeId = filled($wifeInput) ? PalestinianId::canonical((string) $wifeInput, $kept) : null;

        $request->merge([
            'national_id' => $nationalId ?? $request->input('national_id'),
            'wife_national_id' => filled($wifeInput) ? ($wifeId ?? $wifeInput) : null,
        ]);

        return $request->validate([
            'head_name' => ['required', 'string', 'max:255'],
            'national_id' => [
                'required', 'string', 'max:20', new PalestinianNationalId($kept),
                Rule::unique('beneficiary_families', 'national_id')->ignore($familyId),
                Rule::unique('beneficiary_families', 'wife_national_id')->ignore($familyId),
            ],
            'wife_name' => ['nullable', 'string', 'max:255'],
            'wife_national_id' => [
                'nullable', 'string', 'max:20', new PalestinianNationalId($kept),
                Rule::unique('beneficiary_families', 'wife_national_id')->ignore($familyId),
                Rule::unique('beneficiary_families', 'national_id')->ignore($familyId),
            ],
            'family_type' => ['nullable', Rule::in(BeneficiaryFamily::FAMILY_TYPES)],
            'family_size' => ['nullable', 'integer', 'min:1', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
            'residence_status' => ['nullable', Rule::in(BeneficiaryFamily::RESIDENCE_STATUSES)],
            'area' => ['nullable', Rule::in(BeneficiaryFamily::areaKeys())],
            'shelter' => ['nullable', 'string', 'max:255'],
            'displacement_type' => ['nullable', Rule::in(BeneficiaryFamily::DISPLACEMENT_TYPES)],
            'original_residence' => ['nullable', Rule::in(BeneficiaryFamily::areaKeys())],
        ], [], [
            'head_name' => __('beneficiaries.head_name'),
            'national_id' => __('beneficiaries.national_id'),
            'wife_name' => __('beneficiaries.wife_name'),
            'wife_national_id' => __('beneficiaries.wife_national_id'),
            'family_type' => __('beneficiaries.family_type'),
            'family_size' => __('beneficiaries.family_size'),
            'phone' => __('beneficiaries.phone'),
            'residence_status' => __('beneficiaries.residence_status'),
            'area' => __('beneficiaries.area'),
            'shelter' => __('beneficiaries.shelter'),
            'displacement_type' => __('beneficiaries.displacement_type'),
            'original_residence' => __('beneficiaries.original_residence'),
        ]);
    }
}
