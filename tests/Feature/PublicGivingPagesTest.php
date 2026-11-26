<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Orphan;
use App\Models\OrphanFamily;
use App\Models\SponsorshipCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicGivingPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sponsorship_page_lists_approved_orphans_widow_families_and_students_and_filters_by_type(): void
    {
        $orphanFamily = OrphanFamily::factory()->approved()->create();
        Orphan::factory()->for($orphanFamily, 'family')->create(['full_name' => 'أحمد محمد سالم أبو عيد', 'birth_date' => now()->subYears(8)->toDateString()]);
        Orphan::factory()->for($orphanFamily, 'family')->sponsored()->create(['full_name' => 'سلمى محمد سالم أبو عيد']);
        $widowFamily = OrphanFamily::factory()->approved()->widowFamily()->create();
        Orphan::factory()->count(2)->for($widowFamily, 'family')->create();
        Orphan::factory()->for(OrphanFamily::factory(), 'family')->create(['full_name' => 'تيماء خالد عمر الشاعر']);
        $student = SponsorshipCase::factory()->create();
        $legacyOrphanCase = SponsorshipCase::factory()->create(['type' => 'orphan']);
        SponsorshipCase::factory()->hidden()->create();

        $this->get(route('sponsorship'))
            ->assertOk()
            ->assertSee('أحمد')
            ->assertSee(__('sponsorship.age_years', ['age' => 8]))
            ->assertSee('سلمى')
            ->assertSee(__('sponsorship.status.sponsored'))
            ->assertSee('فاطمة')
            ->assertSee($student->name_ar)
            ->assertDontSee('أحمد محمد سالم')
            ->assertDontSee($widowFamily->mother_full_name)
            ->assertDontSee($widowFamily->mother_national_id)
            ->assertDontSee('تيماء')
            ->assertDontSee($legacyOrphanCase->name_ar)
            ->assertSee(route('sponsorship.submit'), false)
            ->assertSee(route('orphan-registration'), false)
            ->assertViewHas('stats', fn (array $stats): bool => $stats['waiting'] === 3 && $stats['sponsored'] === 1);

        $this->get(route('sponsorship', ['type' => OrphanFamily::TYPE_WIDOW_FAMILY]))
            ->assertOk()
            ->assertViewHas('cases', fn ($cases): bool => $cases->count() === 1 && $cases->first()['family']->is($widowFamily));
    }

    public function test_case_page_offers_monthly_sponsorship_only_while_the_case_is_available(): void
    {
        $case = SponsorshipCase::factory()->create(['monthly_amount' => 45]);
        $sponsored = SponsorshipCase::factory()->sponsored()->create();
        $hidden = SponsorshipCase::factory()->hidden()->create();

        $this->get(route('sponsorship.show', $case->code))
            ->assertOk()
            ->assertSee($case->name_ar)
            ->assertSee('target_type=sponsorship&amp;target_id='.$case->id, false)
            ->assertSee('data-frequency="monthly"', false);

        $this->get(route('sponsorship.show', $sponsored->code))
            ->assertOk()
            ->assertSee(__('sponsorship_page.already_sponsored'))
            ->assertDontSee('target_type=sponsorship&amp;target_id='.$sponsored->id, false);

        $this->get(route('sponsorship.show', $hidden->code))->assertNotFound();
    }

    public function test_gift_donations_are_suspended_everywhere_and_old_gift_links_land_on_the_donate_form(): void
    {
        $campaign = Campaign::factory()->create();

        $this->get(route('gift', ['target_type' => 'campaign', 'target_id' => $campaign->id]))
            ->assertRedirect(route('donate', ['target_type' => 'campaign', 'target_id' => $campaign->id]));

        foreach ([route('home'), route('donate', ['gift' => 1]), route('campaigns.show', $campaign->key)] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertDontSee('href="'.route('gift'), false)
                ->assertDontSee('name="is_gift"', false)
                ->assertDontSee('aria-labelledby="gift-section-title"', false);
        }

        $this->get(route('sitemap'))->assertDontSee(route('gift'), false);
    }

    public function test_gift_and_zakat_pages_render_in_both_languages(): void
    {
        config(['bader.gift_enabled' => true]);

        foreach (['ar', 'en'] as $locale) {
            $this->withSession(['locale' => $locale])
                ->get(route('gift'))
                ->assertOk()
                ->assertSee('name="gift_recipient_name"', false)
                ->assertSee('data-gift-design', false)
                ->assertDontSee('gift_page.', false);

            $this->withSession(['locale' => $locale])
                ->get(route('zakat'))
                ->assertOk()
                ->assertSee('data-zakat', false)
                ->assertSee('data-gold-price="95"', false)
                ->assertDontSee('zakat_page.', false);
        }
    }

    public function test_donate_page_is_prefilled_from_the_query_string(): void
    {
        $campaign = Campaign::factory()->create(['allows_monthly' => true, 'preset_amounts' => [20, 40, 80]]);

        $this->get(route('donate', [
            'target_type' => 'campaign',
            'target_id' => $campaign->id,
            'amount' => 40,
            'frequency' => 'monthly',
            'category' => 'zakat',
        ]))
            ->assertOk()
            ->assertSee($campaign->title_ar)
            ->assertSee('value="'.$campaign->id.'" selected', false)
            ->assertSee('name="amount" value="40"', false)
            ->assertDontSee('name="frequency"', false);
    }

    public function test_donate_page_ignores_invalid_prefill_values(): void
    {
        $campaign = Campaign::factory()->create(['allows_monthly' => false]);
        $draft = Campaign::factory()->draft()->create();

        $this->get(route('donate', ['target_type' => 'campaign', 'target_id' => $campaign->id, 'amount' => '-5']))
            ->assertOk()
            ->assertDontSee('name="amount" value="-5"', false);

        $this->get(route('donate', ['target_type' => 'campaign', 'target_id' => $draft->id]))
            ->assertOk()
            ->assertDontSee('value="'.$draft->id.'"', false);
    }

    public function test_donate_page_shows_the_usdt_tron_address(): void
    {
        $this->get(route('donate'))
            ->assertOk()
            ->assertSee('TMK2Ebwpw8Bdx4Ume8pNsWqi4GkKxDTZ5M', false)
            ->assertSee('images/usdt-trc20.png', false)
            ->assertSee(__('donate_page.step_payment'))
            ->assertSee(__('donate_page.stripe_title'))
            ->assertSee(__('donate_page.method_usdt_hint'))
            ->assertSee(__('donate_page.usdt_title'))
            ->assertSee(__('donate_page.usdt_network'))
            ->assertSee(__('donate_page.usdt_warning'));
    }

    public function test_donate_page_does_not_ask_for_donor_or_gift_details(): void
    {
        config(['bader.gift_enabled' => true]);

        $this->get(route('donate', [
            'gift' => 1,
            'gift_recipient_name' => 'Mariam',
        ]))
            ->assertOk()
            ->assertDontSee('name="donor_name"', false)
            ->assertDontSee('name="is_gift"', false)
            ->assertDontSee('name="payment_method"', false);
    }

    public function test_success_page_shows_a_localized_receipt_with_the_gift_card(): void
    {
        $donation = Donation::create([
            'amount' => 75,
            'frequency' => Donation::FREQUENCY_ONCE,
            'target_type' => 'general',
            'donation_category' => 'sadaqah',
            'payment_method' => 'bank_transfer',
            'status' => 'pending',
            'is_gift' => true,
            'gift_recipient_name' => 'Mariam',
            'gift_card_design' => 'eid_fitr',
        ]);

        $this->withSession(['locale' => 'en'])
            ->get(route('donate.success', ['receipt' => $donation->receipt_number]))
            ->assertOk()
            ->assertSee($donation->receipt_number)
            ->assertSee('$75')
            ->assertSee(__('donate_success.pending_title', [], 'en'))
            ->assertSee('Eid al-Fitr gift')
            ->assertSee('Mariam')
            ->assertDontSee('donate_success.', false);

        $this->get(route('donate.success', ['receipt' => 'BDR-MISSING']))
            ->assertOk()
            ->assertSee(__('donate_success.not_found_title'));
    }
}
