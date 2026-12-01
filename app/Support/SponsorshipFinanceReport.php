<?php

namespace App\Support;

use App\Models\OrphanFamily;
use App\Models\Sponsorship;
use App\Models\SponsorshipDisbursement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Shapes case and monthly finance reports for the sponsorship programme (screen + print).
 */
class SponsorshipFinanceReport
{
    /**
     * Active monthly commitment for the whole case, keyed by currency.
     *
     * @return Collection<string, float>
     */
    public static function approvedAmounts(OrphanFamily $family): Collection
    {
        $active = $family->relationLoaded('activeSponsorships')
            ? $family->activeSponsorships
            : $family->activeSponsorships()->get();

        if ($family->sponsorship_amount !== null && $active->isNotEmpty()) {
            $currency = (string) ($active->firstWhere('beneficiary_type', Sponsorship::BENEFICIARY_FAMILY)?->currency
                ?? $active->first()->currency);

            return collect([$currency => (float) $family->sponsorship_amount]);
        }

        return collect(SponsorshipAmounts::monthlyTotals($active));
    }

    /**
     * Disbursements for one case rolled up by calendar month (amount, payment date and notes).
     *
     * @param  Collection<int, SponsorshipDisbursement>  $disbursements
     * @return Collection<int, array{period: string, amount: float, currency: string, paid_on: string, notes: string}>
     */
    public static function caseMonthRows(Collection $disbursements): Collection
    {
        return $disbursements
            ->groupBy(fn (SponsorshipDisbursement $row): string => $row->periodLabel().'|'.$row->currency)
            ->map(function (Collection $rows): array {
                /** @var SponsorshipDisbursement $first */
                $first = $rows->first();

                return [
                    'period' => $first->periodLabel(),
                    'amount' => round((float) $rows->sum(fn (SponsorshipDisbursement $row): float => (float) $row->amount), 2),
                    'currency' => $first->currency,
                    'paid_on' => $rows->map(fn (SponsorshipDisbursement $row): ?string => $row->paid_on?->format('Y-m-d'))->filter()->unique()->implode(' · ') ?: '—',
                    'notes' => $rows->pluck('notes')->filter()->unique()->implode(' · ') ?: '—',
                ];
            })
            ->sortByDesc('period')
            ->values();
    }

    /**
     * One spreadsheet row per case for a given month's disbursements.
     *
     * @param  Collection<int, SponsorshipDisbursement>  $disbursements
     * @return Collection<int, array{
     *     family: OrphanFamily,
     *     case_name: string,
     *     national_id: string,
     *     phone: string,
     *     orphans_count: int,
     *     displacement_amount: float|null,
     *     estimated_amount: float,
     *     started_at: ?string,
     *     month_amount: float,
     *     paid_on: ?string,
     *     sponsor_name: string,
     *     prepaid_until: ?string,
     *     count_in_total: bool,
     *     currency: string
     * }>
     */
    /**
     * Drop prepaid months that sit outside the case's current prepaid window.
     * Stored rows stay in the database; a corrected start or end date decides which month reports include them.
     * The family's activeSponsorships relation must already be loaded.
     *
     * @param  Collection<int, SponsorshipDisbursement>  $disbursements
     * @return Collection<int, SponsorshipDisbursement>
     */
    public static function limitToActivePrepaidWindow(Collection $disbursements): Collection
    {
        return $disbursements
            ->filter(function (SponsorshipDisbursement $row): bool {
                $active = self::activePrepaidCovering($row);

                return $active === null || self::monthIsInsidePrepaid($row, $active);
            })
            ->values();
    }

    public static function monthSpreadsheetRows(Collection $disbursements): Collection
    {
        $windowed = self::limitToActivePrepaidWindow($disbursements);
        $firstMonths = self::firstPrepaidMonths($windowed);

        return $windowed
            ->groupBy(fn (SponsorshipDisbursement $row): int => (int) $row->sponsorship->orphan_family_id)
            ->map(function (Collection $rows) use ($firstMonths): array {
                /** @var OrphanFamily $family */
                $family = $rows->first()->sponsorship->family;
                $currency = (string) $rows->first()->currency;

                $recordedAmount = round((float) $rows->sum(fn (SponsorshipDisbursement $row): float => (float) $row->amount), 2);
                $approved = self::approvedAmounts($family);
                $monthAmount = $approved->isNotEmpty()
                    ? round((float) ($approved->get($currency) ?? $approved->first()), 2)
                    : $recordedAmount;

                $prepaid = self::singleActivePrepaid($rows);
                $prepaidSponsorship = $prepaid
                    ?? $rows->first(fn (SponsorshipDisbursement $row): bool => $row->sponsorship->isPrepaid())?->sponsorship;
                /** @var SponsorshipDisbursement $firstRow */
                $firstRow = $rows->first();
                $periodKey = sprintf('%04d-%02d', (int) $firstRow->period_year, (int) $firstRow->period_month);
                $countsInTotal = ! ($prepaidSponsorship?->isPrepaid() ?? false)
                    || ((bool) $prepaidSponsorship->count_first_month && ($firstMonths[$prepaidSponsorship->id] ?? null) === $periodKey);

                $startedAt = $prepaid?->started_at ?? $rows
                    ->map(fn (SponsorshipDisbursement $row) => $row->sponsorship->started_at)
                    ->filter()
                    ->sort()
                    ->first();

                $paidOn = $rows
                    ->map(fn (SponsorshipDisbursement $row) => $row->paid_on)
                    ->filter()
                    ->sort()
                    ->last();

                $sponsorName = self::latestSponsorName($family, $rows);

                return [
                    'family' => $family,
                    'case_name' => $family->isWidowFamily()
                        ? (string) ($family->mother_full_name ?: $family->display_name)
                        : (string) $family->display_name,
                    'national_id' => $family->isWidowFamily()
                        ? (string) ($family->mother_national_id ?: '—')
                        : (string) ($family->orphans->pluck('national_id')->filter()->first() ?: '—'),
                    'phone' => $family->isWidowFamily()
                        ? (string) ($family->mother_phone ?: '—')
                        : (string) ($family->contact_phone ?: '—'),
                    'orphans_count' => $family->orphans->count(),
                    'displacement_amount' => null,
                    'estimated_amount' => $family->sponsorship_amount !== null
                        ? (float) $family->sponsorship_amount
                        : $monthAmount,
                    'started_at' => $startedAt?->format('Y/m/d'),
                    'month_amount' => $monthAmount,
                    'paid_on' => $paidOn?->format('Y/m/d'),
                    'sponsor_name' => $sponsorName,
                    'prepaid_until' => $prepaidSponsorship?->isPrepaid()
                        ? $prepaidSponsorship->planned_ended_at?->format('Y/m/d')
                        : null,
                    'count_in_total' => $countsInTotal,
                    'currency' => $currency,
                ];
            })
            ->sortBy('case_name')
            ->values();
    }

