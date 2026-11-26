<?php

namespace App\Support;

use App\Models\OrphanFamily;
use App\Models\Sponsorship;
use App\Models\SponsorshipDisbursement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns one prepaid coverage range into one disbursement row per calendar month
 * for every active sponsorship on the case. Existing months are left unchanged.
 */
class PrepaidDisbursement
{
    public const MAX_MONTHS = 36;

    /**
     * Inclusive calendar months from the start month through the end month.
     *
     * @return list<array{year: int, month: int}>
     */
    public static function monthsBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $cursor = $from->startOfMonth();
        $end = $until->startOfMonth();

        if ($end->lt($cursor)) {
            return [];
        }

        $months = [];

        while ($cursor->lessThanOrEqualTo($end)) {
            $months[] = ['year' => (int) $cursor->year, 'month' => (int) $cursor->month];

            if (count($months) > self::MAX_MONTHS) {
                break;
            }

            $cursor = $cursor->addMonth();
        }

        return $months;
    }

    /**
     * @return array{months: int, created: int, skipped: int}
     */
    public static function record(
        OrphanFamily $family,
        CarbonImmutable $from,
        CarbonImmutable $until,
        CarbonImmutable $paidOn,
        ?string $notes,
        User $by,
    ): array {
        $months = self::monthsBetween($from, $until);

        if (count($months) > self::MAX_MONTHS) {
            throw ValidationException::withMessages([
                'covers_until' => __('sponsors.disbursements.prepaid_too_long', ['max' => self::MAX_MONTHS]),
            ]);
        }

        $sponsorships = $family->activeSponsorships()->get();

        if ($sponsorships->isEmpty()) {
            throw ValidationException::withMessages([
                'covers_from' => __('sponsors.disbursements.prepaid_needs_sponsorship'),
            ]);
        }

        $note = filled($notes)
            ? $notes
            : __('sponsors.disbursements.prepaid_note', [
                'from' => $from->toDateString(),
                'until' => $until->toDateString(),
            ]);

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($sponsorships, $months, $paidOn, $note, $by, &$created, &$skipped): void {
            foreach ($sponsorships as $sponsorship) {
                foreach ($months as $period) {
                    $existing = SponsorshipDisbursement::query()
                        ->where('sponsorship_id', $sponsorship->id)
                        ->where('period_year', $period['year'])
                        ->where('period_month', $period['month'])
                        ->exists();

                    if ($existing) {
                        $skipped++;

                        continue;
                    }

                    self::createMonth($sponsorship, $period['year'], $period['month'], $paidOn, $note, $by);
                    $created++;
                }
            }
        });

        return [
            'months' => count($months),
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    private static function createMonth(
        Sponsorship $sponsorship,
        int $year,
        int $month,
        CarbonImmutable $paidOn,
        string $note,
        User $by,
    ): void {
        SponsorshipDisbursement::query()->create([
            'sponsorship_id' => $sponsorship->id,
            'period_year' => $year,
            'period_month' => $month,
            'amount' => $sponsorship->monthly_amount,
            'currency' => $sponsorship->currency,
            'paid_on' => $paidOn->toDateString(),
            'notes' => $note,
            'created_by' => $by->id,
        ]);
    }
}
