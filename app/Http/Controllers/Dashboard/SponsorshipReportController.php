<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\FinanceReportExclusion;
use App\Models\FinanceReportGroup;
use App\Models\OrphanFamily;
use App\Models\SponsorshipDisbursement;
use App\Support\SponsorshipFinanceReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Printable case files and financial reports for staff (Bader logo only).
 */
class SponsorshipReportController extends Controller
{
    public function casePrint(OrphanFamily $orphanFamily): View
    {
        $orphanFamily->load([
            'orphans',
            'activeSponsorships.sponsor',
            'sponsorships' => fn ($query) => $query->with('sponsor')->orderByDesc('started_at'),
        ]);

        $disbursements = $this->disbursementsForFamily($orphanFamily);

        return view('reports.orphan-case', [
            'family' => $orphanFamily,
            'sponsorship' => null,
            'disbursements' => $disbursements,
            'financeTotals' => $this->totalsByCurrency($disbursements),
            'mode' => 'admin',
            'printTitle' => __('sponsors.report.case_title'),
        ]);
    }

    public function caseFinance(OrphanFamily $orphanFamily): View
    {
        $orphanFamily->load(['orphans', 'activeSponsorships.sponsor', 'sponsorships.sponsor']);

        $disbursements = $this->disbursementsForFamily($orphanFamily);

        return view('dashboard.reports.finance-case', [
            'family' => $orphanFamily,
            'sponsorName' => SponsorshipFinanceReport::primarySponsorName($orphanFamily),
            'approvedAmounts' => SponsorshipFinanceReport::approvedAmounts($orphanFamily),
            'monthRows' => SponsorshipFinanceReport::caseMonthRows($disbursements),
            'disbursements' => $disbursements,
            'totals' => $this->totalsByCurrency($disbursements),
        ]);
    }

    public function caseFinancePrint(OrphanFamily $orphanFamily): View
    {
        $orphanFamily->load(['orphans', 'activeSponsorships.sponsor', 'sponsorships.sponsor']);

        $disbursements = $this->disbursementsForFamily($orphanFamily);

        return view('reports.finance-case', [
            'family' => $orphanFamily,
            'sponsorName' => SponsorshipFinanceReport::primarySponsorName($orphanFamily),
            'approvedAmounts' => SponsorshipFinanceReport::approvedAmounts($orphanFamily),
            'monthRows' => SponsorshipFinanceReport::caseMonthRows($disbursements),
            'totals' => $this->totalsByCurrency($disbursements),
        ]);
    }

    public function period(Request $request): View
    {
        [$year, $month] = $this->monthBounds($request);
        $group = $this->selectedGroup($request);

        return view('dashboard.reports.finance-period', [
            'year' => $year,
            'month' => $month,
            'rows' => $this->spreadsheetForMonth($year, $month, $group),
            'exclusions' => $this->exclusionsForMonth($year, $month, $group),
            'canManageFinance' => $request->user()->canManageFinance(),
            'groups' => FinanceReportGroup::query()->orderBy('id')->get(),
            'selectedGroup' => $group,
        ]);
    }

    public function periodPrint(Request $request): View
    {
        [$year, $month] = $this->monthBounds($request);
        $group = $this->selectedGroup($request);

        return view('reports.finance-period', [
            'year' => $year,
            'month' => $month,
            'rows' => $this->spreadsheetForMonth($year, $month, $group),
            'audience' => $group?->name,
        ]);
    }