    /**
     * Primary sponsor name for a case (from active sponsorships).
     */
    /**
     * @param  Collection<int, SponsorshipDisbursement>  $rows
     */
    /**
     * The sponsor of the latest active sponsorship. Older mistaken sponsorships stay stored,
     * but the month report names only the current sponsor.
     *
     * @param  Collection<int, SponsorshipDisbursement>  $rows
     */
    private static function latestSponsorName(OrphanFamily $family, Collection $rows): string
    {
        $active = $family->relationLoaded('activeSponsorships')
            ? $family->activeSponsorships
            : collect();

        $latest = $active
            ->sortBy(fn (Sponsorship $sponsorship): array => [
                $sponsorship->started_at?->getTimestamp() ?? 0,
                $sponsorship->id,
            ])
            ->last();

        $name = $latest?->sponsor?->name;

        if (! filled($name)) {
            $fromRows = $rows
                ->sortBy(fn (SponsorshipDisbursement $row): array => [
                    $row->sponsorship->started_at?->getTimestamp() ?? 0,
                    $row->sponsorship->id,
                ])
                ->last();
            $name = $fromRows?->sponsorship->sponsor->name;
        }

        return filled($name) ? (string) $name : '—';
    }

    /**
     * Earliest recorded disbursement month for prepaid sponsorships that count once.
     *
     * @param  Collection<int, SponsorshipDisbursement>  $disbursements
     * @return array<int, string>
     */
    private static function firstPrepaidMonths(Collection $disbursements): array
    {
        $ids = [];

        foreach ($disbursements as $row) {
            $active = self::activePrepaidCovering($row);
            $sponsorship = $active ?? ($row->sponsorship->isPrepaid() ? $row->sponsorship : null);

            if ($sponsorship?->count_first_month) {
                $ids[$sponsorship->id] = true;
            }
        }

        if ($ids === []) {
            return [];
        }

        return SponsorshipDisbursement::query()
            ->whereIn('sponsorship_id', array_keys($ids))
            ->select('sponsorship_id')
            ->selectRaw('MIN((period_year * 100) + period_month) as period_key')
            ->groupBy('sponsorship_id')
            ->pluck('period_key', 'sponsorship_id')
            ->map(fn (mixed $key): string => sprintf('%04d-%02d', intdiv((int) $key, 100), (int) $key % 100))
            ->all();
    }

    private static function singleActivePrepaid(Collection $rows): ?Sponsorship
    {
        $matches = $rows
            ->map(fn (SponsorshipDisbursement $row): ?Sponsorship => self::activePrepaidCovering($row))
            ->filter()
            ->unique(fn (Sponsorship $sponsorship): int => $sponsorship->id)
            ->values();

        return $matches->count() === 1 ? $matches->first() : null;
    }

    private static function activePrepaidCovering(SponsorshipDisbursement $row): ?Sponsorship
    {
        $sponsorship = $row->sponsorship;
        $family = $sponsorship->family;

        if (! $family->relationLoaded('activeSponsorships')) {
            return null;
        }

        return $family->activeSponsorships->first(function (Sponsorship $active) use ($sponsorship): bool {
            return $active->isPrepaid()
                && $active->started_at !== null
                && $active->planned_ended_at !== null
                && $active->beneficiary_type === $sponsorship->beneficiary_type
                && (int) ($active->orphan_id ?? 0) === (int) ($sponsorship->orphan_id ?? 0);
        });
    }

    private static function monthIsInsidePrepaid(SponsorshipDisbursement $row, Sponsorship $active): bool
    {
        $period = CarbonImmutable::create($row->period_year, $row->period_month, 1)->startOfMonth();
        $from = CarbonImmutable::parse($active->started_at)->startOfMonth();
        $until = CarbonImmutable::parse($active->planned_ended_at)->startOfMonth();

        return $period->greaterThanOrEqualTo($from) && $period->lessThanOrEqualTo($until);
    }

    public static function primarySponsorName(OrphanFamily $family): string
    {
        $active = $family->relationLoaded('activeSponsorships')
            ? $family->activeSponsorships
            : $family->activeSponsorships()->with('sponsor')->get();

        if ($active->isEmpty()) {
            return '—';
        }

        return $active
            ->map(fn (Sponsorship $sponsorship): string => (string) $sponsorship->sponsor->name)
            ->unique()
            ->values()
            ->implode(' · ');
    }
}
