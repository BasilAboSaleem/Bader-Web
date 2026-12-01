<?php

namespace Tests\Feature;

use App\Models\Orphan;
use App\Models\OrphanFamily;
use App\Models\Sponsor;
use App\Models\SponsorRequest;
use App\Models\Sponsorship;
use App\Models\SponsorshipDisbursement;
use App\Models\User;
use App\Support\OrphanFamilyInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardOrphansTest extends TestCase
{
    use RefreshDatabase;

    public function test_orphan_files_are_closed_to_guests_and_viewers(): void
    {
        $family = OrphanFamily::factory()->create();
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);

        $this->get(route('dashboard.orphans.index'))->assertRedirect(route('login'));
        $this->get(route('dashboard.orphans.document', [$family, 'mother_id']))->assertRedirect(route('login'));

        $this->actingAs($viewer)->get(route('dashboard.orphans.show', $family))->assertForbidden();
        $this->actingAs($viewer)->get(route('dashboard.orphans.document', [$family, 'mother_id']))->assertForbidden();
        $this->actingAs($viewer)->get(route('dashboard'))->assertDontSee('href="'.route('dashboard.orphans.index').'"', false);
    }

    public function test_admin_reviews_a_website_registration_before_visitors_see_it(): void
    {
        $admin = User::factory()->create();
        $family = OrphanFamily::factory()->create();
        Orphan::factory()->for($family, 'family')->create([
            'full_name' => 'يوسف محمد سالم أبو عيد',
            'national_id' => '400000089',
            'birth_date' => now()->subYears(9)->toDateString(),
        ]);

        $this->get(route('sponsorship'))->assertDontSee('يوسف');

        $this->actingAs($admin)->get(route('dashboard.orphans.index'))
            ->assertOk()
            ->assertViewHas('currentStatus', OrphanFamily::REVIEW_PENDING)
            ->assertSee($family->code)
            ->assertSee(__('orphans.status.pending_review'))
            ->assertDontSee(__('orphans.status.available'));

        $this->actingAs($admin)->get(route('dashboard.orphans.show', $family))
            ->assertOk()
            ->assertSee('يوسف محمد سالم أبو عيد')
            ->assertSee('400000089')
            ->assertSee(route('dashboard.orphans.document', [$family, 'martyr_certificate']), false);

        $this->actingAs($admin)->patch(route('dashboard.orphans.review', $family), ['review_status' => OrphanFamily::REVIEW_APPROVED])
            ->assertRedirect(route('dashboard.orphans.show', $family));

        $family->refresh();
        $this->assertTrue($family->isApproved());
        $this->assertTrue($family->reviewer->is($admin));

        $this->get(route('sponsorship'))
            ->assertOk()
            ->assertSee('يوسف')
            ->assertSee(__('sponsorship.age_years', ['age' => 9]))
            ->assertDontSee('يوسف محمد')
            ->assertDontSee('400000089')
            ->assertDontSee($family->father_full_name);

        $this->actingAs($admin)->patch(route('dashboard.orphans.review', $family), [
            'review_status' => OrphanFamily::REVIEW_REJECTED,
            'review_notes' => 'الوثائق غير واضحة',
        ]);

        $this->assertSame('الوثائق غير واضحة', $family->refresh()->review_notes);
        $this->get(route('sponsorship'))->assertDontSee('يوسف');
    }

    public function test_attachments_are_served_only_from_the_private_disk_for_known_documents(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('orphan-documents/test/mother-id.jpg', 'image-bytes');
        $admin = User::factory()->create();
        $family = OrphanFamily::factory()->create();

        $this->actingAs($admin)->get(route('dashboard.orphans.document', [$family, 'mother_id']))
            ->assertOk()
            ->assertStreamedContent('image-bytes');

        $this->actingAs($admin)->get(route('dashboard.orphans.document', [$family, 'passport']))->assertNotFound();
    }

    public function test_optional_portrait_is_shrunk_kept_on_later_edits_and_stays_private(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('dashboard.orphans.store'), [
            'type' => OrphanFamily::TYPE_ORPHAN,
            'contact_name' => 'عبد الله سالم أبو عيد',
            'contact_relation' => 'العم',
            'contact_phone' => '0599123456',
            'father_full_name' => 'محمد سالم خليل أبو عيد',
            'father_death_date' => '2024-02-10',
            'father_death_cause' => 'استشهد في قصف',
            'orphans' => [[
                'full_name' => 'أحمد محمد سالم أبو عيد',
                'birth_date' => '2015-06-01',
                'national_id' => '400000089',
                'education_stage' => 'primary',
                'health_status' => 'healthy',
                'photo' => UploadedFile::fake()->image('ahmad.jpg', 2000, 1500),
            ]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $family = OrphanFamily::sole();
        $orphan = $family->orphans()->first();
        $stored = $orphan->photo;
        [$width, $height] = getimagesize(Storage::disk('local')->path($stored));

        $this->assertStringEndsWith('.jpg', $stored);
        $this->assertLessThanOrEqual(OrphanFamilyInput::PHOTO_MAX_EDGE, max($width, $height));
        $this->assertLessThan(80 * 1024, Storage::disk('local')->size($stored));

        auth()->logout();
        $this->get(route('dashboard.orphans.photo', [$family, $orphan]))->assertRedirect(route('login'));
        $this->actingAs($admin)->get(route('dashboard.orphans.photo', [$family, $orphan]))->assertOk();
        $this->actingAs($admin)->get(route('dashboard.orphans.show', $family))
            ->assertSee(route('dashboard.orphans.photo', [$family, $orphan]), false)
            ->assertSee('data-lightbox="orphan-portraits"', false);
        $this->actingAs($admin)->get(route('dashboard.orphans.edit', $family))
            ->assertSee('name="orphans[0][photo]"', false)
            ->assertSee(route('dashboard.orphans.photo', [$family, $orphan]), false);

        $other = Orphan::factory()->create();
        $this->actingAs($admin)->get(route('dashboard.orphans.photo', [$family, $other]))->assertNotFound();

        $this->actingAs($admin)->put(route('dashboard.orphans.update', $family), [
            'type' => OrphanFamily::TYPE_ORPHAN,
            'contact_name' => 'عبد الله سالم أبو عيد',
            'contact_relation' => 'العم',
            'contact_phone' => '0599123456',
            'father_full_name' => 'محمد سالم خليل أبو عيد',
            'father_death_date' => '2024-02-10',
            'father_death_cause' => 'استشهد في قصف',
            'orphans' => [[
                'id' => $orphan->id,
                'full_name' => 'أحمد محمد سالم أبو عيد',
                'birth_date' => '2015-06-01',
                'national_id' => '400000089',
                'education_stage' => 'primary',
                'health_status' => 'healthy',
            ]],
        ])->assertRedirect(route('dashboard.orphans.show', $family));

        $this->assertSame($stored, $orphan->refresh()->photo);
        Storage::disk('local')->assertExists($stored);

        $this->actingAs($admin)->post(route('dashboard.orphans.store'), [
            'type' => OrphanFamily::TYPE_ORPHAN,
            'contact_name' => 'عبد الله سالم أبو عيد',
            'contact_relation' => 'العم',
            'contact_phone' => '0599123456',
            'father_full_name' => 'محمد سالم خليل أبو عيد',
            'father_death_date' => '2024-02-10',
            'father_death_cause' => 'استشهد في قصف',
            'orphans' => [[
                'full_name' => 'سلمى محمد سالم أبو عيد',
                'birth_date' => '2017-03-20',
                'national_id' => '423456789',
                'education_stage' => 'primary',
                'health_status' => 'healthy',
                'photo' => UploadedFile::fake()->image('big.jpg')->size(OrphanFamilyInput::PHOTO_MAX_KB + 200),
            ]],
        ])->assertSessionHasErrors(['orphans.0.photo']);

        $this->actingAs($admin)->delete(route('dashboard.orphans.destroy', $family));

        Storage::disk('local')->assertMissing($stored);
    }

    public function test_staff_cannot_open_a_second_file_for_an_existing_national_id(): void
    {
        $admin = User::factory()->create();
        $payload = [
            'type' => OrphanFamily::TYPE_ORPHAN,
            'contact_name' => 'عبد الله سالم أبو عيد',
            'contact_relation' => 'العم',
            'contact_phone' => '0599123456',
            'father_full_name' => 'محمد سالم خليل أبو عيد',
            'father_death_date' => '2024-02-10',
            'father_death_cause' => 'استشهد في قصف',
            'orphans' => [[
                'full_name' => 'أحمد محمد سالم أبو عيد',
                'birth_date' => '2015-06-01',
                'national_id' => '400000089',
                'education_stage' => 'primary',
                'health_status' => 'healthy',
            ]],
        ];

        $this->actingAs($admin)->post(route('dashboard.orphans.store'), $payload)->assertSessionHasNoErrors();

        $family = OrphanFamily::sole();
        $orphan = $family->orphans()->first();

        $this->actingAs($admin)->post(route('dashboard.orphans.store'), $payload)
            ->assertSessionHasErrors([
                'orphans.0.national_id' => __('orphans.national_id_already_registered', ['id' => '400000089']),
            ]);

        $this->actingAs($admin)->put(route('dashboard.orphans.update', $family), [
            ...$payload,
            'contact_phone' => '0599000000',
            'orphans' => [[
                ...$payload['orphans'][0],
                'id' => $orphan->id,
            ]],
        ])->assertRedirect(route('dashboard.orphans.show', $family));

        $this->assertSame('0599000000', $family->refresh()->contact_phone);
        $this->assertSame(1, OrphanFamily::count());
    }

    public function test_an_orphan_id_can_be_corrected_on_his_individual_file_when_it_is_already_on_his_mothers_file(): void
    {
        $admin = User::factory()->create();
        $widow = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'جهاد أحمد سلامة البطران',
            'mother_national_id' => '400000063',
        ]);
        Orphan::factory()->for($widow, 'family')->create([
            'full_name' => 'سامح محمد محمود البطران',
            'national_id' => '423456789',
        ]);
        $individual = OrphanFamily::factory()->approved()->create([
            'type' => OrphanFamily::TYPE_ORPHAN,
            'father_full_name' => 'محمد محمود البطران',
            'father_death_date' => '2024-02-10',
            'father_death_cause' => 'استشهد في قصف',
            'contact_name' => 'جهاد أحمد سلامة البطران',
            'contact_relation' => 'الأم',
            'contact_phone' => '0592171358',
        ]);
        $sameh = Orphan::factory()->for($individual, 'family')->create([
            'full_name' => 'سامح محمد محمود البطران',
            'national_id' => '999999999',
        ]);
        $individualPayload = [
            'type' => OrphanFamily::TYPE_ORPHAN,
            'contact_name' => 'جهاد أحمد سلامة البطران',
            'contact_relation' => 'الأم',
            'contact_phone' => '0592171358',
            'father_full_name' => 'محمد محمود البطران',
            'father_death_date' => '2024-02-10',
            'father_death_cause' => 'استشهد في قصف',
            'orphans' => [[
                'id' => $sameh->id,
                'full_name' => 'سامح محمد محمود البطران',
                'birth_date' => '2015-06-01',
                'national_id' => '423456789',
                'education_stage' => 'primary',
                'health_status' => 'healthy',
            ]],
        ];

        $this->actingAs($admin)
            ->put(route('dashboard.orphans.update', $individual), $individualPayload)
            ->assertRedirect(route('dashboard.orphans.show', $individual));

        $this->assertSame('423456789', $sameh->refresh()->national_id);
        $this->assertSame('423456789', $widow->orphans()->sole()->national_id);

        $this->actingAs($admin)->post(route('dashboard.orphans.store'), [
            ...$individualPayload,
            'orphans' => [[
                'full_name' => 'شخص آخر',
                'birth_date' => '2016-01-01',
                'national_id' => '423456789',
                'education_stage' => 'primary',
                'health_status' => 'healthy',
            ]],
        ])->assertSessionHasErrors([
            'orphans.0.national_id' => __('orphans.national_id_already_registered', ['id' => '423456789']),
        ]);

        $this->actingAs($admin)->post(route('dashboard.orphans.store'), [
            'type' => OrphanFamily::TYPE_WIDOW_FAMILY,
            'father_full_name' => 'أب آخر',
            'father_death_date' => '2024-02-10',
            'father_death_cause' => 'استشهد في قصف',
            'mother_full_name' => 'أم أخرى',
            'mother_national_id' => '400000014',
            'mother_birth_date' => '1990-01-01',
            'mother_residence_area' => 'nuseirat_camp',
            'mother_neighborhood' => 'بلوك 6',
            'mother_nearest_landmark' => 'مدرسة العودة',
            'mother_birth_country' => 'فلسطين',
            'mother_birth_place' => 'غزة',
            'mother_nationality' => 'فلسطينية',
            'mother_phone' => '0598123000',
            'orphans' => [[
                'full_name' => 'سامح محمد محمود البطران',
                'birth_date' => '2015-06-01',
                'national_id' => '423456789',
                'education_stage' => 'primary',
                'health_status' => 'healthy',
            ]],
        ])->assertSessionHasErrors([
            'orphans.0.national_id' => __('orphans.national_id_already_registered', ['id' => '423456789']),
        ]);

        $this->assertSame(2, OrphanFamily::count());
    }

    public function test_saving_a_widow_file_exchanges_a_swapped_mother_id_with_the_other_file(): void
    {
        $admin = User::factory()->create();
        $ahlam = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'أحلام محمود خليل شعبان',
            'mother_national_id' => '801414590',
        ]);
        $waela = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'وائلة رمضان مرزوق أبو معمر',
            'mother_national_id' => '801850454',
        ]);
        $ahlamChild = Orphan::factory()->for($ahlam, 'family')->create(['national_id' => '400000006']);
        Orphan::factory()->for($waela, 'family')->create(['national_id' => '400000022']);
        $sponsorship = Sponsorship::factory()->forMother($ahlam)->create();

        $this->actingAs($admin)
            ->put(route('dashboard.orphans.update', $ahlam), $this->widowUpdatePayload($ahlam, $ahlamChild, '801850454'))
            ->assertRedirect(route('dashboard.orphans.show', $ahlam))
            ->assertSessionHas('status', 'تم الحفظ وتبديل رقم الهوية مع ملف وائلة رمضان مرزوق أبو معمر.');

        $this->assertSame('801850454', $ahlam->refresh()->mother_national_id);
        $this->assertSame('801414590', $waela->refresh()->mother_national_id);
        $this->assertTrue($sponsorship->refresh()->isActive());

        $this->actingAs($admin)
            ->put(route('dashboard.orphans.update', $ahlam), $this->widowUpdatePayload($ahlam, $ahlamChild, '400000022'))
            ->assertSessionHasErrors('mother_national_id');

        $this->assertSame('801850454', $ahlam->refresh()->mother_national_id);
        $this->assertSame('801414590', $waela->refresh()->mother_national_id);
    }

    public function test_admin_adds_a_file_manually_then_edits_its_orphans(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('dashboard.orphans.create'))->assertOk();

        $this->actingAs($admin)->post(route('dashboard.orphans.store'), [
            'type' => OrphanFamily::TYPE_ORPHAN,
            'contact_name' => 'عبد الله سالم أبو عيد',
            'contact_relation' => 'العم',
            'contact_phone' => '0599123456',
            'father_full_name' => 'محمد سالم خليل أبو عيد',
            'father_death_date' => '2024-02-10',
            'father_death_cause' => 'استشهد في قصف',
            'orphans' => [
                ['full_name' => 'أحمد محمد سالم أبو عيد', 'birth_date' => '2015-06-01', 'national_id' => '400000089', 'education_stage' => 'primary', 'health_status' => 'healthy'],
                ['full_name' => 'سلمى محمد سالم أبو عيد', 'birth_date' => '2017-03-20', 'national_id' => '423456789', 'education_stage' => 'primary', 'health_status' => 'healthy'],
            ],
        ])->assertSessionHasNoErrors();

        $family = OrphanFamily::sole();
        $this->assertSame(OrphanFamily::REVIEW_PENDING, $family->review_status);
        $this->assertSame(OrphanFamily::SOURCE_DASHBOARD, $family->source);
        $this->get(route('sponsorship'))->assertDontSee('سلمى');
        [$ahmad, $salma] = $family->orphans()->get()->all();

        $this->actingAs($admin)->get(route('dashboard.orphans.edit', $family))->assertOk()->assertSee('سلمى محمد سالم أبو عيد');

        $this->actingAs($admin)->put(route('dashboard.orphans.update', $family), [
            'type' => OrphanFamily::TYPE_ORPHAN,
            'contact_name' => 'عبد الله سالم أبو عيد',
            'contact_relation' => 'العم',
            'contact_phone' => '0599123456',
            'father_full_name' => 'محمد سالم خليل أبو عيد',
            'father_death_date' => '2024-02-10',
            'father_death_cause' => 'استشهد في قصف',
            'orphans' => [
                ['id' => $ahmad->id, 'full_name' => 'أحمد محمد سالم أبو عيد', 'birth_date' => '2015-06-01', 'national_id' => '400000089', 'education_stage' => 'preparatory', 'health_status' => 'healthy'],
                ['full_name' => 'عمر محمد سالم أبو عيد', 'birth_date' => '2019-01-05', 'national_id' => '434567890', 'education_stage' => 'under_school_age', 'health_status' => 'healthy'],
            ],
            'documents' => ['mother_id' => UploadedFile::fake()->image('mother-id.jpg')],
        ])->assertRedirect(route('dashboard.orphans.show', $family));

        $this->assertSame('preparatory', $ahmad->refresh()->education_stage);
        $this->assertModelMissing($salma);
        $this->assertSame(['أحمد محمد سالم أبو عيد', 'عمر محمد سالم أبو عيد'], $family->orphans()->pluck('full_name')->all());
        Storage::disk('local')->assertExists($family->refresh()->documents['mother_id']);

        $this->actingAs($admin)->delete(route('dashboard.orphans.destroy', $family));

        $this->assertModelMissing($family);
        Storage::disk('local')->assertMissing('orphan-documents/'.$family->id);
    }

    public function test_sponsorship_cannot_be_recorded_before_the_file_is_approved(): void
    {
        $admin = User::factory()->create();
        $sponsor = Sponsor::factory()->create();
        $family = OrphanFamily::factory()->widowFamily()->create();
        Orphan::factory()->for($family, 'family')->create();

        $this->actingAs($admin)->get(route('dashboard.orphans.show', $family))
            ->assertSee(__('orphans.sponsorship_needs_approval'))
            ->assertDontSee('name="sponsor_id"', false);

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $family), [
            'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
            'sponsor_id' => $sponsor->id,
            'currency' => 'USD',
            'started_at' => '2026-10-01',
            'mother_amount' => 150,
        ])->assertSessionHasErrors('sponsorship');

        $this->assertTrue($family->refresh()->isAvailable());
        $this->assertDatabaseEmpty('sponsorships');
    }

    public function test_editors_see_sponsorships_but_only_administrators_record_them(): void
    {
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $sponsorship = Sponsorship::factory()->create(['monthly_amount' => 75]);
        $family = $sponsorship->family;
        $family->update(['review_status' => OrphanFamily::REVIEW_APPROVED]);

        $this->actingAs($editor)->get(route('dashboard.orphans.show', $family))
            ->assertOk()
            ->assertSee($sponsorship->sponsor->name)
            ->assertSee('$75.00')
            ->assertSee(__('sponsors.managed_by_admins'))
            ->assertDontSee('name="sponsor_id"', false)
            ->assertDontSee(route('dashboard.sponsors.show', $sponsorship->sponsor));

        $this->actingAs($editor)->patch(route('dashboard.orphans.sponsorship', $family), [
            'orphans' => [$sponsorship->orphan_id => ['sponsorship_status' => OrphanFamily::SPONSORSHIP_AVAILABLE]],
        ])->assertForbidden();

        $this->assertTrue($sponsorship->refresh()->isActive());
    }

    public function test_a_widow_case_is_sponsored_with_one_total_instead_of_a_per_person_split(): void
    {
        $admin = User::factory()->create();
        $sponsor = Sponsor::factory()->create(['name' => 'خالد الحارثي']);
        $family = OrphanFamily::factory()->approved()->widowFamily()->create();
        [$ahmad, $salma] = Orphan::factory()->for($family, 'family')->count(2)->create()->all();
        $terms = ['sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED, 'sponsor_id' => $sponsor->id, 'currency' => 'ILS', 'started_at' => '2026-10-01'];

        $this->actingAs($admin)->get(route('dashboard.orphans.show', $family))
            ->assertSee('name="sponsorship_amount"', false)
            ->assertDontSee('name="mother_amount"', false);

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $family), ['sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED])
            ->assertSessionHasErrors(['sponsor_id', 'currency', 'started_at', 'sponsorship_amount']);
        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $family), [...$terms, 'sponsor_id' => 9999, 'sponsorship_amount' => 450])
            ->assertSessionHasErrors('sponsor_id');
        $this->assertTrue($family->refresh()->isAvailable());

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $family), [
            ...$terms,
            'sponsorship_amount' => 450,
        ])->assertRedirect(route('dashboard.orphans.show', $family));

        $this->assertSame(OrphanFamily::SPONSORSHIP_SPONSORED, $family->refresh()->sponsorship_status);
        $this->assertSame('450.00', $family->sponsorship_amount);
        $this->assertSame(['family' => '450.00'], $family->activeSponsorships()->pluck('monthly_amount', 'beneficiary_type')->all());
        $this->assertTrue($ahmad->refresh()->isAvailable());
        $this->assertTrue($salma->refresh()->isAvailable());

        $this->actingAs($admin)->get(route('dashboard.orphans.print', $family))
            ->assertOk()
            ->assertSee('450.00')
            ->assertDontSee(__('sponsors.column.beneficiary'));

        $this->get(route('sponsorship'))
            ->assertOk()
            ->assertSee(__('sponsorship.status.sponsored'))
            ->assertDontSee('خالد الحارثي')
            ->assertDontSee('450.00');

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $family), [
            ...$terms,
            'sponsorship_status' => OrphanFamily::SPONSORSHIP_AVAILABLE,
        ]);

        $this->assertTrue($family->refresh()->isAvailable());
        $this->assertNull($family->sponsorship_amount);
        $this->assertSame(0, $family->activeSponsorships()->count());
        $this->assertSame(1, $family->sponsorships()->whereNotNull('ended_at')->count());
    }

    public function test_sole_survivor_pdf_has_its_own_heading_and_limited_mother_details(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $family = OrphanFamily::factory()->create([
            'type' => OrphanFamily::TYPE_SOLE_SURVIVOR,
            'review_status' => OrphanFamily::REVIEW_APPROVED,
            'mother_full_name' => 'سارة أحمد حسن النجار',
            'mother_national_id' => '401234567',
            'mother_birth_date' => '1990-04-12',
            'mother_death_date' => '2024-03-10',
            'mother_death_cause' => 'استشهدت في قصف',
            'guardian_full_name' => 'خالد أحمد النجار',
        ]);
        Orphan::factory()->for($family, 'family')->create([
            'full_name' => 'نور محمد سالم أبو عيد',
            'birth_place' => 'غزة',
            'residence_area' => 'nuseirat_camp',
        ]);

        $this->actingAs($admin)->get(route('dashboard.orphans.show', $family))
            ->assertOk()
            ->assertSeeInOrder([
                __('orphans.section.orphans'),
                __('orphans.section.guardian'),
                __('orphans.section.father'),
                __('orphans.section.deceased_mother'),
            ])
            ->assertSee('خالد أحمد النجار')
            ->assertSee('غزة')
            ->assertSee(__('orphans.area.nuseirat_camp'))
            ->assertDontSee(__('orphans.section.contact'));

        $this->actingAs($admin)->get(route('dashboard.orphans.print', $family))
            ->assertOk()
            ->assertSee(__('sponsors.report.form_heading_sole_survivor'))
            ->assertDontSee(__('sponsors.report.form_heading'))
            ->assertSee('سارة أحمد حسن النجار')
            ->assertSee('2024-03-10')
            ->assertSee('استشهدت في قصف')
            ->assertDontSee('401234567')
            ->assertDontSee(__('orphans.field.guardian_nearest_landmark'))
            ->assertDontSee(__('orphans.field.guardian_nationality'))
            ->assertDontSee(__('orphans.field.guardian_birth_country'))
            ->assertDontSee(__('orphans.field.guardian_birth_place'))
            ->assertDontSee(__('sponsors.report.footer'))
            ->assertDontSee('تقرير صادر من النظام')
            ->assertDontSee(__('sponsors.report.association_name'))
            ->assertSee('/brand/bader-seal.png', false)
            ->assertSee('size: A4 portrait', false)
            ->assertSee('table.data { margin-top: 1mm; }', false);
    }

    public function test_widow_and_orphan_reports_print_all_sections_in_portrait(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $widow = OrphanFamily::factory()->approved()->widowFamily()->create([
            'mother_full_name' => 'ليلى أحمد سعيد النجار',
            'father_full_name' => 'خالد محمد أبو الحسن',
        ]);
        Orphan::factory()->for($widow, 'family')->count(2)->create();

        $orphan = OrphanFamily::factory()->approved()->create([
            'type' => OrphanFamily::TYPE_ORPHAN,
            'contact_name' => 'عبد الله سالم أبو عيد',
            'contact_relation' => 'العم',
            'contact_phone' => '0599123456',
        ]);
        Orphan::factory()->for($orphan, 'family')->create(['full_name' => 'نور محمد سالم أبو عيد']);

        foreach ([$widow, $orphan] as $family) {
            $this->actingAs($admin)->get(route('dashboard.orphans.print', $family))->assertOk();
        }

        $this->actingAs($admin)->get(route('dashboard.orphans.print', $widow))
            ->assertSee(__('orphans.section.mother'))
            ->assertSee(__('orphans.section.father'))
            ->assertSee(__('orphans.section.orphans'))
            ->assertSee('خالد محمد أبو الحسن')
            ->assertDontSee(__('orphans.field.mother_neighborhood'))
            ->assertDontSee(__('orphans.field.mother_nearest_landmark'))
            ->assertDontSee(__('orphans.field.mother_nationality'));

        $this->actingAs($admin)->get(route('dashboard.orphans.print', $orphan))
            ->assertSee(__('orphans.section.guardian'))
            ->assertSee('عبد الله سالم أبو عيد');
    }

    public function test_an_existing_per_person_split_still_prints_as_one_total(): void
    {
        $admin = User::factory()->create();
        $family = OrphanFamily::factory()->approved()->widowFamily()->create();
        $orphan = Orphan::factory()->for($family, 'family')->create();
        Sponsorship::factory()->forMother($family)->create(['monthly_amount' => 300, 'currency' => 'ILS']);
        Sponsorship::factory()->for($orphan)->create([
            'orphan_family_id' => $family->id,
            'monthly_amount' => 150,
            'currency' => 'ILS',
        ]);

        $this->actingAs($admin)->get(route('dashboard.orphans.print', $family))
            ->assertOk()
            ->assertSee('450.00')
            ->assertDontSee('300.00')
            ->assertDontSee('150.00')
            ->assertDontSee(__('sponsors.column.beneficiary'));
    }

    public function test_prepaid_sponsorship_requires_an_end_date_and_the_report_says_it_was_paid_ahead(): void
    {
        $admin = User::factory()->create();
        $sponsor = Sponsor::factory()->create();
        $family = OrphanFamily::factory()->approved()->widowFamily()->create();
        Orphan::factory()->for($family, 'family')->create();
        $terms = [
            'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
            'sponsor_id' => $sponsor->id,
            'currency' => 'ILS',
            'started_at' => '2026-01-01',
            'renewal_type' => Sponsorship::RENEWAL_PREPAID,
            'sponsorship_amount' => 600,
        ];

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $family), $terms)
            ->assertSessionHasErrors('planned_ended_at');

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $family), [
            ...$terms,
            'planned_ended_at' => '2026-12-31',
        ])->assertRedirect(route('dashboard.orphans.show', $family));

        $sponsorship = Sponsorship::active()->sole();
        $this->assertTrue($sponsorship->isPrepaid());
        $this->assertSame('2026-01-01', $sponsorship->started_at->toDateString());
        $this->assertSame('2026-12-31', $sponsorship->planned_ended_at->toDateString());

        $period = __('sponsors.prepaid_period', ['from' => '2026-01-01', 'until' => '2026-12-31']);

        $this->actingAs($admin)->get(route('dashboard.orphans.print', $family))
            ->assertOk()
            ->assertSee(__('sponsors.renewal.prepaid'))
            ->assertSee($period);

        $this->actingAs($admin)->get(route('dashboard.orphans.finance', $family))
            ->assertOk()
            ->assertSee($period);
    }

    public function test_start_date_can_be_changed_for_orphan_and_widow_sponsorships(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $sponsor = Sponsor::factory()->create();

        $orphanFamily = OrphanFamily::factory()->approved()->create(['type' => OrphanFamily::TYPE_ORPHAN]);
        $orphan = Orphan::factory()->for($orphanFamily, 'family')->create();

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $orphanFamily), [
            'orphans' => [$orphan->id => [
                'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
                'sponsor_id' => $sponsor->id,
                'monthly_amount' => 75,
                'currency' => 'OMR',
                'started_at' => '2026-01-10',
                'renewal_type' => Sponsorship::RENEWAL_RECURRING,
            ]],
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $orphanFamily), [
            'orphans' => [$orphan->id => [
                'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
                'sponsor_id' => $sponsor->id,
                'monthly_amount' => 75,
                'currency' => 'OMR',
                'started_at' => '2026-02-15',
                'renewal_type' => Sponsorship::RENEWAL_RECURRING,
            ]],
        ])->assertSessionHasNoErrors();

        $activeOrphanSponsorship = Sponsorship::where('orphan_id', $orphan->id)->active()->sole();
        $this->assertSame('2026-02-15', $activeOrphanSponsorship->started_at->toDateString());
        $this->actingAs($admin)->get(route('dashboard.orphans.print', $orphanFamily))
            ->assertOk()
            ->assertSee('2026-02-15');

        $widowFamily = OrphanFamily::factory()->approved()->widowFamily()->create();
        Orphan::factory()->for($widowFamily, 'family')->create();

        $widowTerms = [
            'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
            'sponsor_id' => $sponsor->id,
            'currency' => 'OMR',
            'started_at' => '2026-03-01',
            'renewal_type' => Sponsorship::RENEWAL_RECURRING,
            'sponsorship_amount' => 300,
        ];

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $widowFamily), $widowTerms)
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $widowFamily), [
            ...$widowTerms,
            'started_at' => '2026-04-20',
        ])->assertSessionHasNoErrors();

        $activeWidowSponsorship = Sponsorship::where('orphan_family_id', $widowFamily->id)
            ->where('beneficiary_type', Sponsorship::BENEFICIARY_FAMILY)
            ->active()
            ->sole();
        $this->assertSame('2026-04-20', $activeWidowSponsorship->started_at->toDateString());
        $this->actingAs($admin)->get(route('dashboard.orphans.print', $widowFamily))
            ->assertOk()
            ->assertSee('2026-04-20');
    }

    public function test_changing_the_amount_keeps_the_earlier_sponsorship_as_history(): void
    {
        $admin = User::factory()->create();
        $sponsorship = Sponsorship::factory()->create(['monthly_amount' => 50, 'started_at' => '2026-01-01']);
        $family = $sponsorship->family;
        $family->update(['review_status' => OrphanFamily::REVIEW_APPROVED]);
        $row = ['sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED, 'sponsor_id' => $sponsorship->sponsor_id, 'currency' => 'USD'];

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $family), [
            'orphans' => [$sponsorship->orphan_id => [...$row, 'monthly_amount' => 50, 'started_at' => '2026-01-01']],
        ]);
        $this->assertSame(1, Sponsorship::count());

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $family), [
            'orphans' => [$sponsorship->orphan_id => [...$row, 'monthly_amount' => 80, 'started_at' => '2026-07-01']],
        ])->assertSessionHasNoErrors();

        $sponsorship->refresh();
        $this->assertSame('2026-06-30', $sponsorship->ended_at->toDateString());
        $this->assertSame($admin->id, $sponsorship->ended_by);
        $this->assertSame('80.00', Sponsorship::active()->sole()->monthly_amount);
    }

    public function test_orphan_files_are_sponsored_child_by_child_within_the_same_file_only(): void
    {
        $admin = User::factory()->create();
        $sponsor = Sponsor::factory()->create();
        $family = OrphanFamily::factory()->approved()->create();
        [$ahmad, $salma] = Orphan::factory()->for($family, 'family')->count(2)->create()->all();
        $otherOrphan = Orphan::factory()->create();
        $row = ['sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED, 'sponsor_id' => $sponsor->id, 'monthly_amount' => 50, 'currency' => 'SAR', 'started_at' => '2026-10-01'];

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $family), [
            'orphans' => [$ahmad->id => ['sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED]],
        ])->assertSessionHasErrors(["orphans.{$ahmad->id}.sponsor_id", "orphans.{$ahmad->id}.monthly_amount"]);

        $this->actingAs($admin)->patch(route('dashboard.orphans.sponsorship', $family), [
            'orphans' => [
                $ahmad->id => $row,
                $salma->id => ['sponsorship_status' => OrphanFamily::SPONSORSHIP_AVAILABLE],
                $otherOrphan->id => $row,
            ],
        ])->assertRedirect(route('dashboard.orphans.show', $family));

        $this->assertSame('SAR', $ahmad->activeSponsorship()->value('currency'));
        $this->assertFalse($ahmad->refresh()->isAvailable());
        $this->assertTrue($salma->refresh()->isAvailable());
        $this->assertTrue($otherOrphan->refresh()->isAvailable());
        $this->assertSame(1, Sponsorship::count());
        $this->assertSame(OrphanFamily::STATUS_PARTIALLY_SPONSORED, $family->refresh()->currentStatus());
    }

    public function test_a_file_sponsorship_copies_the_same_terms_onto_every_child(): void
    {
        $admin = User::factory()->create();
        $sponsor = Sponsor::factory()->create();
        $family = OrphanFamily::factory()->approved()->create();
        [$ahmad, $salma] = Orphan::factory()->for($family, 'family')->count(2)->create()->all();
        $other = Orphan::factory()->create();
        $terms = [
            'sponsorship_scope' => 'file',
            'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
            'sponsor_id' => $sponsor->id,
            'monthly_amount' => 50,
            'currency' => 'SAR',
            'started_at' => '2026-10-01',
            'renewal_type' => Sponsorship::RENEWAL_PREPAID,
            'planned_ended_at' => '2026-12-31',
        ];

        $this->actingAs($admin)->get(route('dashboard.orphans.show', $family))
            ->assertOk()
            ->assertSee(__('orphans.sponsorship_scope_each'))
            ->assertSee(__('orphans.sponsorship_scope_file'))
            ->assertSee(__('orphans.file_sponsorship_hint'));

        $this->actingAs($admin)
            ->patch(route('dashboard.orphans.sponsorship', $family), [
                'sponsorship_scope' => 'file',
                'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
            ])
            ->assertSessionHasErrors(['sponsor_id', 'monthly_amount']);

        $this->actingAs($admin)
            ->patch(route('dashboard.orphans.sponsorship', $family), $terms)
            ->assertRedirect(route('dashboard.orphans.show', $family));

        $ahmadSponsorship = $ahmad->activeSponsorship()->first();
        $salmaSponsorship = $salma->activeSponsorship()->first();

        $this->assertSame('50.00', $ahmadSponsorship->monthly_amount);
        $this->assertSame('50.00', $salmaSponsorship->monthly_amount);
        $this->assertSame($sponsor->id, $ahmadSponsorship->sponsor_id);
        $this->assertSame($sponsor->id, $salmaSponsorship->sponsor_id);
        $this->assertSame('2026-10-01', $ahmadSponsorship->started_at->toDateString());
        $this->assertSame('2026-12-31', $ahmadSponsorship->planned_ended_at->toDateString());
        $this->assertSame(Sponsorship::RENEWAL_PREPAID, $salmaSponsorship->renewal_type);
        $this->assertTrue($other->refresh()->isAvailable());
        $this->assertSame(2, Sponsorship::query()->active()->count());

        $period = __('sponsors.prepaid_period', ['from' => '2026-10-01', 'until' => '2026-12-31']);
        $this->actingAs($admin)->get(route('dashboard.orphans.finance', $family))
            ->assertOk()
            ->assertSee($period);

        $this->actingAs($admin)
            ->patch(route('dashboard.orphans.sponsorship', $family), [
                'sponsorship_scope' => 'each',
                'orphans' => [
                    $ahmad->id => $terms,
                    $salma->id => ['sponsorship_status' => OrphanFamily::SPONSORSHIP_AVAILABLE],
                ],
            ])
            ->assertRedirect(route('dashboard.orphans.show', $family));

        $this->assertFalse($ahmad->refresh()->isAvailable());
        $this->assertTrue($salma->refresh()->isAvailable());
    }

    public function test_sponsorship_history_cannot_be_deleted_with_its_file_or_child(): void
    {
        $admin = User::factory()->create();
        $sponsorship = Sponsorship::factory()->ended()->create();
        $family = $sponsorship->family;
        $fileInput = [
            'type' => OrphanFamily::TYPE_ORPHAN,
            'contact_name' => $family->contact_name,
            'contact_relation' => $family->contact_relation,
            'contact_phone' => $family->contact_phone,
            'father_full_name' => $family->father_full_name,
            'father_death_date' => $family->father_death_date->toDateString(),
            'father_death_cause' => $family->father_death_cause,
            'orphans' => [
                ['full_name' => 'عمر محمد سالم أبو عيد', 'birth_date' => '2019-01-05', 'national_id' => '423456789', 'education_stage' => 'under_school_age', 'health_status' => 'healthy'],
            ],
        ];

        $this->actingAs($admin)->put(route('dashboard.orphans.update', $family), $fileInput)
            ->assertSessionHasErrors('orphans');
        $this->assertModelExists($sponsorship->orphan);

        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $this->actingAs($editor)->delete(route('dashboard.orphans.destroy', $family))
            ->assertSessionHasErrors('sponsorship');
        $this->actingAs($editor)->delete(route('dashboard.orphans.sponsorship.clear', $family))
            ->assertForbidden();
        $this->assertModelExists($family);
        $this->assertModelExists($sponsorship);
    }

    public function test_an_administrator_can_clear_a_sponsorship_or_delete_the_file_with_its_finance_record(): void
    {
        $admin = User::factory()->create();
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $sponsorship = Sponsorship::factory()->create();
        $family = $sponsorship->family;
        $orphan = $sponsorship->orphan;
        $sponsor = $sponsorship->sponsor;
        $family->update([
            'review_status' => OrphanFamily::REVIEW_APPROVED,
            'sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED,
            'sponsorship_amount' => 80,
        ]);
        $orphan->update(['sponsorship_status' => OrphanFamily::SPONSORSHIP_SPONSORED]);
        $disbursement = SponsorshipDisbursement::factory()->create([
            'sponsorship_id' => $sponsorship->id,
            'notes' => 'صرف تجريبي يجب أن يختفي',
        ]);
        $request = SponsorRequest::factory()->create([
            'sponsorship_id' => $sponsorship->id,
            'sponsor_id' => $sponsor->id,
        ]);
        $other = Sponsorship::factory()->create();

        $this->actingAs($admin)->get(route('dashboard.orphans.show', $family))
            ->assertOk()
            ->assertSee(__('orphans.clear_sponsorship'));

        $this->actingAs($superAdmin)
            ->delete(route('dashboard.orphans.sponsorship.clear', $family))
            ->assertRedirect(route('dashboard.orphans.show', $family));

        $family->refresh();
        $this->assertTrue($family->isAvailable());
        $this->assertNull($family->sponsorship_amount);
        $this->assertTrue($orphan->refresh()->isAvailable());
        $this->assertModelMissing($sponsorship);
        $this->assertModelMissing($disbursement);
        $this->assertModelMissing($request);
        $this->assertModelExists($sponsor);
        $this->assertModelExists($other);
        $this->assertSame(OrphanFamily::SPONSORSHIP_AVAILABLE, $family->currentStatus());

        $this->actingAs($admin)->get(route('dashboard.orphans.finance', $family))
            ->assertOk()
            ->assertDontSee('صرف تجريبي يجب أن يختفي');
        $this->actingAs($admin)->get(route('dashboard.sponsors.show', $sponsor))
            ->assertOk()
            ->assertDontSee($orphan->full_name);

        $second = Sponsorship::factory()->create();
        $secondFamily = $second->family;
        SponsorshipDisbursement::factory()->create(['sponsorship_id' => $second->id]);

        $this->actingAs($admin)
            ->delete(route('dashboard.orphans.destroy', $secondFamily))
            ->assertRedirect(route('dashboard.orphans.index', ['status' => $secondFamily->review_status]));

        $this->assertModelMissing($secondFamily);
        $this->assertModelMissing($second);
        $this->assertSame(0, SponsorshipDisbursement::query()->where('sponsorship_id', $second->id)->count());
        $this->assertModelExists($second->sponsor);
    }

    public function test_orphan_list_filters_by_type_area_and_number_of_people(): void
    {
        $admin = User::factory()->create();
        $widow = OrphanFamily::factory()->approved()->widowFamily()->create([
            'father_full_name' => 'والد الأرملة للتصفية',
        ]);
        Orphan::factory()->for($widow, 'family')->count(2)->create();
        $orphan = OrphanFamily::factory()->approved()->create([
            'father_full_name' => 'والد اليتيم للتصفية',
            'contact_name' => 'مقدم طلب اليتيم للتصفية',
        ]);
        Orphan::factory()->for($orphan, 'family')->create();
        $survivor = OrphanFamily::factory()->approved()->create([
            'type' => OrphanFamily::TYPE_SOLE_SURVIVOR,
            'father_full_name' => 'والد الناجي للتصفية',
            'guardian_residence_area' => 'rafah',
        ]);
        Orphan::factory()->for($survivor, 'family')->create(['residence_area' => 'rafah']);

        $child = $orphan->orphans()->first();
        $this->actingAs($admin)
            ->get(route('dashboard.orphans.index', ['status' => 'approved', 'type' => 'orphan']))
            ->assertOk()
            ->assertSee('مقدم طلب اليتيم للتصفية')
            ->assertSee($child->full_name)
            ->assertDontSee('والد اليتيم للتصفية');
        $this->actingAs($admin)
            ->get(route('dashboard.orphans.index', ['status' => 'approved', 'q' => 'مقدم طلب اليتيم']))
            ->assertOk()
            ->assertSee('مقدم طلب اليتيم للتصفية')
            ->assertSee($child->full_name)
            ->assertDontSee($widow->mother_full_name);
        $this->actingAs($admin)
            ->get(route('dashboard.orphans.index', ['status' => 'approved', 'q' => $child->full_name]))
            ->assertOk()
            ->assertSee('مقدم طلب اليتيم للتصفية')
            ->assertSee($child->full_name);
        $this->actingAs($admin)
            ->get(route('dashboard.orphans.show', $orphan))
            ->assertOk()
            ->assertSee($child->full_name);

        $this->actingAs($admin)
            ->get(route('dashboard.orphans.index', ['status' => 'approved', 'type' => 'widow_family']))
            ->assertOk()
            ->assertSee($widow->mother_full_name)
            ->assertDontSee('والد اليتيم للتصفية')
            ->assertDontSee('والد الناجي للتصفية');

        $this->actingAs($admin)
            ->get(route('dashboard.orphans.index', ['status' => 'approved', 'area' => 'rafah']))
            ->assertOk()
            ->assertSee('والد الناجي للتصفية')
            ->assertDontSee($widow->mother_full_name);

        $this->actingAs($admin)
            ->get(route('dashboard.orphans.index', ['status' => 'approved', 'members' => 2]))
            ->assertOk()
            ->assertSee($widow->mother_full_name)
            ->assertDontSee('والد اليتيم للتصفية')
            ->assertDontSee('والد الناجي للتصفية');

        $this->actingAs($admin)
            ->get(route('dashboard.orphans.index', [
                'status' => 'approved',
                'type' => 'widow_family',
                'area' => 'nuseirat_camp',
                'members' => 2,
            ]))
            ->assertOk()
            ->assertSee($widow->mother_full_name)
            ->assertDontSee('والد اليتيم للتصفية');
    }

    /**
     * @return array<string, mixed>
     */
    private function widowUpdatePayload(OrphanFamily $family, Orphan $child, string $motherId): array
    {
        return [
            'type' => OrphanFamily::TYPE_WIDOW_FAMILY,
            'father_full_name' => $family->father_full_name,
            'father_death_date' => $family->father_death_date->toDateString(),
            'father_death_cause' => $family->father_death_cause,
            'mother_full_name' => $family->mother_full_name,
            'mother_national_id' => $motherId,
            'mother_birth_date' => $family->mother_birth_date->toDateString(),
            'mother_residence_area' => $family->mother_residence_area,
            'mother_neighborhood' => $family->mother_neighborhood,
            'mother_nearest_landmark' => $family->mother_nearest_landmark,
            'mother_birth_country' => $family->mother_birth_country,
            'mother_birth_place' => $family->mother_birth_place,
            'mother_nationality' => $family->mother_nationality,
            'mother_phone' => $family->mother_phone,
            'orphans' => [[
                'id' => $child->id,
                'full_name' => $child->full_name,
                'birth_date' => $child->birth_date->toDateString(),
                'national_id' => $child->national_id,
                'education_stage' => $child->education_stage,
                'health_status' => $child->health_status,
            ]],
        ];
    }
}