    public function storeExclusion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'orphan_family_id' => ['required', 'integer', Rule::exists('orphan_families', 'id')],
        ]);

        FinanceReportExclusion::query()->firstOrCreate([
            'orphan_family_id' => (int) $validated['orphan_family_id'],
            'period_year' => (int) $validated['year'],
            'period_month' => (int) $validated['month'],
        ], [
            'created_by' => $request->user()->id,
        ]);

        return $this->backToMonth((int) $validated['year'], (int) $validated['month'], __('sponsors.report.excluded'), $this->requestedGroupId($request));
    }

    public function destroyExclusion(FinanceReportExclusion $exclusion): RedirectResponse
    {
        $year = $exclusion->period_year;
        $month = $exclusion->period_month;
        $exclusion->delete();

        return $this->backToMonth($year, $month, __('sponsors.report.exclusion_restored'), $this->requestedGroupId(request()));
    }

    public function destroyMonth(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $deleted = SponsorshipDisbursement::query()
            ->where('period_year', (int) $validated['year'])
            ->where('period_month', (int) $validated['month'])
            ->delete();

        FinanceReportExclusion::query()
            ->where('period_year', (int) $validated['year'])
            ->where('period_month', (int) $validated['month'])
            ->delete();

        return $this->backToMonth(
            (int) $validated['year'],
            (int) $validated['month'],
            __('sponsors.report.month_deleted', ['count' => $deleted]),
            $this->requestedGroupId($request),
        );
    }

    /**
     * @return Collection<int, SponsorshipDisbursement>
     */
    private function disbursementsForFamily(OrphanFamily $family): Collection
    {
        $family->loadMissing('activeSponsorships');

        $disbursements = SponsorshipDisbursement::query()
            ->whereHas('sponsorship', fn ($query) => $query->where('orphan_family_id', $family->id))
            ->with(['sponsorship.sponsor', 'sponsorship.orphan'])
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->orderBy('id')
            ->get();

        $disbursements->each(function (SponsorshipDisbursement $row) use ($family): void {
            $row->sponsorship->setRelation('family', $family);
        });

        return SponsorshipFinanceReport::limitToActivePrepaidWindow($disbursements);
    }

    /**
     * @return Collection<int, SponsorshipDisbursement>
     */
    private function disbursementsForMonth(int $year, int $month): Collection
    {
        return SponsorshipDisbursement::query()
            ->with([
                'sponsorship.sponsor',
                'sponsorship.orphan',
                'sponsorship.family.orphans',
                'sponsorship.family.activeSponsorships.sponsor',
            ])
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function spreadsheetForMonth(int $year, int $month, ?FinanceReportGroup $group = null): Collection
    {
        $excluded = $this->exclusionsForMonth($year, $month)->pluck('orphan_family_id');
        $memberIds = $group?->families()->pluck('orphan_families.id');

        return SponsorshipFinanceReport::monthSpreadsheetRows($this->disbursementsForMonth($year, $month))
            ->reject(fn (array $row): bool => $excluded->contains($row['family']->id))
            ->filter(fn (array $row): bool => $memberIds === null || $memberIds->contains($row['family']->id))
            ->values();
    }

    /**
     * @return Collection<int, FinanceReportExclusion>
     */
    private function exclusionsForMonth(int $year, int $month, ?FinanceReportGroup $group = null): Collection
    {
        $memberIds = $group?->families()->pluck('orphan_families.id');

        return FinanceReportExclusion::query()
            ->with('family')
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->when($memberIds !== null, fn ($query) => $query->whereIn('orphan_family_id', $memberIds))
            ->orderBy('id')
            ->get();
    }

    private function selectedGroup(Request $request): ?FinanceReportGroup
    {
        if (! $request->filled('group')) {
            return null;
        }

        return FinanceReportGroup::query()->findOrFail($request->integer('group'));
    }

    private function requestedGroupId(Request $request): ?int
    {
        if (! $request->filled('group')) {
            return null;
        }

        $id = $request->integer('group');

        return FinanceReportGroup::query()->whereKey($id)->exists() ? $id : null;
    }

    private function backToMonth(int $year, int $month, string $status, ?int $groupId = null): RedirectResponse
    {
        return redirect()
            ->route('dashboard.reports.finance', array_filter([
                'year' => $year,
                'month' => $month,
                'group' => $groupId,
            ]))
            ->with('status', $status);
    }

    /**
     * @param  Collection<int, SponsorshipDisbursement>  $disbursements
     * @return Collection<string, float>
     */
    private function totalsByCurrency(Collection $disbursements): Collection
    {
        return $disbursements
            ->groupBy('currency')
            ->map(fn (Collection $rows): float => (float) $rows->sum(fn (SponsorshipDisbursement $row): float => (float) $row->amount));
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function monthBounds(Request $request): array
    {
        $previous = now()->subMonth();
        $year = (int) $request->input('year', $previous->year);
        $month = (int) $request->input('month', $previous->month);

        $validated = validator(
            ['year' => $year, 'month' => $month],
            [
                'year' => ['required', 'integer', 'min:2000', 'max:2100'],
                'month' => ['required', 'integer', 'min:1', 'max:12'],
            ]
        )->validate();

        return [(int) $validated['year'], (int) $validated['month']];
    }
}
