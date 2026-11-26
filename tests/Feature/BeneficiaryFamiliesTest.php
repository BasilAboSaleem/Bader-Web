<?php

namespace Tests\Feature;

use App\Models\BeneficiaryFamily;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BeneficiaryFamiliesTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_residence_lists_gaza_localities_and_keeps_saved_governorates(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.create'))
            ->assertOk()
            ->assertSee(__('beneficiaries.governorate.middle_area'))
            ->assertSee(__('beneficiaries.area.nuseirat'))
            ->assertSee(__('beneficiaries.area.nuseirat_camp'))
            ->assertSee(__('beneficiaries.area.musaddar'))
            ->assertSee(__('beneficiaries.area.wadi_salqa'))
            ->assertSee(__('beneficiaries.area.deir_al_balah'))
            ->assertSee(__('beneficiaries.area.north_gaza'))
            ->assertSee(__('beneficiaries.area.tal_sultan'));
    }

    public function test_admin_can_add_a_family_with_only_the_name_and_national_id(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.store'), [
                'head_name' => 'خالد أحمد محمد النجار',
                'national_id' => '400000006',
            ])
            ->assertRedirect();

        $family = BeneficiaryFamily::query()->firstOrFail();

        $this->assertSame('خالد أحمد محمد النجار', $family->head_name);
        $this->assertSame('412345678', $family->national_id);
        $this->assertNull($family->wife_name);
        $this->assertNull($family->family_type);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.show', $family))
            ->assertOk()
            ->assertSee('خالد أحمد محمد النجار')
            ->assertSee('412345678')
            ->assertSee(__('beneficiaries.role.head'))
            ->assertSee(__('beneficiaries.household'));
    }

    public function test_optional_household_details_are_stored_and_shown(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.store'), [
                'head_name' => 'سامي يوسف علي حمدان',
                'national_id' => '400111222',
                'wife_name' => 'ليلى حسن عمر حمدان',
                'wife_national_id' => '400333444',
                'family_type' => 'married',
                'family_size' => 6,
                'phone' => '0599000111',
                'residence_status' => 'displaced',
                'area' => 'rafah',
                'shelter' => 'مخيم أرض الصمود',
                'displacement_type' => 'shelter',
                'original_residence' => 'north_gaza',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('beneficiary_families', [
            'national_id' => '400111222',
            'wife_national_id' => '400333444',
            'family_type' => 'married',
            'family_size' => 6,
            'area' => 'rafah',
            'shelter' => 'مخيم أرض الصمود',
            'original_residence' => 'north_gaza',
        ]);
    }

    public function test_name_and_national_id_are_required_and_an_existing_id_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        BeneficiaryFamily::factory()->create(['national_id' => '400111222', 'wife_national_id' => '400333444']);

        $this->actingAs($admin)
            ->from(route('dashboard.beneficiaries.create'))
            ->post(route('dashboard.beneficiaries.store'), [])
            ->assertRedirect(route('dashboard.beneficiaries.create'))
            ->assertSessionHasErrors(['head_name', 'national_id']);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.store'), [
                'head_name' => 'أسرة مكررة',
                'national_id' => '400333444',
            ])
            ->assertSessionHasErrors('national_id');

        $this->assertSame(1, BeneficiaryFamily::query()->count());
    }

    public function test_search_by_name_or_national_id_shows_the_matching_person_and_the_family(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = BeneficiaryFamily::factory()->create([
            'head_name' => 'خالد أحمد محمد النجار',
            'national_id' => '412345678',
            'wife_name' => 'ليلى حسن عمر النجار',
            'wife_national_id' => '498765432',
            'area' => 'khan_younis',
        ]);
        BeneficiaryFamily::factory()->create([
            'head_name' => 'سامي يوسف علي حمدان',
            'national_id' => '400000001',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.index', ['q' => 'ليلى حسن']))
            ->assertOk()
            ->assertSee('ليلى حسن عمر النجار')
            ->assertSee(__('beneficiaries.role.wife'))
            ->assertDontSee('سامي يوسف علي حمدان');

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.show', ['beneficiaryFamily' => $family, 'q' => '498765432']))
            ->assertOk()
            ->assertSee('ليلى حسن عمر النجار')
            ->assertSee('خالد أحمد محمد النجار')
            ->assertSee('498765432')
            ->assertSee(__('beneficiaries.area.khan_younis'));
    }

    public function test_family_names_are_escaped_in_the_registry(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = BeneficiaryFamily::factory()->create([
            'head_name' => 'أحمد <script>alert(1)</script> علي حسن',
            'national_id' => '455566677',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.show', $family))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_super_admin_sees_the_registry_and_an_editor_does_not(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('dashboard.beneficiaries.index').'"', false);

        $this->actingAs($editor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('dashboard.beneficiaries.index'), false);

        $this->actingAs($editor)
            ->get(route('dashboard.beneficiaries.index'))
            ->assertForbidden();
    }

    #[DataProvider('forbiddenRoles')]
    public function test_other_roles_cannot_open_the_registry(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route('dashboard.beneficiaries.index'))
            ->assertForbidden();
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('dashboard.beneficiaries.index'))
            ->assertRedirect(route('login'));
    }

    public function test_a_palestinian_id_is_checked_and_stored_as_nine_digits(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.store'), [
                'head_name' => 'خالد أحمد محمد النجار',
                'national_id' => '٤٠٠٠٠٠٠١٤',
                'wife_national_id' => '400000022',
            ])
            ->assertRedirect();

        $family = BeneficiaryFamily::query()->sole();
        $this->assertSame('400000014', $family->national_id);
        $this->assertSame('400000022', $family->wife_national_id);

        $this->actingAs($admin)
            ->from(route('dashboard.beneficiaries.create'))
            ->post(route('dashboard.beneficiaries.store'), [
                'head_name' => 'رقم مرفوض',
                'national_id' => '412345678',
            ])
            ->assertRedirect(route('dashboard.beneficiaries.create'))
            ->assertSessionHasErrors('national_id');

        $this->assertSame(1, BeneficiaryFamily::query()->count());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function forbiddenRoles(): array
    {
        return [
            'viewer' => [User::ROLE_VIEWER],
            'sponsor' => [User::ROLE_SPONSOR],
        ];
    }
}
