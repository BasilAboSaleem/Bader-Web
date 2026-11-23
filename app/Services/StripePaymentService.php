<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StripePaymentService
{
    /**
     * Whether a real Stripe secret key is configured.
     */
    public function isLive(): bool
    {
        $secretKey = (string) config('services.stripe.secret');

        return $secretKey !== '' && ! str_contains($secretKey, 'dummy');
    }

    /**
     * Open Stripe Checkout for a one-time payment. Nothing is stored until Stripe reports the payment as paid.
     */
    public function startCheckout(float $amount, ?Campaign $campaign, string $successUrl, string $cancelUrl): string
    {
        $cents = (int) round($amount * 100);
        $metadata = [
            'amount' => number_format($amount, 2, '.', ''),
            'campaign_id' => $campaign ? (string) $campaign->id : '',
            'target_type' => $campaign ? 'campaign' : 'general',
        ];

        $response = Http::asForm()
            ->withToken((string) config('services.stripe.secret'))
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => $successUrl.'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $cancelUrl,
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => 'usd',
                        'unit_amount' => $cents,
                        'product_data' => [
                            'name' => $campaign?->title ?: __('donation.target_general'),
                        ],
                    ],
                ]],
                'metadata' => $metadata,
                'payment_intent_data' => ['metadata' => $metadata],
            ]);

        $url = $response->json('url');

        if (! $response->successful() || ! is_string($url) || $url === '') {
            Log::error('Stripe Checkout Session error: '.$response->body());

            abort(502, __('donation.gateway_unavailable'));
        }

        return $url;
    }

    /**
     * Read the Checkout Session from Stripe and store it once, only when the payment is fully paid.
     */
    public function recordPaidCheckout(string $sessionId): ?Donation
    {
        if (! $this->isLive() || ! str_starts_with($sessionId, 'cs_')) {
            return null;
        }

        try {
            $response = Http::withToken((string) config('services.stripe.secret'))
                ->get('https://api.stripe.com/v1/checkout/sessions/'.urlencode($sessionId));
        } catch (\Throwable $e) {
            Log::error('Stripe session lookup failed: '.$e->getMessage());

            return null;
        }

        if (! $response->successful() || ! is_array($response->json())) {
            return null;
        }

        return $this->recordPaidSession($response->json());
    }

    /**
     * Verify the `Stripe-Signature` header against the raw request payload.
     */
    public function hasValidSignature(string $payload, ?string $signatureHeader): bool
    {
        $secret = (string) config('services.stripe.webhook_secret');

        if ($secret === '' || empty($signatureHeader)) {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);

            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1' && $value !== null) {
                $signatures[] = $value;
            }
        }

        if (! is_numeric($timestamp) || $signatures === []) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > (int) config('services.stripe.webhook_tolerance', 300)) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function recordPaidSession(array $session): ?Donation
    {
        $metadata = is_array($session['metadata'] ?? null) ? $session['metadata'] : [];
        $amount = isset($metadata['amount']) ? (float) $metadata['amount'] : null;
        $cents = $amount !== null ? (int) round($amount * 100) : null;
        $paidCents = isset($session['amount_total']) ? (int) $session['amount_total'] : null;
        $sessionId = is_string($session['id'] ?? null) ? $session['id'] : '';

        if (
            ($session['payment_status'] ?? null) !== 'paid'
            || ($session['mode'] ?? null) !== 'payment'
            || strtolower((string) ($session['currency'] ?? '')) !== 'usd'
            || $sessionId === ''
            || $cents === null
            || $paidCents !== $cents
            || $cents < 100
        ) {
            return null;
        }

        $campaignId = filled($metadata['campaign_id'] ?? null) ? (int) $metadata['campaign_id'] : null;
        $campaign = $campaignId ? Campaign::query()->find($campaignId) : null;

        if ($campaignId && ! $campaign) {
            return null;
        }

        $existing = Donation::query()->where('stripe_session_id', $sessionId)->first();

        if ($existing) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($session, $sessionId, $amount, $campaign): Donation {
                $donation = Donation::create([
                    'amount' => $amount,
                    'frequency' => Donation::FREQUENCY_ONCE,
                    'target_type' => $campaign ? 'campaign' : 'general',
                    'campaign_id' => $campaign?->id,
                    'donation_category' => 'general',
                    'currency_ar' => 'دولار أمريكي',
                    'currency_en' => 'USD',
                    'payment_method' => 'stripe',
                    'payment_gateway' => 'stripe',
                    'stripe_session_id' => $sessionId,
                    'stripe_payment_intent_id' => is_string($session['payment_intent'] ?? null) ? $session['payment_intent'] : null,
                    'transfer_date' => now()->toDateString(),
                    'is_anonymous' => true,
                    'status' => 'verified',
                    'verified_at' => now(),
                ]);

                if ($campaign) {
                    $campaign->increment('raised_amount', (float) $donation->amount);
                }

                return $donation;
            });
        } catch (QueryException) {
            return Donation::query()->where('stripe_session_id', $sessionId)->first();
        }
    }
}
