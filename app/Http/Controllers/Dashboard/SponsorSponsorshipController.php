<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SponsorSponsorshipController extends Controller
{
    public function edit(Sponsor $sponsor, Sponsorship $sponsorship): View
    {
        $this->ensurePast($sponsorship);
        $sponsorship->load(['family', 'orphan']);

        return view('dashboard.sponsors.sponsorship', [
            'sponsor' => $sponsor,
            'sponsorship' => $sponsorship,
        ]);
    }

    public function update(Request $request, Sponsor $sponsor, Sponsorship $sponsorship): RedirectResponse
    {
        $this->ensurePast($sponsorship);

        $data = $request->validate([
            'monthly_amount' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'currency' => ['required', Rule::in(config('bader.sponsorship_currencies'))],
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date', 'after_or_equal:started_at'],
            'renewal_type' => ['required', Rule::in(Sponsorship::RENEWAL_TYPES)],
            'planned_ended_at' => ['nullable', 'date', 'after_or_equal:started_at', 'required_if:renewal_type,'.Sponsorship::RENEWAL_ONE_TIME.','.Sponsorship::RENEWAL_PREPAID],
        ], [], [
            'monthly_amount' => __('sponsors.column.monthly_amount'),
            'currency' => __('sponsors.field.preferred_currency'),
            'started_at' => __('sponsors.field.started_at'),
            'ended_at' => __('sponsors.field.ended_at'),
            'renewal_type' => __('sponsors.field.renewal_type'),
            'planned_ended_at' => __('sponsors.field.planned_ended_at'),
        ]);

        if ($data['renewal_type'] === Sponsorship::RENEWAL_RECURRING) {
            $data['planned_ended_at'] = null;
        }

        $sponsorship->update([
            'monthly_amount' => $data['monthly_amount'],
            'currency' => $data['currency'],
            'started_at' => $data['started_at'],
            'ended_at' => $data['ended_at'],
            'renewal_type' => $data['renewal_type'],
            'planned_ended_at' => $data['planned_ended_at'],
        ]);

        return redirect()
            ->route('dashboard.sponsors.show', $sponsor)
            ->with('status', __('sponsors.history_updated'));
    }

    public function destroy(Sponsor $sponsor, Sponsorship $sponsorship): RedirectResponse
    {
        $this->ensurePast($sponsorship);

        if ($sponsorship->disbursements()->exists() || $sponsorship->requests()->exists()) {
            return redirect()
                ->route('dashboard.sponsors.show', $sponsor)
                ->withErrors(['sponsorship' => __('sponsors.history_kept')]);
        }

        $sponsorship->delete();

        return redirect()
            ->route('dashboard.sponsors.show', $sponsor)
            ->with('status', __('sponsors.history_deleted'));
    }

    private function ensurePast(Sponsorship $sponsorship): void
    {
        abort_unless($sponsorship->ended_at !== null, 404);
    }
}
