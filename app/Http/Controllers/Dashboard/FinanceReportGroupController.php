<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\FinanceReportGroup;
use App\Models\OrphanFamily;
use App\Support\PalestinianNationalId;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Named finance reports and the cases that belong to each one.
 */
class FinanceReportGroupController extends Controller
{
    public function index(): View
    {
        return view('dashboard.reports.finance-groups.index', [
            'groups' => FinanceReportGroup::query()->withCount('families')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('finance_report_groups', 'name')],
        ]);

        $group = FinanceReportGroup::query()->create([
            'name' => trim($validated['name']),
        ]);

        return redirect()
            ->route('dashboard.reports.finance.groups.show', $group)
            ->with('status', __('sponsors.report.group_created'));
    }

    public function show(Request $request, FinanceReportGroup $group): View
    {
        $search = trim((string) $request->input('q', ''));

        $assigned = $group->families()
            ->with('orphans:id,orphan_family_id,full_name')
            ->orderBy('mother_full_name')
            ->orderBy('father_full_name')
            ->orderBy('id')
            ->get();

        return view('dashboard.reports.finance-groups.show', [
            'group' => $group,
            'assigned' => $assigned,
            'search' => $search,
            'matches' => $this->searchFamilies($search, $assigned->pluck('id')),
        ]);
    }

    public function update(Request $request, FinanceReportGroup $group): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('finance_report_groups', 'name')->ignore($group->id)],
        ]);

        $group->update([
            'name' => trim($validated['name']),
        ]);

        return redirect()
            ->route('dashboard.reports.finance.groups.show', $group)
            ->with('status', __('sponsors.report.group_renamed'));
    }

    public function destroy(FinanceReportGroup $group): RedirectResponse
    {
        $group->delete();

        return redirect()
            ->route('dashboard.reports.finance.groups.index')
            ->with('status', __('sponsors.report.group_deleted'));
    }

    public function attach(Request $request, FinanceReportGroup $group): RedirectResponse
    {
        $validated = $request->validate([
            'orphan_family_id' => ['required', 'integer', Rule::exists('orphan_families', 'id')],
        ]);

        $family = OrphanFamily::query()->findOrFail((int) $validated['orphan_family_id']);

        if (! $family->activeSponsorships()->exists()) {
            return redirect()
                ->route('dashboard.reports.finance.groups.show', $group)
                ->withErrors([
                    'orphan_family_id' => __('sponsors.report.group_assign_needs_sponsorship', [
                        'name' => $family->display_name,
                    ]),
                ]);
        }

        $group->families()->syncWithoutDetaching([$family->id]);

        return redirect()
            ->route('dashboard.reports.finance.groups.show', $group)
            ->with('status', __('sponsors.report.group_case_added'));
    }

    public function attachMany(Request $request, FinanceReportGroup $group): RedirectResponse
    {
        $validated = $request->validate([
            'national_ids' => ['required', 'string', 'max:20000'],
        ]);

        $pasted = $this->pastedNationalIds($validated['national_ids']);

        if ($pasted === []) {
            return redirect()
                ->route('dashboard.reports.finance.groups.show', $group)
                ->withErrors(['national_ids' => __('sponsors.report.group_bulk_empty')]);
        }

        $matched = $this->familiesForNationalIds($pasted);
        $familyIds = $matched['families']->pluck('id')->all();
        $already = $familyIds === []
            ? 0
            : $group->families()->whereIn('orphan_families.id', $familyIds)->count();

        if ($familyIds !== []) {
            $group->families()->syncWithoutDetaching($familyIds);
        }

        $added = count($familyIds) - $already;

        return redirect()
            ->route('dashboard.reports.finance.groups.show', $group)
            ->with('status', $added > 0
                ? __('sponsors.report.group_bulk_added', ['count' => $added])
                : __('sponsors.report.group_bulk_none_new'))
            ->with('assignment_refusals', $matched['refusals']);
    }

    public function detachAll(FinanceReportGroup $group): RedirectResponse
    {
        $removed = $group->families()->count();
        $group->families()->detach();

        return redirect()
            ->route('dashboard.reports.finance.groups.show', $group)
            ->with('status', __('sponsors.report.group_all_removed', ['count' => $removed]));
    }

    public function detach(FinanceReportGroup $group, OrphanFamily $orphanFamily): RedirectResponse
    {
        $group->families()->detach($orphanFamily->id);

        return redirect()
            ->route('dashboard.reports.finance.groups.show', $group)
            ->with('status', __('sponsors.report.group_case_removed'));
    }

    /**
     * @param  Collection<int, int>  $assignedIds
     * @return Collection<int, OrphanFamily>
     */
    private function searchFamilies(string $search, Collection $assignedIds): Collection
    {
        if ($search === '') {
            return collect();
        }

        $term = '%'.addcslashes($search, '%_\\').'%';

        return OrphanFamily::query()
            ->with('orphans:id,orphan_family_id,full_name')
            ->when($assignedIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $assignedIds))
            ->whereHas('activeSponsorships')
            ->where(function ($query) use ($term): void {
                $query->where('mother_full_name', 'like', $term)
                    ->orWhere('father_full_name', 'like', $term)
                    ->orWhere('mother_national_id', 'like', $term)
                    ->orWhere('guardian_national_id', 'like', $term)
                    ->orWhereHas('orphans', fn ($orphans) => $orphans->where('national_id', 'like', $term));
            })
            ->orderBy('mother_full_name')
            ->orderBy('id')
            ->limit(20)
            ->get();
    }

    /**
     * @return list<string>
     */
    private function pastedNationalIds(string $value): array
    {
        $parts = preg_split('/[^\d٠-٩۰-۹]+/u', $value) ?: [];
        $ids = [];

        foreach ($parts as $part) {
            $digits = PalestinianNationalId::digits($part);

            if ($digits !== '') {
                $ids[] = $digits;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Accept the sponsored file whose mother ID is the pasted number.
     * An orphan ID assigns one sponsored individual file, and never the mother's family.
     * A duplicate or a different person is refused with a reason.
     *
     * @param  list<string>  $pasted
     * @return array{families: Collection<int, OrphanFamily>, refusals: list<string>}
     */
    private function familiesForNationalIds(array $pasted): array
    {
        $keys = [];

        foreach ($pasted as $id) {
            foreach (PalestinianNationalId::lookupKeys($id) as $key) {
                $keys[$key] = true;
            }
        }

        $lookup = array_keys($keys);
        $families = OrphanFamily::query()
            ->with('orphans:id,orphan_family_id,full_name,national_id')
            ->withExists('activeSponsorships as has_active_sponsorship')
            ->where(function ($query) use ($lookup): void {
                $query->whereIn('mother_national_id', $lookup)
                    ->orWhereIn('guardian_national_id', $lookup)
                    ->orWhereHas('orphans', fn ($orphans) => $orphans->whereIn('national_id', $lookup));
            })
            ->get();

        $accepted = collect();
        $refusals = [];

        foreach ($pasted as $id) {
            $mothers = $families
                ->filter(fn (OrphanFamily $family): bool => $this->storedIdMatches($family->mother_national_id, $id))
                ->values();
            $sponsored = $mothers
                ->filter(fn (OrphanFamily $family): bool => (bool) $family->has_active_sponsorship)
                ->sortBy('id')
                ->values();

            if ($sponsored->count() === 1) {
                $accepted->push($sponsored->first());

                foreach ($mothers->reject(fn (OrphanFamily $family): bool => (bool) $family->has_active_sponsorship) as $copy) {
                    $refusals[] = __('sponsors.report.group_refused_unsponsored_copy', [
                        'name' => $copy->display_name,
                    ]);
                }

                continue;
            }

            if ($sponsored->count() > 1) {
                $refusals[] = __('sponsors.report.group_refused_several', [
                    'id' => $id,
                    'names' => $sponsored->map(fn (OrphanFamily $family): string => $family->display_name)->implode('، '),
                ]);

                continue;
            }

            if ($mothers->isNotEmpty()) {
                foreach ($mothers as $family) {
                    $refusals[] = __('sponsors.report.group_refused_no_sponsorship', [
                        'name' => $family->display_name,
                    ]);
                }

                continue;
            }

            $individual = $this->familiesWithOrphanId($families, $id, OrphanFamily::TYPE_ORPHAN);
            $sponsoredIndividual = $individual
                ->filter(fn (OrphanFamily $family): bool => (bool) $family->has_active_sponsorship)
                ->sortBy('id')
                ->values();

            if ($sponsoredIndividual->count() === 1) {
                $accepted->push($sponsoredIndividual->first());

                foreach ($individual->reject(fn (OrphanFamily $family): bool => (bool) $family->has_active_sponsorship) as $copy) {
                    $refusals[] = __('sponsors.report.group_refused_unsponsored_copy', [
                        'name' => $copy->display_name,
                    ]);
                }

                continue;
            }

            if ($sponsoredIndividual->count() > 1) {
                $refusals[] = __('sponsors.report.group_refused_several', [
                    'id' => $id,
                    'names' => $sponsoredIndividual->map(fn (OrphanFamily $family): string => $family->display_name)->implode('، '),
                ]);

                continue;
            }

            if ($individual->isNotEmpty()) {
                foreach ($individual as $family) {
                    $refusals[] = __('sponsors.report.group_refused_individual_no_sponsorship', [
                        'name' => $family->display_name,
                    ]);
                }

                continue;
            }

            $orphanHit = $this->orphanHitForPastedId($families, $id);

            if ($orphanHit !== null) {
                $refusals[] = __('sponsors.report.group_refused_orphan_id', [
                    'id' => $id,
                    'orphan' => $orphanHit['orphan'],
                    'name' => $orphanHit['family'],
                ]);

                continue;
            }

            $guardian = $families->first(
                fn (OrphanFamily $family): bool => $this->storedIdMatches((string) $family->guardian_national_id, $id),
            );

            if ($guardian !== null) {
                $refusals[] = __('sponsors.report.group_refused_guardian_id', [
                    'id' => $id,
                    'name' => $guardian->display_name,
                ]);

                continue;
            }

            $refusals[] = __('sponsors.report.group_refused_unknown', ['id' => $id]);
        }

        return [
            'families' => $accepted->unique('id')->values(),
            'refusals' => $refusals,
        ];
    }

    /**
     * @param  Collection<int, OrphanFamily>  $families
     * @return Collection<int, OrphanFamily>
     */
    private function familiesWithOrphanId(Collection $families, string $id, string $type): Collection
    {
        return $families
            ->filter(function (OrphanFamily $family) use ($id, $type): bool {
                if ($family->type !== $type) {
                    return false;
                }

                foreach ($family->orphans as $orphan) {
                    if ($this->storedIdMatches((string) $orphan->national_id, $id)) {
                        return true;
                    }
                }

                return false;
            })
            ->values();
    }

    /**
     * @param  Collection<int, OrphanFamily>  $families
     * @return array{orphan: string, family: string}|null
     */
    private function orphanHitForPastedId(Collection $families, string $id): ?array
    {
        foreach ($families as $family) {
            foreach ($family->orphans as $orphan) {
                if ($this->storedIdMatches((string) $orphan->national_id, $id)) {
                    return [
                        'orphan' => (string) $orphan->full_name,
                        'family' => $family->display_name,
                    ];
                }
            }
        }

        return null;
    }

    private function storedIdMatches(?string $stored, string $pasted): bool
    {
        if ($stored === null || $stored === '') {
            return false;
        }

        $storedKeys = array_flip(PalestinianNationalId::lookupKeys($stored));

        foreach (PalestinianNationalId::lookupKeys($pasted) as $key) {
            if (isset($storedKeys[$key])) {
                return true;
            }
        }

        return false;
    }
}
