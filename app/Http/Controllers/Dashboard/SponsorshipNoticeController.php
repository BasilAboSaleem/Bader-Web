<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\SponsorshipNotice;
use App\Support\PrepaidSponsorshipNotices;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SponsorshipNoticeController extends Controller
{
    public function index(): View
    {
        PrepaidSponsorshipNotices::sync();

        return view('dashboard.sponsorship-notices.index', [
            'notices' => SponsorshipNotice::query()
                ->with('sponsorship.family')
                ->whereNull('resolved_at')
                ->orderBy('planned_ended_at')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function read(SponsorshipNotice $notice): RedirectResponse
    {
        if ($notice->resolved_at === null && $notice->read_at === null) {
            $notice->update(['read_at' => now()]);
        }

        return back();
    }
}
