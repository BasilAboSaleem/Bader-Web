<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\OrphanFamily;
use App\Models\Sponsorship;
use App\Models\SponsorshipDisbursement;
use App\Support\PrepaidDisbursement;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Monthly payout ledger: finance confirms which active sponsorships were paid for a given month,
 * then sponsors see those months as disbursed on their case pages and reports.
 */
class SponsorshipDisbursementController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        $disbursements = SponsorshipDisbursement::query()
            ->with(['sponsorship.sponsor', 'sponsorship.family', 'sponsorship.orphan', 'creator'])
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->orderBy('id')
            ->get();

        return view('dashboard.disbursements.index', [
            'year' => $year,
            'month' => $month,
            'disbursements' => $disbursements,
            'totals' => $disbursements->groupBy('currency')->map->sum(fn (SponsorshipDisbursement $row): float => (float) $row->amount),
        ]);
    }

    public function create(Request $request): View
    {
        $previous = now()->subMonth();
        $year = (int) $request->input('year', $previous->year);
        $month = (int) $request->input('month', $previous->month);

        $active = Sponsorship::query()
            ->active()
            ->with(['sponsor', 'family', 'orphan'])
            ->orderBy('sponsor_id')
            ->orderBy('orphan_family_id')
            ->get();

        $existing = SponsorshipDisbursement::query()
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->get()
            ->keyBy('sponsorship_id');

        return view('dashboard.disbursements.create', [
            'year' => $year,
            'month' => $month,
            'sponsorships' => $active,
            'existing' => $existing,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'period_month' => ['required', 'integer', 'min:1', 'max:12'],
            'paid_on' => ['nullable', 'date'],
            'rows' => ['nullable', 'array'],
            'rows.*.sponsorship_id' => ['nullable', 'integer', Rule::exists('sponsorships', 'id')],
            'rows.*.amount' => ['nullable', 'numeric', 'min:0.01', 'max:100000'],
            'rows.*.currency' => ['nullable', Rule::in(config('bader.sponsorship_currencies'))],
            'rows.*.usd_rate' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'rows.*.paid_on' => ['nullable', 'date'],
            'rows.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $rows = collect($validated['rows'] ?? [])
            ->filter(fn (array $row): bool => filled($row['sponsorship_id'] ?? null))
            ->values();

        if ($rows->isEmpty()) {
            throw ValidationException::withMessages(['rows' => __('sponsors.disbursements.none_selected')]);
        }

        foreach ($rows as $index => $row) {
            if (! filled($row['amount'] ?? null) || ! filled($row['currency'] ?? null)) {
                throw ValidationException::withMessages(["rows.{$index}.amount" => __('sponsors.disbursements.invalid_rows')]);
            }

            if (! filled($row['paid_on'] ?? null) && ! filled($validated['paid_on'] ?? null)) {
                throw ValidationException::withMessages(["rows.{$index}.paid_on" => __('sponsors.disbursements.paid_on_required')]);
            }
        }

        $ids = $rows->pluck('sponsorship_id')->map(fn ($id): int => (int) $id);
        $sponsorships = Sponsorship::query()->whereIn('id', $ids)->get()->keyBy('id');

        if ($sponsorships->count() !== $ids->unique()->count()) {
            throw ValidationException::withMessages(['rows' => __('sponsors.disbursements.invalid_rows')]);
        }

        DB::transaction(function () use ($validated, $rows, $sponsorships, $request): void {
            foreach ($rows as $row) {
                $sponsorship = $sponsorships->get((int) $row['sponsorship_id']);

                SponsorshipDisbursement::query()->updateOrCreate(
                    [
                        'sponsorship_id' => $sponsorship->id,
                        'period_year' => (int) $validated['period_year'],
                        'period_month' => (int) $validated['period_month'],
                    ],
                    [
                        'amount' => $row['amount'],
                        'currency' => $row['currency'],
                        'usd_rate' => $row['usd_rate'] ?? null,
                        'paid_on' => $row['paid_on'] ?? $validated['paid_on'],
                        'notes' => $row['notes'] ?? null,
                        'created_by' => $request->user()->id,
                    ]
                );
            }
        });

        return redirect()->route('dashboard.disbursements.index', [
            'year' => $validated['period_year'],
            'month' => $validated['period_month'],
        ])->with('status', __('sponsors.disbursements.saved'));
    }

    public function storePrepaid(Request $request, OrphanFamily $orphanFamily): RedirectResponse
    {
        $validated = $request->validate([
            'covers_from' => ['required', 'date'],
            'covers_until' => ['required', 'date', 'after_or_equal:covers_from'],
            'paid_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'covers_from' => __('sponsors.disbursements.prepaid_from'),
            'covers_until' => __('sponsors.disbursements.prepaid_until'),
            'paid_on' => __('sponsors.disbursements.paid_on'),
            'notes' => __('sponsors.disbursements.notes'),
        ]);

        $result = PrepaidDisbursement::record(
            $orphanFamily,
            CarbonImmutable::parse($validated['covers_from']),
            CarbonImmutable::parse($validated['covers_until']),
            CarbonImmutable::parse($validated['paid_on']),
            $validated['notes'] ?? null,
            $request->user(),
        );

        $message = match (true) {
            $result['created'] === 0 => __('sponsors.disbursements.prepaid_already'),
            $result['skipped'] > 0 => __('sponsors.disbursements.prepaid_saved_partial', [
                'created' => $result['created'],
                'skipped' => $result['skipped'],
            ]),
            default => __('sponsors.disbursements.prepaid_saved', ['months' => $result['months']]),
        };

        return redirect()
            ->route('dashboard.orphans.show', $orphanFamily)
            ->with('status', $message);
    }

    public function update(Request $request, SponsorshipDisbursement $disbursement): RedirectResponse
    {
        $validated = $request->validate([
            'paid_on' => ['required', 'date'],
        ], [], [
            'paid_on' => __('sponsors.disbursements.paid_on'),
        ]);

        $disbursement->update(['paid_on' => $validated['paid_on']]);

        return back()->with('status', __('sponsors.disbursements.paid_on_saved'));
    }

    public function destroy(SponsorshipDisbursement $disbursement): RedirectResponse
    {
        $year = $disbursement->period_year;
        $month = $disbursement->period_month;
        $disbursement->delete();

        return redirect()->route('dashboard.disbursements.index', ['year' => $year, 'month' => $month])
            ->with('status', __('sponsors.disbursements.deleted'));
    }
}
