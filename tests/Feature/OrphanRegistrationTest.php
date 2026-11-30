<?php

namespace Tests\Feature;

use App\Models\OrphanFamily;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrphanRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_visitor_registers_a_widow_family_that_waits_privately_for_review(): void
    {
        $this->get(route('home'))->assertSee('href="'.route('orphan-registration').'"', false);

        $this->get(route('orphan-registration'))
            ->assertOk()
            ->assertSee('name="documents[mother_id]"', false)
            ->assertSee('name="orphans[0][photo]"', false)
            ->assertSee(__('orphans.field.orphan_photo_hint'))
            ->assertSee(__('orphans.area.nuseirat_camp'));

        $this->post(route('orphan-registration.store'), $this->widowFamilyInput())
            ->assertRedirect(route('orphan-registration'))
            ->assertSessionHas('orphan_registered', true);

        $family = OrphanFamily::sole();
        $this->assertSame(OrphanFamily::REVIEW_PENDING, $family->review_status);
        $this->assertSame(OrphanFamily::SOURCE_WEBSITE, $family->source);
        $this->assertSame('ORP-0001', $family->code);
        $this->assertSame('فاطمة أحمد حسن النجار', $family->mother_full_name);
        $this->assertSame(['أحمد محمد سالم أبو عيد', 'مريم محمد سالم أبو عيد'], $family->orphans()->pluck('full_name')->all());

        $this->assertStringEndsWith('.jpg', $family->documents['mother_id']);
        $this->assertStringEndsWith('.pdf', $family->documents['martyr_certificate']);
        foreach (OrphanFamily::DOCUMENTS as $document) {
            Storage::disk('local')->assertExists($family->documents[$document]);
        }

        $this->withSession(['orphan_registered' => true])
            ->get(route('orphan-registration'))
            ->assertSee(__('orphan_registration.success_title'))
            ->assertDontSee('name="documents[mother_id]"', false)
            ->assertDontSee('فاطمة');

        $this->get(route('sponsorship'))
            ->assertOk()
            ->assertDontSee('فاطمة')
            ->assertDontSee('مريم');
    }

    public function test_a_national_id_cannot_be_registered_again_on_another_file(): void
    {
        $first = $this->widowFamilyInput();
        $first['orphans'][0]['national_id'] = '423456789';
        $first['orphans'][1]['national_id'] = '400000006';

        $this->post(route('orphan-registration.store'), $first)
            ->assertRedirect(route('orphan-registration'));

        $childAgain = [
            ...$this->widowFamilyInput(),
            'type' => OrphanFamily::TYPE_ORPHAN,
            'contact_name' => 'عبد الله سالم أبو عيد',
            'contact_relation' => 'العم',
            'contact_phone' => '0599123456',
            'orphans' => [[
                'full_name' => 'أحمد محمد سالم أبو عيد',
                'birth_date' => '2015-06-01',
                'national_id' => '423456789',
                'education_stage' => 'primary',
                'health_status' => 'healthy',
            ]],
        ];

        $this->post(route('orphan-registration.store'), $childAgain)
            ->assertRedirect(route('orphan-registration'))
            ->assertSessionHasNoErrors();

        $this->post(route('orphan-registration.store'), $childAgain)
            ->assertSessionHasErrors([
                'orphans.0.national_id' => __('orphans.national_id_already_registered', ['id' => '423456789']),
            ]);

        $motherAgain = $this->widowFamilyInput();
        $motherAgain['orphans'] = [[
            'full_name' => 'طفل جديد',
            'birth_date' => '2016-01-01',
            'national_id' => '400000006',
            'education_stage' => 'primary',
            'health_status' => 'healthy',
        ]];

        $this->post(route('orphan-registration.store'), $motherAgain)
            ->assertSessionHasErrors([
                'mother_national_id' => __('orphans.national_id_already_registered', ['id' => '400000063']),
            ]);

        $guardianAgain = [
            ...$this->widowFamilyInput(),
            'type' => OrphanFamily::TYPE_SOLE_SURVIVOR,
            'mother_death_date' => '2024-03-10',
            'mother_death_cause' => 'استشهدت في قصف',
            'guardian_full_name' => 'خالد أحمد النجار',
            'guardian_national_id' => '400000063',
            'guardian_birth_date' => '1985-05-15',
            'guardian_relation' => 'العم',
            'guardian_residence_area' => 'nuseirat_camp',
            'guardian_neighborhood' => 'بلوك 6',
            'guardian_nearest_landmark' => 'مدرسة العودة',
            'guardian_birth_country' => 'فلسطين',
            'guardian_birth_place' => 'دير البلح',
            'guardian_nationality' => 'فلسطينية',
            'guardian_phone' => '0598123000',
            'documents' => [
                ...$this->widowFamilyInput()['documents'],
                'mother_death_certificate' => UploadedFile::fake()->image('mother-death.jpg', 1200, 900),
            ],
            'orphans' => [[
                'full_name' => 'سارة محمد سالم أبو عيد',
                'birth_date' => '2018-09-15',
                'birth_place' => 'غزة',
                'national_id' => '400000022',
                'residence_area' => 'nuseirat_camp',
                'education_stage' => 'kindergarten',
                'health_status' => 'healthy',
            ]],
        ];

        $this->post(route('orphan-registration.store'), $guardianAgain)
            ->assertSessionHasErrors([
                'guardian_national_id' => __('orphans.national_id_already_registered', ['id' => '400000063']),
            ]);

        $repeated = $this->widowFamilyInput();
        $repeated['mother_national_id'] = '400000014';
        $repeated['orphans'][0]['national_id'] = '400000022';
        $repeated['orphans'][1]['national_id'] = '400000022';

        $this->post(route('orphan-registration.store'), $repeated)
            ->assertSessionHasErrors([
                'orphans.1.national_id' => __('orphans.national_id_repeated_in_form', ['id' => '400000022']),
            ]);

        $this->assertSame(2, OrphanFamily::count());
    }

    public function test_registration_is_refused_without_every_document_or_with_a_file_over_one_megabyte(): void
    {
        $input = $this->widowFamilyInput();
        unset($input['documents']['martyr_certificate']);
        $input['documents']['mother_id'] = UploadedFile::fake()->image('id.jpg')->size(1500);

        $this->post(route('orphan-registration.store'), $input)
            ->assertSessionHasErrors(['documents.martyr_certificate', 'documents.mother_id']);

        $this->assertDatabaseCount('orphan_families', 0);
    }

    public function test_mother_details_are_required_only_when_sponsoring_a_widow_with_her_children(): void
    {
        $widowInput = $this->widowFamilyInput();
        unset($widowInput['mother_full_name'], $widowInput['mother_national_id'], $widowInput['mother_residence_area']);

        $this->post(route('orphan-registration.store'), $widowInput)
            ->assertSessionHasErrors(['mother_full_name', 'mother_national_id', 'mother_residence_area']);

        $orphanInput = [
            ...$this->widowFamilyInput(),
            'type' => OrphanFamily::TYPE_ORPHAN,
            'contact_name' => 'عبد الله سالم أبو عيد',
            'contact_relation' => 'العم',
            'contact_phone' => '0599123456',
        ];

        $this->post(route('orphan-registration.store'), $orphanInput)->assertSessionHasNoErrors();

        $family = OrphanFamily::sole();
        $this->assertSame(OrphanFamily::TYPE_ORPHAN, $family->type);
        $this->assertSame('0599123456', $family->contact_phone);
        $this->assertNull($family->mother_full_name);
        $this->assertNull($family->mother_national_id);
    }

    public function test_visitor_registers_a_sole_survivor_with_guardian_and_complete_child_details(): void
    {
        $input = [
            ...$this->widowFamilyInput(),
            'type' => OrphanFamily::TYPE_SOLE_SURVIVOR,
            'mother_death_date' => '2024-03-10',
            'mother_death_cause' => 'استشهدت في قصف',
            'guardian_full_name' => 'خالد أحمد النجار',
            'guardian_national_id' => '405551234',
            'guardian_birth_date' => '1985-05-15',
            'guardian_relation' => 'العم',
            'guardian_residence_area' => 'nuseirat_camp',
            'guardian_neighborhood' => 'بلوك 6',
            'guardian_nearest_landmark' => 'مدرسة العودة',
            'guardian_birth_country' => 'فلسطين',
            'guardian_birth_place' => 'دير البلح',
            'guardian_nationality' => 'فلسطينية',
            'guardian_phone' => '0598123000',
            'documents' => [
                'father_death_certificate' => UploadedFile::fake()->image('death.png', 1200, 900),
                'martyr_certificate' => UploadedFile::fake()->createWithContent('martyr.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"),
                'mother_id' => UploadedFile::fake()->image('mother-id.jpg', 3000, 2000)->size(900),
                'mother_death_certificate' => UploadedFile::fake()->image('mother-death.jpg', 1200, 900),
            ],
            'orphans' => [[
                'full_name' => 'سارة محمد سالم أبو عيد',
                'birth_date' => '2018-09-15',
                'birth_place' => 'غزة',
                'national_id' => '423456789',
                'residence_area' => 'nuseirat_camp',
                'education_stage' => 'kindergarten',
                'health_status' => 'healthy',
            ]],
        ];

        $this->post(route('orphan-registration.store'), [
            ...$input,
            'orphans' => [$input['orphans'][0], $input['orphans'][0]],
        ])->assertSessionHasErrors('orphans');

        $this->post(route('orphan-registration.store'), $input)
            ->assertRedirect(route('orphan-registration'))
            ->assertSessionHasNoErrors();

        $family = OrphanFamily::sole();
        $this->assertSame(OrphanFamily::TYPE_SOLE_SURVIVOR, $family->type);
        $this->assertSame('خالد أحمد النجار', $family->guardian_full_name);
        $this->assertSame('2024-03-10', $family->mother_death_date->toDateString());
        $this->assertSame('غزة', $family->orphans()->sole()->birth_place);
        $this->assertSame('nuseirat_camp', $family->orphans()->sole()->residence_area);
    }

    public function test_resending_the_same_form_on_a_slow_connection_saves_the_family_once(): void
    {
        $this->get(route('orphan-registration'))->assertSee('name="submission_token"', false);

        $token = (string) Str::uuid();

        foreach (range(1, 2) as $attempt) {
            $this->post(route('orphan-registration.store'), [...$this->widowFamilyInput(), 'submission_token' => $token])
                ->assertRedirect(route('orphan-registration'))
                ->assertSessionHas('orphan_registered', true);
        }

        $this->assertDatabaseCount('orphan_families', 1);
        $this->assertDatabaseCount('orphans', 2);
    }

    public function test_bots_that_fill_the_hidden_field_see_success_but_nothing_is_saved(): void
    {
        $this->post(route('orphan-registration.store'), [...$this->widowFamilyInput(), 'website' => 'https://spam.example'])
            ->assertRedirect(route('orphan-registration'))
            ->assertSessionHas('orphan_registered', true);

        $this->assertDatabaseCount('orphan_families', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_busy_shared_network_gets_a_friendly_message_instead_of_an_error_page(): void
    {
        foreach (range(1, 30) as $attempt) {
            $this->post(route('orphan-registration.store'), ['type' => OrphanFamily::TYPE_ORPHAN])
                ->assertSessionDoesntHaveErrors('throttle');
        }

        $this->post(route('orphan-registration.store'), ['type' => OrphanFamily::TYPE_ORPHAN])
            ->assertRedirect(route('orphan-registration'))
            ->assertSessionHasErrors(['throttle' => __('orphan_registration.too_many')]);
    }

    /**
     * @return array<string, mixed>
     */
    private function widowFamilyInput(): array
    {
        return [
            'type' => OrphanFamily::TYPE_WIDOW_FAMILY,
            'mother_full_name' => 'فاطمة أحمد حسن النجار',
            'mother_national_id' => '400000063',
            'mother_birth_date' => '1990-04-12',
            'mother_residence_area' => 'nuseirat_camp',
            'mother_neighborhood' => 'بلوك 5',
            'mother_nearest_landmark' => 'مسجد القسام',
            'mother_birth_country' => 'فلسطين',
            'mother_birth_place' => 'غزة',
            'mother_nationality' => 'فلسطينية',
            'mother_phone' => '0597123456',
            'father_full_name' => 'محمد سالم خليل أبو عيد',
            'father_death_date' => '2024-02-10',
            'father_death_cause' => 'استشهد في قصف',
            'orphans' => [
                ['full_name' => 'أحمد محمد سالم أبو عيد', 'birth_date' => '2015-06-01', 'national_id' => '412345678', 'education_stage' => 'primary', 'health_status' => 'healthy'],
                ['full_name' => 'مريم محمد سالم أبو عيد', 'birth_date' => '2018-09-15', 'national_id' => '423456789', 'education_stage' => 'kindergarten', 'health_status' => 'chronic_illness', 'health_notes' => 'ربو'],
            ],
            'documents' => [
                'father_death_certificate' => UploadedFile::fake()->image('death.png', 1200, 900),
                'martyr_certificate' => UploadedFile::fake()->createWithContent('martyr.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"),
                'mother_id' => UploadedFile::fake()->image('mother-id.jpg', 3000, 2000)->size(900),
            ],
        ];
    }
}
