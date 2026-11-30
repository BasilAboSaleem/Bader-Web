<?php

namespace Tests\Feature;

use App\Models\BeneficiaryAppeal;
use App\Models\BeneficiaryFamily;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeneficiaryAppealsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_disbursed_appeal_appears_as_a_benefit_in_the_person_search(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = BeneficiaryFamily::factory()->create([
            'head_name' => 'أحمد يوسف علي حمدان',
            'national_id' => '400000006',
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.appeals.store', $family), [
                'appealed_on' => '2026-11-01',
                'needs' => ['tent'],
                'status' => 'waiting',
            ])
            ->assertRedirect(route('dashboard.beneficiaries.show', $family));

        $this->assertDatabaseHas('beneficiary_appeals', [
            'beneficiary_family_id' => $family->id,
            'status' => 'waiting',
            'disbursement' => null,
        ]);

        $this->actingAs($admin)
            ->from(route('dashboard.beneficiaries.appeals.create', $family))
            ->post(route('dashboard.beneficiaries.appeals.store', $family), [
                'appealed_on' => '2026-11-02',
                'needs' => ['tent'],
                'status' => 'disbursed',
            ])
            ->assertRedirect(route('dashboard.beneficiaries.appeals.create', $family))
            ->assertSessionHasErrors(['disbursement', 'disbursed_on']);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.appeals.store', $family), [
                'appealed_on' => '2026-11-02',
                'needs' => ['tent'],
                'status' => 'disbursed',
                'disbursement' => 'خيمة عائلية',
                'disbursed_on' => '2026-11-20',
            ])
            ->assertRedirect(route('dashboard.beneficiaries.show', $family));

        $benefit = __('beneficiaries.appeal.benefit_line', [
            'item' => 'خيمة عائلية',
            'need' => __('beneficiaries.appeal.need.tent'),
            'date' => '2026-11-20',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.index', ['q' => '400000006']))
            ->assertOk()
            ->assertSee($benefit, false);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.show', $family))
            ->assertOk()
            ->assertSee($benefit, false)
            ->assertSee(__('beneficiaries.appeal.status.waiting'));

        $this->assertSame('أحمد يوسف علي حمدان', $family->fresh()->head_name);
    }

    public function test_a_rejected_appeal_requires_a_reason_and_is_not_shown_as_a_benefit(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = BeneficiaryFamily::factory()->create(['national_id' => '400000014']);

        $this->actingAs($admin)
            ->from(route('dashboard.beneficiaries.appeals.create', $family))
            ->post(route('dashboard.beneficiaries.appeals.store', $family), [
                'appealed_on' => '2026-11-03',
                'needs' => ['cash'],
                'status' => 'rejected',
            ])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.appeals.store', $family), [
                'appealed_on' => '2026-11-03',
                'needs' => ['cash'],
                'status' => 'rejected',
                'rejection_reason' => 'خارج نطاق المساعدة',
                'disbursement' => 'لا يُصرف',
                'disbursed_on' => '2026-11-04',
            ])
            ->assertRedirect();

        $appeal = BeneficiaryAppeal::query()->sole();
        $this->assertSame('rejected', $appeal->status);
        $this->assertSame('خارج نطاق المساعدة', $appeal->rejection_reason);
        $this->assertNull($appeal->disbursement);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.index', ['q' => '400000014']))
            ->assertOk()
            ->assertDontSee(__('beneficiaries.appeal.benefits'));
    }

    public function test_returning_an_appeal_to_waiting_removes_its_benefit(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = BeneficiaryFamily::factory()->create();
        $appeal = BeneficiaryAppeal::factory()->disbursed()->create([
            'beneficiary_family_id' => $family->id,
        ]);

        $this->actingAs($admin)
            ->put(route('dashboard.beneficiaries.appeals.update', [$family, $appeal]), [
                'appealed_on' => '2026-11-01',
                'needs' => ['tent'],
                'status' => 'waiting',
            ])
            ->assertRedirect(route('dashboard.beneficiaries.show', $family));

        $appeal->refresh();
        $this->assertSame('waiting', $appeal->status);
        $this->assertNull($appeal->disbursement);
        $this->assertNull($appeal->disbursed_on);
    }

    public function test_an_appeal_cannot_be_changed_from_another_family(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = BeneficiaryFamily::factory()->create();
        $other = BeneficiaryFamily::factory()->create();
        $appeal = BeneficiaryAppeal::factory()->create(['beneficiary_family_id' => $family->id]);

        $this->actingAs($admin)
            ->put(route('dashboard.beneficiaries.appeals.update', [$other, $appeal]), [
                'appealed_on' => '2026-11-01',
                'needs' => ['food_parcel'],
                'status' => 'field_research',
            ])
            ->assertNotFound();

        $this->assertSame('tent', $appeal->fresh()->need);
    }

    public function test_an_appeal_can_include_more_than_one_need(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = BeneficiaryFamily::factory()->create();

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.appeals.create', $family))
            ->assertOk()
            ->assertSee(__('beneficiaries.appeal.needs_hint'))
            ->assertSee('name="needs[]"', false);

        $this->actingAs($admin)
            ->from(route('dashboard.beneficiaries.appeals.create', $family))
            ->post(route('dashboard.beneficiaries.appeals.store', $family), [
                'appealed_on' => '2026-11-10',
                'needs' => [],
                'status' => 'waiting',
            ])
            ->assertSessionHasErrors('needs');

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.appeals.store', $family), [
                'appealed_on' => '2026-11-10',
                'needs' => ['tent', 'food_parcel', 'not-a-need'],
                'status' => 'waiting',
            ])
            ->assertSessionHasErrors('needs.2');

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.appeals.store', $family), [
                'appealed_on' => '2026-11-10',
                'needs' => ['tent', 'food_parcel', 'cash'],
                'status' => 'waiting',
            ])
            ->assertRedirect(route('dashboard.beneficiaries.show', $family));

        $appeal = BeneficiaryAppeal::query()->sole();
        $this->assertSame(['tent', 'food_parcel', 'cash'], $appeal->needs);
        $this->assertSame('tent', $appeal->need);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.show', $family))
            ->assertOk()
            ->assertSee(__('beneficiaries.appeal.need.tent'))
            ->assertSee(__('beneficiaries.appeal.need.food_parcel'))
            ->assertSee(__('beneficiaries.appeal.need.cash'));
    }

    public function test_board_members_cannot_record_an_appeal(): void
    {
        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $family = BeneficiaryFamily::factory()->create();

        $this->actingAs($board)
            ->post(route('dashboard.beneficiaries.appeals.store', $family), [
                'appealed_on' => '2026-11-01',
                'needs' => ['tent'],
                'status' => 'waiting',
            ])
            ->assertForbidden();
    }

    public function test_the_appeal_list_filters_disbursed_and_pending_appeals_by_type(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $disbursed = BeneficiaryFamily::factory()->create([
            'head_name' => 'سامي يوسف علي حمدان',
            'national_id' => '400000006',
        ]);
        $waiting = BeneficiaryFamily::factory()->create([
            'head_name' => 'أحمد يوسف علي حمدان',
            'national_id' => '400000014',
        ]);
        $research = BeneficiaryFamily::factory()->create([
            'head_name' => 'ليلى أحمد حسن النجار',
            'national_id' => '400000022',
        ]);

        BeneficiaryAppeal::factory()->disbursed()->create([
            'beneficiary_family_id' => $disbursed->id,
            'need' => 'tarp',
            'needs' => ['tarp'],
            'disbursement' => 'شادرين',
        ]);
        BeneficiaryAppeal::factory()->create([
            'beneficiary_family_id' => $waiting->id,
            'need' => 'tent',
            'needs' => ['tent'],
            'status' => BeneficiaryAppeal::STATUS_WAITING,
        ]);
        BeneficiaryAppeal::factory()->create([
            'beneficiary_family_id' => $research->id,
            'need' => 'tarp',
            'needs' => ['tarp', 'cash'],
            'status' => BeneficiaryAppeal::STATUS_FIELD_RESEARCH,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.appeals.index'))
            ->assertOk()
            ->assertSee('سامي يوسف علي حمدان')
            ->assertSee('أحمد يوسف علي حمدان')
            ->assertSee('ليلى أحمد حسن النجار')
            ->assertSee(__('beneficiaries.appeal.need.tarp'))
            ->assertSee(__('beneficiaries.appeal.need.cash'));

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.appeals.index', ['status' => 'disbursed']))
            ->assertOk()
            ->assertSee('سامي يوسف علي حمدان')
            ->assertSee('شادرين')
            ->assertDontSee('أحمد يوسف علي حمدان')
            ->assertDontSee('ليلى أحمد حسن النجار');

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.appeals.index', ['status' => 'pending', 'need' => 'tarp']))
            ->assertOk()
            ->assertSee('ليلى أحمد حسن النجار')
            ->assertDontSee('سامي يوسف علي حمدان')
            ->assertDontSee('أحمد يوسف علي حمدان');

        $this->actingAs($board)
            ->get(route('dashboard.beneficiaries.appeals.index'))
            ->assertForbidden();
    }

    public function test_deleting_a_family_removes_its_appeals(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = BeneficiaryFamily::factory()->create();
        BeneficiaryAppeal::factory()->create(['beneficiary_family_id' => $family->id]);

        $this->actingAs($admin)
            ->delete(route('dashboard.beneficiaries.destroy', $family))
            ->assertRedirect(route('dashboard.beneficiaries.index'));

        $this->assertDatabaseCount('beneficiary_appeals', 0);
        $this->assertDatabaseCount('beneficiary_families', 0);
    }
}
