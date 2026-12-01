<?php

namespace App\Support;

use App\Models\Sponsorship;
use App\Models\SponsorshipNotice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps one open notice per prepaid sponsorship that ends within 14 days, or has already ended
 * and is still active. Reading a notice does not remove it. Renewing the sponsorship, or moving
 * its end beyond the window, closes it. The same end date is never notified twice.
 */
class PrepaidSponsorshipNotices
{
    public static function sync(): int
    {
        if (! Schema::hasTable('sponsorship_notices')) {
            return 0;
        }

        $horizon = CarbonImmutable::today()->addDays(14)->toDateString();
        $due = Sponsorship::query()
            ->active()
            ->where('renewal_type', Sponsorship::RENEWAL_PREPAID)
            ->whereNotNull('planned_ended_at')
            ->whereDate('planned_ended_at', '<=', $horizon)
            ->get(['id', 'planned_ended_at']);

        $existing = SponsorshipNotice::query()
            ->whereIn('sponsorship_id', $due->pluck('id'))
            ->get()
            ->groupBy('sponsorship_id');

        foreach ($due as $sponsorship) {
            $end = $sponsorship->planned_ended_at?->toDateString();
            if ($end === null) {
                continue;
            }

            $rows = $existing->get($sponsorship->id, collect());
            $open = $rows->first(fn (SponsorshipNotice $notice): bool => $notice->resolved_at === null);

            if ($open !== null) {
                if ($open->planned_ended_at?->toDateString() !== $end) {
                    $open->update([
                        'planned_ended_at' => $end,
                        'read_at' => null,
                    ]);
                }

                continue;
            }

            $alreadyRead = $rows->contains(fn (SponsorshipNotice $notice): bool => $notice->read_at !== null
                && $notice->planned_ended_at?->toDateString() === $end);

            if ($alreadyRead) {
                continue;
            }

            SponsorshipNotice::query()->create([
                'sponsorship_id' => $sponsorship->id,
                'planned_ended_at' => $end,
            ]);
        }

        $dueIds = $due->pluck('id');
        SponsorshipNotice::query()
            ->whereNull('resolved_at')
            ->when($dueIds->isNotEmpty(), fn ($query) => $query->whereNotIn('sponsorship_id', $dueIds))
            ->update(['resolved_at' => now()]);

        return SponsorshipNotice::query()
            ->whereNull('read_at')
            ->whereNull('resolved_at')
            ->count();
    }
}
