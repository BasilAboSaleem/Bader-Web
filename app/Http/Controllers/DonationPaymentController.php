<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Donation;
use App\Services\StripePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DonationPaymentController extends Controller
{
    public function __construct(
        protected StripePaymentService $stripeService
    ) {}

    /**
     * Send the visitor to Stripe Checkout. The donation is stored only after Stripe confirms payment.
     */
    public function checkout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'campaign_id' => ['nullable', 'integer', Rule::exists('campaigns', 'id')->where('status', 'published')],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
        ]);

        if (! $this->stripeService->isLive()) {
            return back()->withInput()->withErrors(['amount' => __('donation.gateway_unavailable')]);
        }

        $campaign = isset($validated['campaign_id'])
            ? Campaign::query()->find($validated['campaign_id'])
            : null;

        $url = $this->stripeService->startCheckout(
            (float) $validated['amount'],
            $campaign,
            route('donate.success'),
            route('donate.cancel'),
        );

        return redirect()->away($url);
    }

    /**
     * Donation success return page. A receipt appears only when Stripe reports the session as paid.
     */
    public function success(Request $request): View
    {
        $sessionId = $request->query('session_id');
        $receipt = $request->query('receipt');
        $donation = is_string($sessionId) && $sessionId !== ''
            ? $this->stripeService->recordPaidCheckout($sessionId)
            : (is_string($receipt) && $receipt !== '' ? Donation::query()->where('receipt_number', $receipt)->first() : null);

        return view('pages.donate-success', ['donation' => $donation]);
    }

    /**
     * Donation cancellation return page.
     */
    public function cancel(): RedirectResponse
    {
        return redirect()->route('donate')->with('warning_message', __('donation.cancelled_message'));
    }

    /**
     * Handle signed Stripe webhook events.
     */
    public function webhook(Request $request): JsonResponse
    {
        if (! $this->stripeService->hasValidSignature($request->getContent(), $request->header('Stripe-Signature'))) {
            return response()->json(['status' => 'invalid_signature'], 400);
        }

        $event = json_decode($request->getContent(), true);
        $sessionId = $event['data']['object']['id'] ?? null;

        if (($event['type'] ?? null) === 'checkout.session.completed' && is_string($sessionId)) {
            $this->stripeService->recordPaidCheckout($sessionId);
        }

        return response()->json(['status' => 'success']);
    }
}
