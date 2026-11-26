<?php

namespace Tests\Feature;

use App\Models\Orphan;
use App\Models\OrphanFamily;
use App\Models\Sponsor;
use App\Models\SponsorRequest;
use App\Models\Sponsorship;
use App\Models\SponsorshipDisbursement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SponsorshipPortalAndDisbursementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sponsor_can_open_case_file_print_and_submit_a_stop_request(): void
    {
        $sponsor = Sponsor::factory()->withAccount()->create();
        $family = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_national_id' => '900111222',
            'mother_phone' => '0599000111',
            'mother_neighborhood' => 'الشجاعية',
        ]);
        $sponsorship = Sponsorship::factory()->forMother($family)->for($sponsor)->create([
            'monthly_amount' => 200,
            'currency' => 'USD',
            'renewal_type' => Sponsorship::RENEWAL_RECURRING,
        ]);

        $this->actingAs($sponsor->user)
            ->get(route('sponsor.show', $sponsorship))
            ->assertOk()
            ->assertSee('900111222')
            ->assertSee('0599000111')
            ->assertSee('الشجاعية')
            ->assertSee($family->father_full_name);

        $this->actingAs($sponsor->user)
            ->get(route('sponsor.print', $sponsorship))
            ->assertOk()
            ->assertSee(__('brand.name'))
            ->assertSee('900111222')
            ->assertSee(asset('brand/bader-logo.webp'), false);

        $this->actingAs($sponsor->user)
            ->post(route('sponsor.requests.store', $sponsorship), [
                'type' => SponsorRequest::TYPE_STOP,
                'message' => 'أحتاج إيقاف الكفالة.',
            ])
            ->assertRedirect(route('sponsor.show', $sponsorship));

        $this->assertDatabaseHas('sponsor_requests', [
            'sponsorship_id' => $sponsorship->id,
            'type' => SponsorRequest::TYPE_STOP,
            'status' => SponsorRequest::STATUS_PENDING,
        ]);
    }

    public function test_admin_approves_increase_request_and_records_disbursement_visible_to_sponsor(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $sponsor = Sponsor::factory()->withAccount()->create();
        $family = OrphanFamily::factory()->approved()->widowFamily()->create();
        $sponsorship = Sponsorship::factory()->forMother($family)->for($sponsor)->create([
            'monthly_amount' => 100,
            'currency' => 'USD',
        ]);

        $request = SponsorRequest::factory()->create([
            'sponsorship_id' => $sponsorship->id,
            'sponsor_id' => $sponsor->id,
            'type' => SponsorRequest::TYPE_INCREASE,
            'requested_amount' => 150,
            'currency' => 'USD',
        ]);

        $this->actingAs($admin)
            ->patch(route('dashboard.sponsor-requests.update', $request), [
                'decision' => SponsorRequest::STATUS_APPROVED,
            ])
            ->assertRedirect(route('dashboard.sponsor-requests.index'));

        $this->assertNotNull($sponsorship->fresh()->ended_at);
        $active = Sponsorship::query()->where('orphan_family_id', $family->id)->active()->first();
        $this->assertSame('150.00', $active->monthly_amount);

        $this->actingAs($admin)
            ->post(route('dashboard.disbursements.store'), [
                'period_year' => 2026,
                'period_month' => 9,
                'paid_on' => '2026-09-28',
                'rows' => [
                    [
                        'sponsorship_id' => $active->id,
                        'amount' => 150,
                        'currency' => 'USD',
                        'notes' => 'صرف سبتمبر',
                    ],
                ],
            ])
            ->assertRedirect(route('dashboard.disbursements.index', ['year' => 2026, 'month' => 9]));

        $this->assertDatabaseHas('sponsorship_disbursements', [
            'sponsorship_id' => $active->id,
            'period_year' => 2026,
            'period_month' => 9,
            'amount' => 150,
        ]);

        $this->actingAs($sponsor->user)
            ->get(route('sponsor.finance', $active))
            ->assertOk()
            ->assertSee('2026-09')
            ->assertSee('صرف سبتمبر');

        $this->actingAs($admin)
            ->get(route('dashboard.orphans.print', $family))
            ->assertOk()
            ->assertSee($family->code)
            ->assertSee(__('brand.name'));

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 9]))
            ->assertOk()
            ->assertSee($family->mother_full_name)
            ->assertSee(__('sponsors.report.col.month_amount'));
    }

    public function test_a_case_payment_date_is_entered_manually_and_can_be_changed(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = OrphanFamily::factory()->approved()->widowFamily()->create();
        $sponsorship = Sponsorship::factory()->forMother($family)->create([
            'monthly_amount' => 100,
            'currency' => 'USD',
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.disbursements.store'), [
                'period_year' => 2026,
                'period_month' => 11,
                'rows' => [[
                    'sponsorship_id' => $sponsorship->id,
                    'amount' => 100,
                    'currency' => 'USD',
                    'paid_on' => '2026-11-20',
                ]],
            ])
            ->assertRedirect(route('dashboard.disbursements.index', ['year' => 2026, 'month' => 11]));

        $row = SponsorshipDisbursement::query()->sole();
        $this->assertSame('2026-11-20', $row->paid_on->toDateString());

        $this->actingAs($admin)
            ->from(route('dashboard.orphans.show', $family))
            ->patch(route('dashboard.disbursements.update', $row), ['paid_on' => '2026-11-25'])
            ->assertRedirect(route('dashboard.orphans.show', $family))
            ->assertSessionHas('status', __('sponsors.disbursements.paid_on_saved'));

        $this->assertSame('2026-11-25', $row->fresh()->paid_on->toDateString());

        $this->actingAs($admin)
            ->get(route('dashboard.orphans.show', $family))
            ->assertOk()
            ->assertSee('2026-11-25')
            ->assertSee(__('sponsors.disbursements.paid_on_edit'));

        $this->actingAs($admin)
            ->post(route('dashboard.disbursements.store'), [
                'period_year' => 2026,
                'period_month' => 12,
                'rows' => [[
                    'sponsorship_id' => $sponsorship->id,
                    'amount' => 100,
                    'currency' => 'USD',
                ]],
            ])
            ->assertSessionHasErrors('rows.0.paid_on');

        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $this->actingAs($board)
            ->patch(route('dashboard.disbursements.update', $row), ['paid_on' => '2026-12-01'])
            ->assertForbidden();
        $this->assertSame('2026-11-25', $row->fresh()->paid_on->toDateString());
    }

    public function test_sponsor_cannot_see_another_sponsors_case_or_disbursement_tools(): void
    {
        $sponsor = Sponsor::factory()->withAccount()->create();
        $other = Sponsorship::factory()->create();

        $this->actingAs($sponsor->user)->get(route('sponsor.show', $other))->assertNotFound();
        $this->actingAs($sponsor->user)->get(route('dashboard.disbursements.index'))->assertForbidden();
        $this->actingAs($sponsor->user)->get(route('dashboard.orphans.print', $other->family))->assertForbidden();
    }

    public function test_assigning_sponsorship_stores_renewal_fields(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $sponsor = Sponsor::factory()->create();
        $family = OrphanFamily::factory()->approved()->create(['type' => OrphanFamily::TYPE_ORPHAN]);
        $orphan = Orphan::factory()->for($family, 'family')->create();

        $this->actingAs($admin)
            ->patch(route('dashboard.orphans.sponsorship', $family), [
                'orphans' => [
                    $orphan->id => [
                        'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
                        'sponsor_id' => $sponsor->id,
                        'monthly_amount' => 80,
                        'currency' => 'ILS',
                        'started_at' => '2026-01-01',
                        'renewal_type' => Sponsorship::RENEWAL_ONE_TIME,
                        'planned_ended_at' => '2026-06-30',
                    ],
                ],
            ])
            ->assertRedirect(route('dashboard.orphans.show', $family));

        $created = Sponsorship::query()->where('orphan_id', $orphan->id)->active()->first();

        $this->assertNotNull($created);
        $this->assertSame(Sponsorship::RENEWAL_ONE_TIME, $created->renewal_type);
        $this->assertSame('2026-06-30', $created->planned_ended_at->toDateString());
        $this->assertSame('80.00', $created->monthly_amount);
    }

    public function test_prepaid_period_records_every_covered_month_on_the_case_and_finance_reports(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $sponsor = Sponsor::factory()->withAccount()->create();
        $family = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'فاطمة أحمد محمود علي',
            'sponsorship_amount' => 120,
        ]);
        $sponsorship = Sponsorship::factory()->forMother($family)->for($sponsor)->create([
            'monthly_amount' => 120,
            'currency' => 'USD',
            'renewal_type' => Sponsorship::RENEWAL_PREPAID,
            'started_at' => '2026-11-25',
            'planned_ended_at' => '2027-01-25',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.orphans.show', $family))
            ->assertOk()
            ->assertSee(__('sponsors.disbursements.prepaid_title'))
            ->assertSee('2026-11-25')
            ->assertSee('2027-01-25');

        $this->actingAs($admin)
            ->post(route('dashboard.orphans.disbursements.prepaid', $family), [
                'covers_from' => '2026-11-25',
                'covers_until' => '2027-01-25',
                'paid_on' => '2026-11-25',
                'notes' => 'دفعة مقدمة لثلاثة أشهر',
            ])
            ->assertRedirect(route('dashboard.orphans.show', $family))
            ->assertSessionHas('status', __('sponsors.disbursements.prepaid_saved', ['months' => 3]));

        $this->assertDatabaseCount('sponsorship_disbursements', 3);
        $this->assertTrue(
            SponsorshipDisbursement::query()->get()->every(
                fn (SponsorshipDisbursement $row): bool => $row->paid_on->toDateString() === '2026-11-25'
            )
        );

        foreach ([11 => 2026, 12 => 2026, 1 => 2027] as $month => $year) {
            $this->assertDatabaseHas('sponsorship_disbursements', [
                'sponsorship_id' => $sponsorship->id,
                'period_year' => $year,
                'period_month' => $month,
                'amount' => 120,
                'notes' => 'دفعة مقدمة لثلاثة أشهر',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('dashboard.orphans.show', $family))
            ->assertOk()
            ->assertSee('2026-11')
            ->assertSee('2026-12')
            ->assertSee('2027-01')
            ->assertSee('$360.00');

        $this->actingAs($admin)
            ->get(route('dashboard.orphans.finance.print', $family))
            ->assertOk()
            ->assertSee('2026-11')
            ->assertSee('2027-01')
            ->assertSee('$360.00');

        $caseReport = $this->actingAs($admin)
            ->get(route('dashboard.orphans.print', $family))
            ->assertOk();
        $financeSection = (string) strstr($caseReport->getContent(), __('sponsors.report.finance_case'));
        $november = strpos($financeSection, '2026-11');
        $december = strpos($financeSection, '2026-12');
        $january = strpos($financeSection, '2027-01');
        $this->assertNotFalse($november);
        $this->assertTrue($november < $december && $december < $january);
        $this->assertStringNotContainsString(__('sponsors.column.sponsor'), $financeSection);

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('فاطمة أحمد محمود علي')
            ->assertSee('$120.00');

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2027, 'month' => 1]))
            ->assertOk()
            ->assertSee('فاطمة أحمد محمود علي');

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 10]))
            ->assertOk()
            ->assertDontSee('فاطمة أحمد محمود علي');

        $this->actingAs($sponsor->user)
            ->get(route('sponsor.finance', $sponsorship))
            ->assertOk()
            ->assertSee('2026-11')
            ->assertSee('2026-12')
            ->assertSee('2027-01')
            ->assertSee('دفعة مقدمة لثلاثة أشهر');
    }

    public function test_prepaid_period_records_each_active_sponsorship_and_keeps_months_already_paid(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $sponsor = Sponsor::factory()->create();
        $family = OrphanFamily::factory()->approved()->create(['type' => OrphanFamily::TYPE_ORPHAN]);
        $first = Orphan::factory()->for($family, 'family')->create();
        $second = Orphan::factory()->for($family, 'family')->create();
        $older = Sponsorship::factory()->for($sponsor)->create([
            'orphan_id' => $first->id,
            'orphan_family_id' => $family->id,
            'monthly_amount' => 40,
            'currency' => 'USD',
        ]);
        Sponsorship::factory()->for($sponsor)->create([
            'orphan_id' => $second->id,
            'orphan_family_id' => $family->id,
            'monthly_amount' => 60,
            'currency' => 'USD',
        ]);
        SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $older->id,
            'period_year' => 2026,
            'period_month' => 11,
            'amount' => 40,
            'currency' => 'USD',
            'paid_on' => '2026-11-01',
            'notes' => 'صرف سابق',
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.orphans.disbursements.prepaid', $family), [
                'covers_from' => '2026-11-25',
                'covers_until' => '2026-12-25',
                'paid_on' => '2026-11-25',
            ])
            ->assertRedirect(route('dashboard.orphans.show', $family))
            ->assertSessionHas('status', __('sponsors.disbursements.prepaid_saved_partial', [
                'created' => 3,
                'skipped' => 1,
            ]));

        $this->assertDatabaseCount('sponsorship_disbursements', 4);
        $this->assertDatabaseHas('sponsorship_disbursements', [
            'sponsorship_id' => $older->id,
            'period_month' => 11,
            'amount' => 40,
            'notes' => 'صرف سابق',
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.orphans.disbursements.prepaid', $family), [
                'covers_from' => '2026-11-25',
                'covers_until' => '2026-12-25',
                'paid_on' => '2026-11-25',
            ])
            ->assertSessionHas('status', __('sponsors.disbursements.prepaid_already'));

        $this->assertDatabaseCount('sponsorship_disbursements', 4);

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 12]))
            ->assertOk()
            ->assertSee('$100.00');
    }

    public function test_prepaid_period_rejects_an_invalid_range_or_a_case_without_sponsorship(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = OrphanFamily::factory()->approved()->widowFamily()->create();
        Sponsorship::factory()->forMother($family)->create();

        $this->actingAs($admin)
            ->post(route('dashboard.orphans.disbursements.prepaid', $family), [])
            ->assertSessionHasErrors(['covers_from', 'covers_until', 'paid_on']);

        $this->actingAs($admin)
            ->post(route('dashboard.orphans.disbursements.prepaid', $family), [
                'covers_from' => '2027-01-25',
                'covers_until' => '2026-11-25',
                'paid_on' => '2026-11-25',
            ])
            ->assertSessionHasErrors('covers_until');

        $this->actingAs($admin)
            ->post(route('dashboard.orphans.disbursements.prepaid', $family), [
                'covers_from' => '2020-01-01',
                'covers_until' => '2026-01-01',
                'paid_on' => '2026-01-01',
            ])
            ->assertSessionHasErrors('covers_until');

        $bare = OrphanFamily::factory()->approved()->widowFamily()->create();

        $this->actingAs($admin)
            ->from(route('dashboard.orphans.show', $bare))
            ->post(route('dashboard.orphans.disbursements.prepaid', $bare), [
                'covers_from' => '2026-11-25',
                'covers_until' => '2027-01-25',
                'paid_on' => '2026-11-25',
            ])
            ->assertSessionHasErrors('covers_from');

        $this->assertDatabaseCount('sponsorship_disbursements', 0);
    }

    public function test_board_member_cannot_record_a_prepaid_period(): void
    {
        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $family = OrphanFamily::factory()->approved()->widowFamily()->create();
        Sponsorship::factory()->forMother($family)->create();

        $this->actingAs($board)
            ->post(route('dashboard.orphans.disbursements.prepaid', $family), [
                'covers_from' => '2026-11-25',
                'covers_until' => '2027-01-25',
                'paid_on' => '2026-11-25',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('sponsorship_disbursements', 0);
    }
}
