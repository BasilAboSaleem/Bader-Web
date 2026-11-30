<?php

namespace Tests\Feature;

use App\Models\BeneficiaryAppeal;
use App\Models\BeneficiaryFamily;
use App\Models\User;
use App\Support\BeneficiaryImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BeneficiaryImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_shows_the_rejection_reason_and_saves_nothing_until_confirmation(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $file = $this->csv([
            ['اسم رب الأسرة', 'رقم الهوية', 'المنطقة'],
            ['سامي يوسف علي حمدان', '400000006', 'رفح'],
            ['', '400111222', 'غزة'],
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertSee(__('beneficiaries.import.missing_name'))
            ->assertSee('سامي يوسف علي حمدان');

        $this->assertDatabaseCount('beneficiary_families', 0);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.confirm'), ['token' => session('beneficiary_import.token')])
            ->assertRedirect(route('dashboard.beneficiaries.index'));

        $family = BeneficiaryFamily::query()->sole();
        $this->assertSame('400000006', $family->national_id);
        $this->assertSame('rafah', $family->area);
        $this->assertNull($family->wife_name);
    }

    public function test_an_existing_national_id_is_linked_without_changing_the_registry(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        BeneficiaryFamily::factory()->create([
            'head_name' => 'خالد أحمد محمد النجار',
            'national_id' => '400000006',
            'area' => 'gaza',
        ]);
        $file = $this->csv([
            ['اسم رب الأسرة', 'رقم الهوية', 'المنطقة'],
            ['اسم مختلف في الكشف', '400000006', 'رفح'],
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertSee('اسم مختلف في الكشف')
            ->assertSee('خالد أحمد محمد النجار')
            ->assertSee('لن يُستبدل السجل');

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.confirm'), ['token' => session('beneficiary_import.token')]);

        $family = BeneficiaryFamily::query()->sole();
        $this->assertSame('خالد أحمد محمد النجار', $family->head_name);
        $this->assertSame('gaza', $family->area);
    }

    public function test_board_members_cannot_import_families(): void
    {
        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);

        $this->actingAs($board)->get(route('dashboard.beneficiaries.import'))->assertForbidden();
    }

    public function test_the_template_can_be_downloaded(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('dashboard.beneficiaries.import.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertNotSame('', BeneficiaryImport::templateBytes());
    }

    public function test_an_appeal_sheet_records_the_appeal_without_changing_an_existing_family(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        BeneficiaryFamily::factory()->create([
            'head_name' => 'خالد أحمد محمد النجار',
            'national_id' => '400000006',
            'area' => 'gaza',
        ]);
        $file = $this->csv([
            ['اسم رب الأسرة', 'رقم الهوية', 'المنطقة', 'تاريخ المناشدة', 'الاحتياج المطلوب', 'حالة الطلب', 'ما تم صرفه', 'تاريخ الصرف'],
            ['اسم مختلف في الكشف', '400000006', 'رفح', '2026-11-01', 'خيمة', 'تم الصرف', 'خيمة عائلية', '2026-11-20'],
            ['سامي يوسف علي حمدان', '400000014', 'رفح', '2026-11-02', 'طرد غذائي', 'قيد الانتظار', '', ''],
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertSee(__('beneficiaries.appeal.will_record', [
                'need' => __('beneficiaries.appeal.need.tent'),
                'status' => __('beneficiaries.appeal.status.disbursed'),
            ]))
            ->assertSee(__('beneficiaries.appeal.need.food_parcel'));

        $this->assertDatabaseCount('beneficiary_appeals', 0);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.confirm'), ['token' => session('beneficiary_import.token')])
            ->assertRedirect(route('dashboard.beneficiaries.index'));

        $existing = BeneficiaryFamily::query()->where('national_id', '400000006')->firstOrFail();
        $this->assertSame('خالد أحمد محمد النجار', $existing->head_name);
        $this->assertSame('gaza', $existing->area);
        $this->assertSame('خيمة عائلية', $existing->benefits()->firstOrFail()->disbursement);

        $created = BeneficiaryFamily::query()->where('national_id', '400000014')->firstOrFail();
        $this->assertSame('rafah', $created->area);
        $this->assertSame(BeneficiaryAppeal::STATUS_WAITING, $created->appeals()->firstOrFail()->status);
    }

    public function test_a_disbursed_appeal_row_without_its_date_is_rejected_before_save(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $file = $this->csv([
            ['اسم رب الأسرة', 'رقم الهوية', 'تاريخ المناشدة', 'الاحتياج المطلوب', 'حالة الطلب', 'ما تم صرفه'],
            ['سامي يوسف علي حمدان', '400000006', '2026-11-01', 'خيمة', 'تم الصرف', 'خيمة'],
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertSee(__('beneficiaries.appeal.missing_disbursed_on'));

        $this->assertDatabaseCount('beneficiary_families', 0);
        $this->assertDatabaseCount('beneficiary_appeals', 0);
    }

    public function test_unknown_or_prefixed_residence_does_not_reject_the_family(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $file = $this->csv([
            ['اسم رب الأسرة', 'رقم الهوية', 'المنطقة', 'مكان الإقامة الأصلي', 'نوع الأسرة', 'نوع النزوح'],
            ['سامي يوسف علي حمدان', '400000006', 'منطقة دير البلح', 'المحافظة الوسطى', '-', '-'],
            ['ليلى أحمد حسن النجار', '400000014', 'منطقة رفح', 'محافظة رفح', 'أسرة متزوجة', 'ايواء'],
            ['منى سعيد عمر القدوة', '400000022', '-', '', 'أسرة أرملة', 'مقيم'],
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertDontSee(__('beneficiaries.import.unknown_area'))
            ->assertDontSee(__('beneficiaries.import.unknown_origin'))
            ->assertSee(__('beneficiaries.import.ready', ['count' => 3]))
            ->assertSee(__('beneficiaries.import.rejected', ['count' => 0]));

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.confirm'), ['token' => session('beneficiary_import.token')]);

        $deir = BeneficiaryFamily::query()->where('national_id', '400000006')->firstOrFail();
        $this->assertSame('deir_al_balah', $deir->area);
        $this->assertSame('deir_al_balah', $deir->original_residence);
        $this->assertNull($deir->family_type);
        $this->assertNull($deir->displacement_type);

        $rafah = BeneficiaryFamily::query()->where('national_id', '400000014')->firstOrFail();
        $this->assertSame('rafah', $rafah->area);
        $this->assertSame('rafah', $rafah->original_residence);

        $blank = BeneficiaryFamily::query()->where('national_id', '400000022')->firstOrFail();
        $this->assertNull($blank->area);
        $this->assertNull($blank->original_residence);
    }

    public function test_a_locality_name_is_stored_without_changing_a_governorate_name(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $file = $this->csv([
            ['اسم رب الأسرة', 'رقم الهوية', 'المنطقة', 'مكان الإقامة الأصلي'],
            ['أحمد محمد سالم أبو عيد', '400000014', 'النصيرات', 'مخيم دير البلح'],
            ['سامي يوسف علي حمدان', '400000006', 'الوسطى', 'رفح'],
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.preview'), ['file' => $file])
            ->assertOk();
        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.confirm'), ['token' => session('beneficiary_import.token')]);

        $nuseirat = BeneficiaryFamily::query()->where('national_id', '400000014')->firstOrFail();
        $this->assertSame('nuseirat', $nuseirat->area);
        $this->assertSame('deir_al_balah_camp', $nuseirat->original_residence);

        $middle = BeneficiaryFamily::query()->where('national_id', '400000006')->firstOrFail();
        $this->assertSame('deir_al_balah', $middle->area);
        $this->assertSame('rafah', $middle->original_residence);
    }

    public function test_an_invalid_family_size_is_stored_empty(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $file = $this->csv([
            ['اسم رب الأسرة', 'رقم الهوية', 'حجم الأسرة'],
            ['سامي يوسف علي حمدان', '400000006', '-'],
            ['ليلى أحمد حسن النجار', '400000014', '6'],
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertDontSee(__('beneficiaries.import.invalid_size'))
            ->assertSee(__('beneficiaries.import.ready', ['count' => 2]))
            ->assertSee(__('beneficiaries.import.rejected', ['count' => 0]));

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.confirm'), ['token' => session('beneficiary_import.token')]);

        $this->assertNull(BeneficiaryFamily::query()->where('national_id', '400000006')->firstOrFail()->family_size);
        $this->assertSame(6, BeneficiaryFamily::query()->where('national_id', '400000014')->firstOrFail()->family_size);
    }

    public function test_a_wife_id_matching_the_head_is_saved(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $file = $this->csv([
            ['اسم رب الأسرة', 'رقم الهوية', 'اسم الزوجة', 'رقم هوية الزوجة'],
            ['سامي يوسف علي حمدان', '400000006', 'سامي يوسف علي حمدان', '400000006'],
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertDontSee(__('beneficiaries.import.same_id'))
            ->assertSee(__('beneficiaries.import.ready', ['count' => 1]))
            ->assertSee(__('beneficiaries.import.rejected', ['count' => 0]));

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.confirm'), ['token' => session('beneficiary_import.token')]);

        $family = BeneficiaryFamily::query()->sole();
        $this->assertSame('400000006', $family->national_id);
        $this->assertSame('400000006', $family->wife_national_id);
    }

    public function test_a_row_with_an_invalid_palestinian_id_is_rejected_before_save(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $file = $this->csv([
            ['اسم رب الأسرة', 'رقم الهوية'],
            ['سامي يوسف علي حمدان', '412345678'],
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertSee(__('palestinian_id.invalid'));

        $this->assertDatabaseCount('beneficiary_families', 0);
    }

    public function test_a_rejected_row_with_a_name_and_id_can_be_exempted_and_saved_with_the_rest(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $file = $this->csv([
            ['اسم رب الأسرة', 'رقم الهوية', 'نوع الأسرة'],
            ['سامي يوسف علي حمدان', '400000006', 'أسرة متزوجة'],
            ['ليلى أحمد حسن النجار', '412345678', 'نوع غير معروف'],
            ['', '400000014', 'أسرة متزوجة'],
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertSee(__('beneficiaries.import.accept'))
            ->assertSee(__('palestinian_id.invalid'))
            ->assertSee(__('beneficiaries.import.missing_name'));

        $preview = session('beneficiary_import');
        $invalid = collect($preview['reject'])->firstWhere('national_id', '412345678');
        $missing = collect($preview['reject'])->firstWhere('name', '—');
        $this->assertTrue($invalid['can_accept']);
        $this->assertFalse($missing['can_accept']);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiaries.import.confirm'), [
                'token' => $preview['token'],
                'accept_lines' => [$invalid['line'], $missing['line'], 999],
            ])
            ->assertRedirect(route('dashboard.beneficiaries.index'));

        $this->assertDatabaseCount('beneficiary_families', 2);

        $exempted = BeneficiaryFamily::query()->where('national_id', '412345678')->firstOrFail();
        $this->assertSame('ليلى أحمد حسن النجار', $exempted->head_name);
        $this->assertNull($exempted->family_type);
        $this->assertNull(BeneficiaryFamily::query()->where('national_id', '400000014')->first());
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function csv(array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'beneficiaries').'.csv';
        $handle = fopen($path, 'wb');
        fwrite($handle, "\xEF\xBB\xBF");

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        fclose($handle);

        return new UploadedFile($path, 'families.csv', 'text/csv', null, true);
    }
}
