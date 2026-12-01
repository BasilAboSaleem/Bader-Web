<?php

namespace Tests\Feature;

use App\Models\FinanceReportExclusion;
use App\Models\OrphanFamily;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use App\Models\SponsorshipDisbursement;
use App\Models\SponsorshipNotice;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrepaidSponsorshipNoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_prepaid_counts_in_the_total_only_on_its_first_disbursement_month(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $sponsor = Sponsor::factory()->create();
        $family = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'هدى كمال عبد الله',
            'sponsorship_amount' => 120,
        ]);

        $this->actingAs($admin)
            ->patch(route('dashboard.orphans.sponsorship', $family), [
                'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
                'sponsor_id' => $sponsor->id,
                'currency' => 'OMR',
                'started_at' => '2026-11-01',
                'renewal_type' => Sponsorship::RENEWAL_PREPAID,
                'planned_ended_at' => '2027-01-31',
                'sponsorship_amount' => 120,
            ])
            ->assertRedirect(route('dashboard.orphans.show', $family));

        $prepaid = Sponsorship::query()->where('orphan_family_id', $family->id)->active()->sole();
        $this->assertTrue($prepaid->count_first_month);

        foreach ([11 => 2026, 12 => 2026, 1 => 2027] as $month => $year) {
            SponsorshipDisbursement::factory()->create([
                'sponsorship_id' => $prepaid->id,
                'period_year' => $year,
                'period_month' => $month,
                'amount' => 120,
                'currency' => 'OMR',
            ]);
        }

        $ordinaryFamily = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'ليلى عبد الرحمن صالح',
            'sponsorship_amount' => 50,
        ]);
        $ordinary = Sponsorship::factory()->forMother($ordinaryFamily)->create([
            'monthly_amount' => 50,
            'currency' => 'OMR',
            'renewal_type' => Sponsorship::RENEWAL_RECURRING,
            'started_at' => '2026-11-01',
        ]);
        foreach ([11, 12] as $month) {
            SponsorshipDisbursement::factory()->create([
                'sponsorship_id' => $ordinary->id,
                'period_year' => 2026,
                'period_month' => $month,
                'amount' => 50,
                'currency' => 'OMR',
            ]);
        }

        $olderFamily = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'فاطمة أحمد محمود علي',
            'sponsorship_amount' => 40,
        ]);
        $older = Sponsorship::factory()->forMother($olderFamily)->create([
            'monthly_amount' => 40,
            'currency' => 'OMR',
            'renewal_type' => Sponsorship::RENEWAL_PREPAID,
            'started_at' => '2026-11-01',
            'planned_ended_at' => '2027-01-31',
        ]);
        $this->assertFalse($older->fresh()->count_first_month);
        SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $older->id,
            'period_year' => 2026,
            'period_month' => 11,
            'amount' => 40,
            'currency' => 'OMR',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('هدى كمال عبد الله')
            ->assertSee('فاطمة أحمد محمود علي')
            ->assertSee('120')
            ->assertSee('40')
            ->assertSeeInOrder([__('sponsors.disbursements.totals'), '170']);

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 12]))
            ->assertOk()
            ->assertSee('هدى كمال عبد الله')
            ->assertSee('120')
            ->assertSeeInOrder([__('sponsors.disbursements.totals'), '50']);

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2027, 'month' => 1]))
            ->assertOk()
            ->assertSee('هدى كمال عبد الله')
            ->assertSee('120')
            ->assertSeeInOrder([__('sponsors.disbursements.totals'), '0']);

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.exclusions.store'), [
                'year' => 2026,
                'month' => 11,
                'orphan_family_id' => $family->id,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance.print', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertDontSee('هدى كمال عبد الله')
            ->assertSeeInOrder([__('sponsors.disbursements.totals'), '50']);

        $exclusion = FinanceReportExclusion::query()->where('orphan_family_id', $family->id)->sole();
        $this->actingAs($admin)
            ->delete(route('dashboard.reports.finance.exclusions.destroy', $exclusion))
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('هدى كمال عبد الله')
            ->assertSeeInOrder([__('sponsors.disbursements.totals'), '170']);
    }

    public function test_prepaid_end_notices_stay_until_they_are_read_or_the_sponsorship_is_renewed(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $today = CarbonImmutable::today();
        $due = $this->prepaidEndingOn($today->addDays(10)->toDateString(), 'سلمى يوسف إبراهيم');
        $this->prepaidEndingOn($today->addDays(14)->toDateString(), 'مريم سعيد حسن');
        $this->prepaidEndingOn($today->subDay()->toDateString(), 'فاطمة أحمد محمود');
        $this->prepaidEndingOn($today->addDays(15)->toDateString(), 'هدى نبيل عبد القادر');
        Sponsorship::factory()->forMother(
            OrphanFamily::factory()->approved()->widowFamily()->create(['mother_full_name' => 'سعاد يوسف إبراهيم'])
        )->create([
            'renewal_type' => Sponsorship::RENEWAL_RECURRING,
            'planned_ended_at' => $today->addDays(3)->toDateString(),
        ]);
        Sponsorship::factory()->forMother(
            OrphanFamily::factory()->approved()->widowFamily()->create(['mother_full_name' => 'ليلى عبد الرحمن صالح'])
        )->oneTime($today->addDays(2)->toDateString())->create();

        $this->artisan('sponsorships:notify-prepaid-end')->assertSuccessful();
        $this->artisan('sponsorships:notify-prepaid-end')->assertSuccessful();

        $this->assertSame(3, SponsorshipNotice::query()->count());
        $this->assertDatabaseMissing('sponsorship_notices', ['sponsorship_id' => Sponsorship::query()->where('renewal_type', Sponsorship::RENEWAL_RECURRING)->value('id')]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('dashboard.sponsorship-notices.index'));

        $this->actingAs($board)
            ->get(route('dashboard.orphans.index'))
            ->assertOk()
            ->assertDontSee(route('dashboard.sponsorship-notices.index'));

        $this->actingAs($board)
            ->get(route('dashboard.sponsorship-notices.index'))
            ->assertForbidden();

        auth()->logout();

        $this->get(route('dashboard.sponsorship-notices.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->get(route('dashboard.sponsorship-notices.index'))
            ->assertOk()
            ->assertSee('سلمى يوسف إبراهيم')
            ->assertSee('مريم سعيد حسن')
            ->assertSee('فاطمة أحمد محمود')
            ->assertSee('#'.$due->orphan_family_id)
            ->assertSee('80')
            ->assertSee($today->addDays(10)->toDateString())
            ->assertSee(route('dashboard.orphans.show', $due->orphan_family_id))
            ->assertDontSee('هدى نبيل عبد القادر')
            ->assertDontSee('سعاد يوسف إبراهيم')
            ->assertDontSee('ليلى عبد الرحمن صالح');

        $notice = SponsorshipNotice::query()->where('sponsorship_id', $due->id)->sole();
        $this->actingAs($admin)
            ->patch(route('dashboard.sponsorship-notices.read', $notice))
            ->assertRedirect();

        $this->assertNotNull($notice->fresh()->read_at);
        $this->assertSame(3, SponsorshipNotice::query()->count());

        $this->actingAs($admin)
            ->get(route('dashboard.sponsorship-notices.index'))
            ->assertOk()
            ->assertSee(__('sponsorships.notices.read'))
            ->assertSee('سلمى يوسف إبراهيم');

        $moved = $today->addDays(4)->toDateString();
        $due->update(['planned_ended_at' => $moved]);

        $this->actingAs($admin)
            ->get(route('dashboard.sponsorship-notices.index'))
            ->assertOk()
            ->assertSee($moved);

        $this->assertNull($notice->fresh()->read_at);

        $due->update(['planned_ended_at' => $today->addDays(40)->toDateString()]);
        $this->actingAs($admin)
            ->get(route('dashboard.sponsorship-notices.index'))
            ->assertOk()
            ->assertDontSee('سلمى يوسف إبراهيم');
        $this->assertNotNull($notice->fresh()->resolved_at);

        $expired = Sponsorship::query()->whereDate('planned_ended_at', $today->subDay()->toDateString())->firstOrFail();
        $expired->update(['ended_at' => $today->toDateString()]);

        $this->actingAs($admin)
            ->get(route('dashboard.sponsorship-notices.index'))
            ->assertOk()
            ->assertDontSee('فاطمة أحمد محمود');
    }

    private function prepaidEndingOn(string $endsOn, string $name): Sponsorship
    {
        $family = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => $name,
        ]);

        return Sponsorship::factory()->forMother($family)->create([
            'monthly_amount' => 80,
            'currency' => 'OMR',
            'renewal_type' => Sponsorship::RENEWAL_PREPAID,
            'started_at' => CarbonImmutable::today()->subMonths(6)->toDateString(),
            'planned_ended_at' => $endsOn,
        ]);
    }
}
