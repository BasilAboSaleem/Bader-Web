<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DonationPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_sends_the_visitor_to_stripe_without_storing_a_donation(): void
    {
        config(['services.stripe.secret' => 'sk_test_bader']);
        $campaign = Campaign::factory()->create(['raised_amount' => 100]);
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_paid_campaign',
                'url' => 'https://checkout.stripe.com/c/pay/cs_paid_campaign',
            ]),
        ]);

        $this->post(route('donate.checkout'), [
            'campaign_id' => $campaign->id,
            'amount' => 50,
        ])->assertRedirect('https://checkout.stripe.com/c/pay/cs_paid_campaign');

        $this->assertDatabaseCount('donations', 0);
        $this->assertSame(100.0, (float) $campaign->fresh()->raised_amount);
        Http::assertSent(fn ($request): bool => $request->data()['metadata']['campaign_id'] === (string) $campaign->id
            && $request->data()['line_items'][0]['price_data']['unit_amount'] === 5000
            && ! isset($request->data()['customer_email']));
    }

    public function test_direct_donation_is_recorded_only_after_stripe_reports_it_paid(): void
    {
        config(['services.stripe.secret' => 'sk_test_bader']);
        $this->fakePaidSession('cs_direct', 2500, '');

        $this->get(route('donate.success', ['session_id' => 'cs_direct']))
            ->assertOk()
            ->assertSee('$25');

        $this->assertDatabaseHas('donations', [
            'stripe_session_id' => 'cs_direct',
            'amount' => 25,
            'target_type' => 'general',
            'campaign_id' => null,
            'payment_method' => 'stripe',
            'status' => 'verified',
            'is_anonymous' => true,
            'donor_name' => null,
        ]);
    }

    public function test_paid_campaign_session_increments_the_campaign_once(): void
    {
        config(['services.stripe.secret' => 'sk_test_bader']);
        $campaign = Campaign::factory()->create(['raised_amount' => 100]);
        $this->fakePaidSession('cs_campaign', 5000, (string) $campaign->id);

        $this->get(route('donate.success', ['session_id' => 'cs_campaign']))->assertOk();
        $this->get(route('donate.success', ['session_id' => 'cs_campaign']))->assertOk();

        $this->assertSame(1, Donation::query()->count());
        $this->assertSame(150.0, (float) $campaign->fresh()->raised_amount);
    }

    public function test_unpaid_or_mismatched_stripe_sessions_create_nothing(): void
    {
        config(['services.stripe.secret' => 'sk_test_bader']);
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions/cs_unpaid' => Http::response([
                'id' => 'cs_unpaid',
                'payment_status' => 'unpaid',
                'mode' => 'payment',
                'currency' => 'usd',
                'amount_total' => 5000,
                'metadata' => ['amount' => '50.00', 'campaign_id' => ''],
            ]),
            'https://api.stripe.com/v1/checkout/sessions/cs_mismatch' => Http::response([
                'id' => 'cs_mismatch',
                'payment_status' => 'paid',
                'mode' => 'payment',
                'currency' => 'usd',
                'amount_total' => 100,
                'metadata' => ['amount' => '50.00', 'campaign_id' => ''],
            ]),
        ]);

        $this->get(route('donate.success', ['session_id' => 'cs_unpaid']))->assertOk();
        $this->get(route('donate.success', ['session_id' => 'cs_mismatch']))->assertOk();

        $this->assertDatabaseCount('donations', 0);
    }

    public function test_checkout_without_stripe_keys_stores_nothing(): void
    {
        config(['services.stripe.secret' => '']);

        $this->post(route('donate.checkout'), ['amount' => 50])
            ->assertRedirect()
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('donations', 0);
    }

    public function test_unpublished_campaign_is_rejected_before_stripe(): void
    {
        config(['services.stripe.secret' => 'sk_test_bader']);
        $campaign = Campaign::factory()->draft()->create();

        $this->post(route('donate.checkout'), [
            'campaign_id' => $campaign->id,
            'amount' => 50,
        ])->assertSessionHasErrors('campaign_id');

        $this->assertDatabaseCount('donations', 0);
    }

    public function test_webhook_with_invalid_signature_is_rejected(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);

        $this->call('POST', route('donate.webhook'), [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => 't='.time().',v1=forged',
            'CONTENT_TYPE' => 'application/json',
        ], $this->completedSessionPayload('cs_signed'))->assertStatus(400);

        $this->assertDatabaseCount('donations', 0);
    }

    public function test_signed_webhook_records_the_paid_session_from_stripe(): void
    {
        config([
            'services.stripe.secret' => 'sk_test_bader',
            'services.stripe.webhook_secret' => 'whsec_test',
        ]);
        $campaign = Campaign::factory()->create(['raised_amount' => 100]);
        $this->fakePaidSession('cs_signed', 5000, (string) $campaign->id);
        $payload = $this->completedSessionPayload('cs_signed');
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');

        $this->call('POST', route('donate.webhook'), [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $this->assertDatabaseHas('donations', [
            'stripe_session_id' => 'cs_signed',
            'campaign_id' => $campaign->id,
            'status' => 'verified',
        ]);
        $this->assertSame(150.0, (float) $campaign->fresh()->raised_amount);
    }

    private function fakePaidSession(string $sessionId, int $cents, string $campaignId): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions/'.$sessionId => Http::response([
                'id' => $sessionId,
                'payment_status' => 'paid',
                'mode' => 'payment',
                'currency' => 'usd',
                'amount_total' => $cents,
                'payment_intent' => 'pi_'.$sessionId,
                'metadata' => [
                    'amount' => number_format($cents / 100, 2, '.', ''),
                    'campaign_id' => $campaignId,
                    'target_type' => $campaignId === '' ? 'general' : 'campaign',
                ],
            ]),
        ]);
    }

    private function completedSessionPayload(string $sessionId): string
    {
        return json_encode([
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => $sessionId, 'payment_status' => 'paid']],
        ]);
    }
}
