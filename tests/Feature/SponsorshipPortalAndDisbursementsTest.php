<?php

namespace Tests\Feature;

use App\Models\FinanceReportExclusion;
use App\Models\FinanceReportGroup;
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

        $this->actingAs($admin)
            ->get(route('dashboard.disbursements.index', ['year' => 2026, 'month' => 9]))
            ->assertOk()
            ->assertSee('150')
            ->assertDontSee('USD 150.00')
            ->assertDontSee(__('sponsors.disbursements.totals'));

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
            ->assertSee(__('sponsors.disbursements.case_records'));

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

    public function test_staff_can_delete_one_payment_from_the_case_file(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = OrphanFamily::factory()->approved()->widowFamily()->create();
        $sponsorship = Sponsorship::factory()->forMother($family)->create([
            'monthly_amount' => 80,
            'currency' => 'USD',
        ]);
        $kept = SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $sponsorship->id,
            'period_year' => 2026,
            'period_month' => 10,
            'amount' => 80,
            'currency' => 'USD',
            'paid_on' => '2026-10-05',
        ]);
        $trial = SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $sponsorship->id,
            'period_year' => 2026,
            'period_month' => 9,
            'amount' => 80,
            'currency' => 'USD',
            'paid_on' => '2026-09-05',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.orphans.show', $family))
            ->assertOk()
            ->assertSee(__('sponsors.disbursements.delete'))
            ->assertSee(route('dashboard.disbursements.destroy', $trial), false);

        $this->actingAs($admin)
            ->from(route('dashboard.orphans.show', $family))
            ->delete(route('dashboard.disbursements.destroy', $trial))
            ->assertRedirect(route('dashboard.orphans.show', $family))
            ->assertSessionHas('status', __('sponsors.disbursements.deleted'));

        $this->assertModelMissing($trial);
        $this->assertModelExists($kept);

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 9]))
            ->assertOk()
            ->assertDontSee($family->mother_full_name);

        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $this->actingAs($board)
            ->delete(route('dashboard.disbursements.destroy', $kept))
            ->assertForbidden();
        $this->assertModelExists($kept);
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

        $ordinary = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'سعاد يوسف إبراهيم',
            'sponsorship_amount' => 50,
        ]);
        $ordinarySponsorship = Sponsorship::factory()->forMother($ordinary)->create([
            'monthly_amount' => 50,
            'currency' => 'OMR',
            'renewal_type' => Sponsorship::RENEWAL_RECURRING,
            'started_at' => '2026-11-01',
        ]);
        SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $ordinarySponsorship->id,
            'period_year' => 2026,
            'period_month' => 11,
            'amount' => 50,
            'currency' => 'OMR',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('فاطمة أحمد محمود علي')
            ->assertSee('سعاد يوسف إبراهيم')
            ->assertSee('120')
            ->assertSeeInOrder([__('sponsors.disbursements.totals'), '50'])
            ->assertDontSee('3,420');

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

    public function test_a_corrected_prepaid_start_date_is_what_the_monthly_finance_report_uses(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $sponsor = Sponsor::factory()->create();
        $family = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'مريم سعيد حسن يوسف',
            'sponsorship_amount' => 90,
        ]);
        $other = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'هدى كمال عبد الله',
        ]);
        $terms = [
            'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
            'sponsor_id' => $sponsor->id,
            'currency' => 'OMR',
            'started_at' => '2026-04-01',
            'renewal_type' => Sponsorship::RENEWAL_PREPAID,
            'planned_ended_at' => '2026-12-31',
            'sponsorship_amount' => 90,
        ];

        $this->actingAs($admin)
            ->patch(route('dashboard.orphans.sponsorship', $family), $terms)
            ->assertRedirect(route('dashboard.orphans.show', $family));

        $original = Sponsorship::query()->where('orphan_family_id', $family->id)->sole();

        foreach ([4, 10] as $month) {
            SponsorshipDisbursement::factory()->create([
                'sponsorship_id' => $original->id,
                'period_year' => 2026,
                'period_month' => $month,
                'amount' => 90,
                'currency' => 'OMR',
                'paid_on' => sprintf('2026-%02d-15', $month),
            ]);
        }

        $ordinary = Sponsorship::factory()->forMother($other)->create([
            'monthly_amount' => 40,
            'currency' => 'USD',
        ]);
        SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $ordinary->id,
            'period_year' => 2026,
            'period_month' => 4,
            'amount' => 40,
            'currency' => 'USD',
            'paid_on' => '2026-04-15',
        ]);

        $this->actingAs($admin)
            ->patch(route('dashboard.orphans.sponsorship', $family), [
                ...$terms,
                'started_at' => '2026-10-01',
            ])
            ->assertRedirect(route('dashboard.orphans.show', $family));

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 4]))
            ->assertOk()
            ->assertDontSee('مريم سعيد حسن يوسف')
            ->assertSee('هدى كمال عبد الله');

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance.print', ['year' => 2026, 'month' => 10]))
            ->assertOk()
            ->assertSee('مريم سعيد حسن يوسف')
            ->assertSee('2026/10/01')
            ->assertDontSee('2026/04/01');

        $this->actingAs($admin)
            ->get(route('dashboard.orphans.finance', $family))
            ->assertOk()
            ->assertSee('2026-10')
            ->assertDontSee('2026-04');
    }

    public function test_a_corrected_sponsorship_amount_is_what_the_monthly_finance_report_prints(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $sponsor = Sponsor::factory()->create();
        $family = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'سعاد يوسف إبراهيم',
            'sponsorship_amount' => 418,
        ]);
        $terms = [
            'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
            'sponsor_id' => $sponsor->id,
            'currency' => 'OMR',
            'started_at' => '2026-11-01',
            'renewal_type' => Sponsorship::RENEWAL_PREPAID,
            'planned_ended_at' => '2026-12-31',
            'sponsorship_amount' => 418,
        ];

        $this->actingAs($admin)
            ->patch(route('dashboard.orphans.sponsorship', $family), $terms)
            ->assertRedirect(route('dashboard.orphans.show', $family));

        $original = Sponsorship::query()->where('orphan_family_id', $family->id)->sole();
        $currentMonth = SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $original->id,
            'period_year' => 2026,
            'period_month' => 11,
            'amount' => 418,
            'currency' => 'OMR',
            'paid_on' => '2026-11-15',
        ]);
        $earlierMonth = SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $original->id,
            'period_year' => 2026,
            'period_month' => 10,
            'amount' => 418,
            'currency' => 'OMR',
            'paid_on' => '2026-10-15',
        ]);
        $otherFamily = OrphanFamily::factory()->approved()->widowFamily()->create(['sponsorship_amount' => 418]);
        $otherSponsorship = Sponsorship::factory()->forMother($otherFamily)->create(['monthly_amount' => 418, 'currency' => 'OMR']);
        $otherPayout = SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $otherSponsorship->id,
            'period_year' => 2026,
            'period_month' => 10,
            'amount' => 418,
            'currency' => 'OMR',
        ]);

        $this->actingAs($admin)
            ->patch(route('dashboard.orphans.sponsorship', $family), [
                ...$terms,
                'sponsorship_amount' => 627,
            ])
            ->assertRedirect(route('dashboard.orphans.show', $family));

        $this->assertSame('627.00', $original->fresh()->monthly_amount);
        $this->assertSame('627.00', $family->fresh()->sponsorship_amount);
        $this->assertSame('627.00', $currentMonth->fresh()->amount);
        $this->assertSame('627.00', $earlierMonth->fresh()->amount);
        $this->assertSame('418.00', $otherPayout->fresh()->amount);

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance.print', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('سعاد يوسف إبراهيم')
            ->assertSee('627')
            ->assertDontSee('418');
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
            ->assertSee('100');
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

    public function test_the_month_report_names_only_the_latest_sponsor(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $previous = Sponsor::factory()->create(['name' => 'كافل سابق بالخطأ']);
        $current = Sponsor::factory()->create(['name' => 'أم خميس الكيومي']);
        $family = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'حالة الكافل الأخير',
            'sponsorship_amount' => 40,
        ]);
        $old = Sponsorship::factory()->forMother($family)->for($previous)->create([
            'monthly_amount' => 40,
            'currency' => 'OMR',
            'started_at' => '2026-04-01',
            'ended_at' => '2026-09-30',
        ]);
        Sponsorship::factory()->forMother($family)->for($current)->create([
            'monthly_amount' => 40,
            'currency' => 'OMR',
            'renewal_type' => Sponsorship::RENEWAL_PREPAID,
            'started_at' => '2026-10-01',
            'planned_ended_at' => '2027-03-30',
        ]);
        SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $old->id,
            'period_year' => 2026,
            'period_month' => 10,
            'amount' => 40,
            'currency' => 'OMR',
            'paid_on' => '2026-10-05',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance.print', ['year' => 2026, 'month' => 10]))
            ->assertOk()
            ->assertSee('حالة الكافل الأخير')
            ->assertSee('أم خميس الكيومي')
            ->assertDontSee('كافل سابق بالخطأ');
    }

    public function test_the_month_report_sums_sponsorship_amounts_and_can_leave_out_or_clear_a_month(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kept = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'ليلى عبد الرحمن صالح',
            'sponsorship_amount' => 640,
        ]);
        $leftOut = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'هدى نبيل عبد القادر',
            'sponsorship_amount' => 380,
        ]);
        $keptSponsorship = Sponsorship::factory()->forMother($kept)->create([
            'monthly_amount' => 640,
            'currency' => 'OMR',
        ]);
        $leftSponsorship = Sponsorship::factory()->forMother($leftOut)->create([
            'monthly_amount' => 380,
            'currency' => 'OMR',
        ]);

        foreach ([[$keptSponsorship, 11], [$leftSponsorship, 11], [$keptSponsorship, 12]] as [$sponsorship, $month]) {
            SponsorshipDisbursement::factory()->create([
                'sponsorship_id' => $sponsorship->id,
                'period_year' => 2026,
                'period_month' => $month,
                'amount' => 10,
                'currency' => 'USD',
                'paid_on' => sprintf('2026-%02d-05', $month),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('ليلى عبد الرحمن صالح')
            ->assertSee('هدى نبيل عبد القادر')
            ->assertSee('1,020')
            ->assertSee(__('sponsors.currency.OMR'))
            ->assertDontSee('3,420');

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.exclusions.store'), [
                'year' => 2026,
                'month' => 11,
                'orphan_family_id' => $leftOut->id,
            ])
            ->assertRedirect(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11]));

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance.print', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('ليلى عبد الرحمن صالح')
            ->assertDontSee('هدى نبيل عبد القادر')
            ->assertSee('640')
            ->assertDontSee('1,020');

        $this->actingAs($admin)
            ->delete(route('dashboard.reports.finance.exclusions.destroy', FinanceReportExclusion::query()->sole()))
            ->assertRedirect(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11]));

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('هدى نبيل عبد القادر')
            ->assertSee('1,020');

        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $this->actingAs($board)
            ->post(route('dashboard.reports.finance.exclusions.store'), [
                'year' => 2026,
                'month' => 11,
                'orphan_family_id' => $kept->id,
            ])
            ->assertForbidden();
        $this->actingAs($board)
            ->delete(route('dashboard.reports.finance.month.destroy'), ['year' => 2026, 'month' => 11])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('dashboard.reports.finance.month.destroy'), ['year' => 2026, 'month' => 11])
            ->assertRedirect(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11]));

        $this->assertDatabaseMissing('sponsorship_disbursements', [
            'period_year' => 2026,
            'period_month' => 11,
        ]);
        $this->assertDatabaseHas('sponsorship_disbursements', [
            'sponsorship_id' => $keptSponsorship->id,
            'period_year' => 2026,
            'period_month' => 12,
        ]);
    }

    public function test_choosing_a_finance_report_group_shows_only_its_cases(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $inside = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'سلمى يوسف عبد الكريم',
            'sponsorship_amount' => 90,
        ]);
        $outside = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'رباب هشام نمر',
            'sponsorship_amount' => 70,
        ]);
        $insideSponsorship = Sponsorship::factory()->forMother($inside)->create([
            'monthly_amount' => 90,
            'currency' => 'OMR',
        ]);
        $outsideSponsorship = Sponsorship::factory()->forMother($outside)->create([
            'monthly_amount' => 70,
            'currency' => 'OMR',
        ]);

        foreach ([$insideSponsorship, $outsideSponsorship] as $sponsorship) {
            SponsorshipDisbursement::factory()->create([
                'sponsorship_id' => $sponsorship->id,
                'period_year' => 2026,
                'period_month' => 11,
                'amount' => 10,
                'currency' => 'OMR',
                'paid_on' => '2026-11-05',
            ]);
        }

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.groups.store'), ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.groups.store'), ['name' => 'جهة الاختبار'])
            ->assertRedirect();

        $group = FinanceReportGroup::query()->where('name', 'جهة الاختبار')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance.groups.show', ['group' => $group, 'q' => 'سلمى']))
            ->assertOk()
            ->assertSee('سلمى يوسف عبد الكريم')
            ->assertDontSee('رباب هشام نمر');

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.groups.families.attach', $group), [
                'orphan_family_id' => $inside->id,
            ])
            ->assertRedirect(route('dashboard.reports.finance.groups.show', $group));

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11, 'group' => $group->id]))
            ->assertOk()
            ->assertSee('سلمى يوسف عبد الكريم')
            ->assertSee('جهة الاختبار')
            ->assertSee('90')
            ->assertDontSee('رباب هشام نمر');

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance.print', ['year' => 2026, 'month' => 11, 'group' => $group->id]))
            ->assertOk()
            ->assertSee('سلمى يوسف عبد الكريم')
            ->assertSee('كشف الكفالة لشهر')
            ->assertDontSee('جهة الاختبار')
            ->assertDontSee('رباب هشام نمر');

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('سلمى يوسف عبد الكريم')
            ->assertSee('رباب هشام نمر');

        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $this->actingAs($board)
            ->get(route('dashboard.reports.finance', ['year' => 2026, 'month' => 11, 'group' => $group->id]))
            ->assertOk()
            ->assertSee('سلمى يوسف عبد الكريم');
        $this->actingAs($board)
            ->post(route('dashboard.reports.finance.groups.store'), ['name' => 'جهة أخرى'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('dashboard.reports.finance.groups.destroy', $group))
            ->assertRedirect(route('dashboard.reports.finance.groups.index'));

        $this->assertDatabaseMissing('finance_report_groups', ['id' => $group->id]);
        $this->assertDatabaseHas('sponsorship_disbursements', [
            'sponsorship_id' => $insideSponsorship->id,
            'period_year' => 2026,
            'period_month' => 11,
        ]);
        $this->assertDatabaseHas('orphan_families', ['id' => $inside->id]);
    }

    public function test_many_cases_stay_assigned_to_a_report_group_until_one_is_removed(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $first = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'الأولى للإسناد',
            'mother_national_id' => '800000002',
        ]);
        $second = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'الثانية للإسناد',
            'mother_national_id' => '800000010',
        ]);
        Sponsorship::factory()->forMother($first)->create();
        Sponsorship::factory()->forMother($second)->create();
        $group = FinanceReportGroup::query()->create(['name' => 'إسناد جماعي']);

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.groups.families.attach-many', $group), [
                'national_ids' => "800000002\n800000099",
            ])
            ->assertRedirect(route('dashboard.reports.finance.groups.show', $group))
            ->assertSessionHas('assignment_refusals', [
                '800000099 — غير موجود في الملفات.',
            ]);

        $this->assertTrue($group->families()->whereKey($first->id)->exists());
        $this->assertFalse($group->families()->whereKey($second->id)->exists());

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.groups.families.attach-many', $group), [
                'national_ids' => '800000010',
            ])
            ->assertRedirect(route('dashboard.reports.finance.groups.show', $group));

        $this->assertTrue($group->families()->whereKey($first->id)->exists());
        $this->assertTrue($group->families()->whereKey($second->id)->exists());

        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $this->actingAs($board)
            ->post(route('dashboard.reports.finance.groups.families.attach-many', $group), [
                'national_ids' => '800000002',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('dashboard.reports.finance.groups.families.detach', [$group, $first]))
            ->assertRedirect(route('dashboard.reports.finance.groups.show', $group));

        $this->assertFalse($group->families()->whereKey($first->id)->exists());
        $this->assertTrue($group->families()->whereKey($second->id)->exists());
    }

    public function test_bulk_assignment_keeps_only_the_sponsored_mother_file_and_names_every_refusal(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $sponsored = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'منال محمد صادق الطحلة',
            'mother_national_id' => '804337632',
        ]);
        $copy = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'وصال هاني محمد حمدونة',
            'mother_national_id' => '804337632',
        ]);
        $ended = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'وائلة رمضان مرزوق أبو معمر',
            'mother_national_id' => '801850454',
        ]);
        $motherOfOrphan = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'جهاد أحمد سلامة البطران',
            'mother_national_id' => '413386228',
        ]);
        Orphan::factory()->create([
            'orphan_family_id' => $motherOfOrphan->id,
            'full_name' => 'سامح محمد محمود البطران',
            'national_id' => '444208854',
        ]);
        $guardianOnly = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'هدى نبيل عبد القادر',
            'mother_national_id' => '400000006',
            'guardian_national_id' => '400000014',
        ]);
        $firstSponsored = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'نسخة مكفولة أولى',
            'mother_national_id' => '800000028',
        ]);
        $secondSponsored = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'نسخة مكفولة ثانية',
            'mother_national_id' => '800000028',
        ]);

        Sponsorship::factory()->forMother($sponsored)->create();
        Sponsorship::factory()->forMother($ended)->ended()->create();
        Sponsorship::factory()->forMother($motherOfOrphan)->create();
        Sponsorship::factory()->forMother($guardianOnly)->create();
        Sponsorship::factory()->forMother($firstSponsored)->create();
        Sponsorship::factory()->forMother($secondSponsored)->create();

        $group = FinanceReportGroup::query()->create(['name' => 'كفالة جهة رسمية']);

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.groups.families.attach-many', $group), [
                'national_ids' => "804337632\n801850454\n444208854\n400000014\n800000028\n800000099",
            ])
            ->assertRedirect(route('dashboard.reports.finance.groups.show', $group))
            ->assertSessionHas('assignment_refusals', [
                'وصال هاني محمد حمدونة — تُركت هذه النسخة لأنها بلا كفالة، وأُسندت النسخة المكفولة فقط.',
                'وائلة رمضان مرزوق أبو معمر — لم تُسند لأن ملفها بلا كفالة.',
                '444208854 — لم يُسند. هذا رقم اليتيم سامح محمد محمود البطران في ملف جهاد أحمد سلامة البطران، وليس رقم الأم، ولا يوجد ملف مكفول للأم بهذا الرقم.',
                '400000014 — لم يُسند. هذا رقم الوصي في ملف هدى نبيل عبد القادر وليس رقم الأم.',
                '800000028 — لم يُسند لأن الرقم موجود على أكثر من ملف مكفول: نسخة مكفولة أولى، نسخة مكفولة ثانية.',
                '800000099 — غير موجود في الملفات.',
            ]);

        $this->assertTrue($group->families()->whereKey($sponsored->id)->exists());
        $this->assertFalse($group->families()->whereKey($copy->id)->exists());
        $this->assertFalse($group->families()->whereKey($ended->id)->exists());
        $this->assertFalse($group->families()->whereKey($motherOfOrphan->id)->exists());
        $this->assertFalse($group->families()->whereKey($guardianOnly->id)->exists());
        $this->assertFalse($group->families()->whereKey($firstSponsored->id)->exists());
        $this->assertFalse($group->families()->whereKey($secondSponsored->id)->exists());

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.groups.families.attach', $group), [
                'orphan_family_id' => $copy->id,
            ])
            ->assertRedirect(route('dashboard.reports.finance.groups.show', $group))
            ->assertSessionHasErrors([
                'orphan_family_id' => 'وصال هاني محمد حمدونة — لم تُسند لأن ملفها بلا كفالة.',
            ]);

        $this->assertFalse($group->families()->whereKey($copy->id)->exists());
    }

    public function test_an_orphan_id_assigns_his_sponsored_individual_file_and_not_his_mothers_family(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $mother = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'جهاد أحمد سلامة البطران',
            'mother_national_id' => '413386228',
        ]);
        Orphan::factory()->create([
            'orphan_family_id' => $mother->id,
            'full_name' => 'سامح محمد محمود البطران',
            'national_id' => '444208854',
        ]);
        $individual = OrphanFamily::factory()->approved()->create([
            'type' => OrphanFamily::TYPE_ORPHAN,
            'father_full_name' => 'محمد محمود البطران',
        ]);
        Orphan::factory()->create([
            'orphan_family_id' => $individual->id,
            'full_name' => 'سامح محمد محمود البطران',
            'national_id' => '444208854',
        ]);
        Sponsorship::factory()->forMother($mother)->create();
        Sponsorship::factory()->forMother($individual)->create();
        $group = FinanceReportGroup::query()->create(['name' => 'ملف سامح']);

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.groups.families.attach-many', $group), [
                'national_ids' => '444208854',
            ])
            ->assertRedirect(route('dashboard.reports.finance.groups.show', $group))
            ->assertSessionHas('assignment_refusals', []);

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance.groups.show', $group))
            ->assertOk()
            ->assertSee('سامح محمد محمود البطران')
            ->assertDontSee('جهاد أحمد سلامة البطران');

        $this->assertTrue($group->families()->whereKey($individual->id)->exists());
        $this->assertFalse($group->families()->whereKey($mother->id)->exists());

        $unsponsored = OrphanFamily::factory()->approved()->create([
            'type' => OrphanFamily::TYPE_ORPHAN,
            'father_full_name' => 'ملف منفرد بلا كفالة',
        ]);
        Orphan::factory()->create([
            'orphan_family_id' => $unsponsored->id,
            'full_name' => 'يتيم بلا كفالة',
            'national_id' => '400000022',
        ]);
        $widow = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'أم اليتيم بلا كفالة',
            'mother_national_id' => '400000006',
        ]);
        Orphan::factory()->create([
            'orphan_family_id' => $widow->id,
            'full_name' => 'يتيم بلا كفالة',
            'national_id' => '400000022',
        ]);
        Sponsorship::factory()->forMother($widow)->create();

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.groups.families.attach-many', $group), [
                'national_ids' => '400000022',
            ])
            ->assertSessionHas('assignment_refusals', [
                'يتيم بلا كفالة — لم يُسند ملف اليتيم المنفرد لأن لا كفالة عليه.',
            ]);
        $this->assertFalse($group->families()->whereKey($unsponsored->id)->exists());
        $this->assertFalse($group->families()->whereKey($widow->id)->exists());

        $first = OrphanFamily::factory()->approved()->create([
            'type' => OrphanFamily::TYPE_ORPHAN,
            'father_full_name' => 'ملف منفرد أول',
        ]);
        $second = OrphanFamily::factory()->approved()->create([
            'type' => OrphanFamily::TYPE_ORPHAN,
            'father_full_name' => 'ملف منفرد ثان',
        ]);
        foreach ([$first, $second] as $family) {
            Orphan::factory()->create([
                'orphan_family_id' => $family->id,
                'full_name' => 'يتيم مكرر',
                'national_id' => '400000014',
            ]);
            Sponsorship::factory()->forMother($family)->create();
        }

        $this->actingAs($admin)
            ->post(route('dashboard.reports.finance.groups.families.attach-many', $group), [
                'national_ids' => '400000014',
            ])
            ->assertSessionHas('assignment_refusals', [
                '400000014 — لم يُسند لأن الرقم موجود على أكثر من ملف مكفول: يتيم مكرر، يتيم مكرر.',
            ]);
        $this->assertFalse($group->families()->whereKey($first->id)->exists());
        $this->assertFalse($group->families()->whereKey($second->id)->exists());
    }

    public function test_removing_everyone_from_a_report_group_leaves_the_files_and_payouts(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $first = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'الأولى للإزالة',
            'mother_national_id' => '800000002',
        ]);
        $second = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'الثانية للإزالة',
            'mother_national_id' => '800000010',
        ]);
        $firstSponsorship = Sponsorship::factory()->forMother($first)->create();
        Sponsorship::factory()->forMother($second)->create();
        SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $firstSponsorship->id,
            'period_year' => 2026,
            'period_month' => 11,
            'amount' => 90,
            'currency' => 'OMR',
        ]);
        $group = FinanceReportGroup::query()->create(['name' => 'إزالة الجميع']);
        $group->families()->sync([$first->id, $second->id]);

        $this->actingAs($admin)
            ->get(route('dashboard.reports.finance.groups.show', $group))
            ->assertOk()
            ->assertSee('إزالة الجميع من الإسناد');

        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $this->actingAs($board)
            ->delete(route('dashboard.reports.finance.groups.families.detach-all', $group))
            ->assertForbidden();
        $this->assertSame(2, $group->families()->count());

        $this->actingAs($admin)
            ->delete(route('dashboard.reports.finance.groups.families.detach-all', $group))
            ->assertRedirect(route('dashboard.reports.finance.groups.show', $group))
            ->assertSessionHas('status', 'أُزيلت 2 حالة من الإسناد. الملفات والصرف باقيان.');

        $this->assertSame(0, $group->families()->count());
        $this->assertDatabaseHas('orphan_families', ['id' => $first->id]);
        $this->assertDatabaseHas('orphan_families', ['id' => $second->id]);
        $this->assertDatabaseHas('sponsorship_disbursements', [
            'sponsorship_id' => $firstSponsorship->id,
            'period_year' => 2026,
            'period_month' => 11,
        ]);
        $this->assertDatabaseHas('finance_report_groups', ['id' => $group->id]);
    }
}
