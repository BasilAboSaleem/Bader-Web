<?php

namespace Tests\Feature;

use App\Models\BeneficiaryFamily;
use App\Models\BeneficiaryProject;
use App\Models\User;
use App\Support\SimpleSpreadsheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BeneficiaryProjectsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_create_an_internal_project(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.store'), [
                'name' => 'مشروع سلال رمضان',
                'drive_url' => 'https://drive.google.com/drive/folders/ramadan',
                'note' => 'صور التوزيع',
                'started_on' => '2026-11-01',
            ])
            ->assertRedirect();

        $project = BeneficiaryProject::query()->sole();
        $this->assertSame('مشروع سلال رمضان', $project->name);
        $this->assertSame('https://drive.google.com/drive/folders/ramadan', $project->drive_url);
        $this->assertSame('صور التوزيع', $project->note);
        $this->assertSame('2026-11-01', $project->started_on?->toDateString());
        $this->assertNull($project->ended_on);
        $this->assertNull($project->needs);
    }

    public function test_a_project_can_be_given_one_or_more_appeal_types_and_an_unknown_type_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $existing = BeneficiaryProject::factory()->create(['name' => 'توزيع سابق']);

        $this->actingAs($admin)
            ->put(route('dashboard.beneficiary-projects.update', $existing), [
                'name' => 'توزيع سابق',
                'started_on' => '2026-11-01',
                'needs' => ['tent', 'cash'],
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $existing));

        $existing->refresh();
        $this->assertSame(['tent', 'cash'], $existing->selectedNeeds());
        $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-projects.show', $existing))
            ->assertOk()
            ->assertSee(__('beneficiaries.appeal.need.tent'))
            ->assertSee(__('beneficiaries.appeal.need.cash'));

        $this->actingAs($admin)
            ->from(route('dashboard.beneficiary-projects.edit', $existing))
            ->put(route('dashboard.beneficiary-projects.update', $existing), [
                'name' => 'توزيع سابق',
                'started_on' => '2026-11-01',
                'needs' => ['not-a-need'],
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.edit', $existing))
            ->assertSessionHasErrors('needs.0');

        $this->assertSame(['tent', 'cash'], $existing->refresh()->selectedNeeds());

        $this->actingAs($admin)
            ->put(route('dashboard.beneficiary-projects.update', $existing), [
                'name' => 'توزيع سابق',
                'started_on' => '2026-11-01',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $existing));

        $this->assertNull($existing->refresh()->needs);
    }

    public function test_a_project_requires_a_name_and_the_drive_link_is_optional(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->from(route('dashboard.beneficiary-projects.create'))
            ->post(route('dashboard.beneficiary-projects.store'), [
                'name' => '',
                'drive_url' => 'ليس رابطاً',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.create'))
            ->assertSessionHasErrors(['name', 'drive_url', 'started_on']);

        $this->assertDatabaseCount('beneficiary_projects', 0);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.store'), [
                'name' => 'توزيع الأغطية',
                'started_on' => '2026-11-01',
            ])
            ->assertRedirect();

        $project = BeneficiaryProject::query()->sole();
        $this->assertSame('', $project->drive_url);
        $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-projects.show', $project))
            ->assertOk()
            ->assertDontSee(__('beneficiary_projects.open_drive'));
    }

    public function test_preview_links_only_known_families_and_leaves_unknown_ids_uncreated(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = BeneficiaryProject::factory()->create();
        $head = BeneficiaryFamily::factory()->create([
            'head_name' => 'أحمد يوسف علي حمدان',
            'national_id' => '111111111',
        ]);
        $wife = BeneficiaryFamily::factory()->create([
            'head_name' => 'سامي يوسف علي حمدان',
            'national_id' => '333333333',
            'wife_name' => 'ليلى حسن',
            'wife_national_id' => '222222222',
        ]);
        $linked = BeneficiaryFamily::factory()->create([
            'head_name' => 'خالد أحمد محمد النجار',
            'national_id' => '444444444',
        ]);
        $project->families()->attach($linked->id);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.assign.preview', $project), [
                'national_ids' => "111111111\n222222222\n444444444\n999999999\n١١١١١١١١١",
            ])
            ->assertOk()
            ->assertSee('أحمد يوسف علي حمدان')
            ->assertSee('ليلى حسن')
            ->assertSee('خالد أحمد محمد النجار')
            ->assertSee('999999999')
            ->assertSee(__('beneficiaries.role.wife'));

        $this->assertDatabaseCount('beneficiary_families', 3);
        $this->assertSame(1, $project->families()->count());

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.assign.confirm', $project), [
                'token' => session('beneficiary_project_assign.token'),
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $project->refresh();
        $linkedIds = $project->families()->pluck('beneficiary_families.id')->all();
        $this->assertEqualsCanonicalizing([$head->id, $wife->id, $linked->id], $linkedIds);
        $this->assertDatabaseMissing('beneficiary_families', ['national_id' => '999999999']);
        $this->assertDatabaseCount('beneficiary_families', 3);
    }

    public function test_a_sheet_of_ids_uses_the_national_id_column_and_skips_unknown_rows(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = BeneficiaryProject::factory()->create();
        $family = BeneficiaryFamily::factory()->create(['national_id' => '555555555', 'head_name' => 'منى سعيد']);
        $file = $this->csv([
            ['الاسم', 'رقم الهوية'],
            ['اسم في الكشف', '555555555'],
            ['غير موجود', '888888888'],
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.assign.preview', $project), ['file' => $file])
            ->assertOk()
            ->assertSee('منى سعيد')
            ->assertSee('888888888')
            ->assertDontSee('اسم في الكشف');

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.assign.confirm', $project), [
                'token' => session('beneficiary_project_assign.token'),
            ]);

        $this->assertTrue($project->families()->whereKey($family->id)->exists());
        $this->assertDatabaseCount('beneficiary_families', 1);
    }

    public function test_search_can_link_one_family_and_removing_it_keeps_the_registry_row(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = BeneficiaryProject::factory()->create();
        $family = BeneficiaryFamily::factory()->create([
            'head_name' => 'أحمد يوسف علي حمدان',
            'national_id' => '777777777',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-projects.show', $project))
            ->assertOk()
            ->assertDontSee('إضافة أسرة من السجل')
            ->assertDontSee('أحمد يوسف علي حمدان');

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.families.attach', $project), ['family_id' => $family->id])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $this->assertTrue($project->families()->whereKey($family->id)->exists());

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiaries.show', $family))
            ->assertOk()
            ->assertSee($project->name);

        $this->actingAs($admin)
            ->delete(route('dashboard.beneficiary-projects.families.detach', [$project, $family]))
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $this->assertFalse($project->families()->whereKey($family->id)->exists());
        $this->assertModelExists($family);
    }

    public function test_linked_families_are_listed_for_an_on_page_name_or_id_filter(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = BeneficiaryProject::factory()->create();
        $matched = BeneficiaryFamily::factory()->create([
            'head_name' => 'أحمد يوسف علي حمدان',
            'national_id' => '400000006',
            'wife_name' => 'ليلى حسن عمر',
            'wife_national_id' => '400000014',
        ]);
        $other = BeneficiaryFamily::factory()->create([
            'head_name' => 'سامي يوسف علي حمدان',
            'national_id' => '400000022',
        ]);
        $project->families()->attach([$matched->id, $other->id]);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-projects.show', $project))
            ->assertOk()
            ->assertSee(__('beneficiary_projects.linked_search'))
            ->assertSee('data-linked-filter', false)
            ->assertSee('data-family-find="أحمد يوسف علي حمدان ليلى حسن عمر 400000006 400000014"', false)
            ->assertSee('data-family-find="سامي يوسف علي حمدان  400000022"', false)
            ->assertDontSee('name="q" data-linked-filter', false);
    }

    public function test_deleting_a_project_or_a_family_removes_only_the_link(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = BeneficiaryProject::factory()->create();
        $family = BeneficiaryFamily::factory()->create();
        $project->families()->attach($family->id);

        $this->actingAs($admin)
            ->delete(route('dashboard.beneficiary-projects.destroy', $project));

        $this->assertModelMissing($project);
        $this->assertModelExists($family);
        $this->assertDatabaseCount('beneficiary_project_families', 0);

        $other = BeneficiaryProject::factory()->create();
        $other->families()->attach($family->id);

        $this->actingAs($admin)
            ->delete(route('dashboard.beneficiaries.destroy', $family));

        $this->assertModelExists($other);
        $this->assertDatabaseCount('beneficiary_project_families', 0);
    }

    public function test_assignment_tables_do_not_reference_other_tables(): void
    {
        $this->assertSame([], Schema::getForeignKeys('beneficiary_projects'));
        $this->assertSame([], Schema::getForeignKeys('beneficiary_project_families'));
    }

    public function test_receipt_confirmation_records_the_date_and_note_without_changing_the_family(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = BeneficiaryProject::factory()->create();
        $family = BeneficiaryFamily::factory()->create(['head_name' => 'أحمد يوسف علي حمدان']);
        $project->families()->attach($family->id);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-projects.show', $project))
            ->assertOk()
            ->assertSee(__('beneficiary_projects.receipt.waiting'))
            ->assertDontSee('name="receipt_date"', false)
            ->assertSee(route('dashboard.beneficiaries.edit', $family), false);

        $this->actingAs($admin)
            ->patch(route('dashboard.beneficiary-projects.families.receipt', [$project, $family]), [
                'receipt_status' => 'received',
                'receipt_date' => '2026-11-20',
                'receipt_note' => 'استلم السلة',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $pivot = $project->families()->whereKey($family->id)->first()->pivot;
        $this->assertSame('received', $pivot->receipt_status);
        $this->assertSame('2026-11-20', $pivot->receipt_date->toDateString());
        $this->assertSame('استلم السلة', $pivot->receipt_note);
        $this->assertSame('أحمد يوسف علي حمدان', $family->fresh()->head_name);

        $this->actingAs($admin)
            ->from(route('dashboard.beneficiary-projects.show', $project))
            ->patch(route('dashboard.beneficiary-projects.families.receipt', [$project, $family]), [
                'receipt_status' => 'absent',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project))
            ->assertSessionHasNoErrors();

        $this->assertSame(now()->toDateString(), $project->families()->whereKey($family->id)->first()->pivot->receipt_date->toDateString());

        $this->actingAs($admin)
            ->patch(route('dashboard.beneficiary-projects.families.receipt', [$project, $family]), [
                'receipt_status' => 'absent',
                'receipt_date' => '2026-11-21',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $this->assertSame('absent', $project->families()->whereKey($family->id)->first()->pivot->receipt_status);
    }

    public function test_confirming_receipt_for_everyone_uses_the_chosen_date_on_this_project_only(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $project = BeneficiaryProject::factory()->create();
        $other = BeneficiaryProject::factory()->create();
        $waiting = BeneficiaryFamily::factory()->create(['head_name' => 'أسرة بانتظار التأكيد']);
        $absent = BeneficiaryFamily::factory()->create(['head_name' => 'أسرة لم تحضر']);
        $project->families()->attach($waiting->id);
        $project->families()->attach($absent->id, [
            'receipt_status' => 'absent',
            'receipt_date' => '2026-10-01',
            'receipt_note' => 'غائبة في الجولة الأولى',
        ]);
        $other->families()->attach($waiting->id);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-projects.show', $project))
            ->assertOk()
            ->assertSee(__('beneficiary_projects.receipt_all'))
            ->assertDontSee('name="receipt_date"', false);

        $this->actingAs($admin)
            ->from(route('dashboard.beneficiary-projects.show', $project))
            ->post(route('dashboard.beneficiary-projects.receipts.confirm', $project), [])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project))
            ->assertSessionHasErrors('received_on');

        $this->assertSame('waiting', $project->families()->whereKey($waiting->id)->first()->pivot->receipt_status);

        $this->actingAs($board)
            ->post(route('dashboard.beneficiary-projects.receipts.confirm', $project), [
                'received_on' => '2026-11-15',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.receipts.confirm', $project), [
                'received_on' => '2026-11-15',
                'shared_receipt_note' => 'دفعة التسليم الأولى',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $waitingPivot = $project->families()->whereKey($waiting->id)->first()->pivot;
        $absentPivot = $project->families()->whereKey($absent->id)->first()->pivot;

        $this->assertSame('received', $waitingPivot->receipt_status);
        $this->assertSame('2026-11-15', $waitingPivot->receipt_date->toDateString());
        $this->assertSame('received', $absentPivot->receipt_status);
        $this->assertSame('2026-11-15', $absentPivot->receipt_date->toDateString());
        $this->assertSame('غائبة في الجولة الأولى', $absentPivot->receipt_note);
        $this->assertSame('دفعة التسليم الأولى', $project->refresh()->shared_receipt_note);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.receipts.confirm', $project), [
                'received_on' => '2026-11-16',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $this->assertSame('دفعة التسليم الأولى', $project->refresh()->shared_receipt_note);
        $this->assertSame('2026-11-16', $project->families()->whereKey($waiting->id)->first()->pivot->receipt_date->toDateString());
        $this->assertSame('أسرة بانتظار التأكيد', $waiting->fresh()->head_name);
        $this->assertSame('waiting', $other->families()->whereKey($waiting->id)->first()->pivot->receipt_status);
    }

    public function test_board_members_cannot_confirm_a_receipt(): void
    {
        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $project = BeneficiaryProject::factory()->create();
        $family = BeneficiaryFamily::factory()->create();
        $project->families()->attach($family->id);

        $this->actingAs($board)
            ->patch(route('dashboard.beneficiary-projects.families.receipt', [$project, $family]), [
                'receipt_status' => 'received',
                'receipt_date' => '2026-11-20',
            ])
            ->assertForbidden();
    }

    #[DataProvider('forbiddenRoles')]
    public function test_other_roles_cannot_open_internal_projects(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route('dashboard.beneficiary-projects.index'))
            ->assertForbidden();
    }

    public function test_closing_a_project_records_the_end_date_and_editing_stays_available(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $project = BeneficiaryProject::factory()->create(['started_on' => '2026-11-01']);
        $family = BeneficiaryFamily::factory()->create();

        $this->actingAs($admin)
            ->from(route('dashboard.beneficiary-projects.show', $project))
            ->post(route('dashboard.beneficiary-projects.close', $project), [
                'ended_on' => '2026-10-01',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project))
            ->assertSessionHasErrors('ended_on');

        $this->actingAs($board)
            ->post(route('dashboard.beneficiary-projects.close', $project), [
                'ended_on' => '2026-12-01',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.close', $project), [
                'ended_on' => '2026-12-01',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $project->refresh();
        $this->assertSame('2026-12-01', $project->ended_on?->toDateString());

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-projects.show', $project))
            ->assertOk()
            ->assertSee(__('beneficiary_projects.status_closed'))
            ->assertSee(__('dashboard.edit'))
            ->assertSee(__('beneficiary_projects.attach_title'));

        $this->actingAs($admin)
            ->put(route('dashboard.beneficiary-projects.update', $project), [
                'name' => 'مشروع سلال مغلق',
                'drive_url' => 'https://drive.google.com/drive/folders/closed',
                'note' => 'بعد الإغلاق',
                'started_on' => '2026-11-05',
                'ended_on' => '2026-12-20',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $project->refresh();
        $this->assertSame('مشروع سلال مغلق', $project->name);
        $this->assertSame('2026-11-05', $project->started_on?->toDateString());
        $this->assertSame('2026-12-20', $project->ended_on?->toDateString());

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.families.attach', $project), [
                'family_id' => $family->id,
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $this->assertTrue($project->families()->whereKey($family->id)->exists());
    }

    public function test_closing_a_project_marks_waiting_families_absent_and_receipts_stay_editable(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = BeneficiaryProject::factory()->create(['started_on' => '2026-11-01']);
        $waiting = BeneficiaryFamily::factory()->create(['head_name' => 'أسرة بانتظار التأكيد']);
        $received = BeneficiaryFamily::factory()->create(['head_name' => 'أسرة استلمت']);
        $project->families()->attach($waiting->id);
        $project->families()->attach($received->id, [
            'receipt_status' => 'received',
            'receipt_date' => '2026-11-20',
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.beneficiary-projects.close', $project), [
                'ended_on' => '2026-12-01',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $waitingPivot = $project->families()->whereKey($waiting->id)->first()->pivot;
        $receivedPivot = $project->families()->whereKey($received->id)->first()->pivot;

        $this->assertSame('absent', $waitingPivot->receipt_status);
        $this->assertSame(now()->toDateString(), $waitingPivot->receipt_date->toDateString());
        $this->assertSame('received', $receivedPivot->receipt_status);
        $this->assertSame('2026-11-20', $receivedPivot->receipt_date->toDateString());

        $this->actingAs($admin)
            ->patch(route('dashboard.beneficiary-projects.families.receipt', [$project, $waiting]), [
                'receipt_status' => 'received',
            ])
            ->assertRedirect(route('dashboard.beneficiary-projects.show', $project));

        $this->assertSame('received', $project->families()->whereKey($waiting->id)->first()->pivot->receipt_status);
    }

    public function test_a_project_roster_prints_receipts_and_exports_them_to_excel(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $project = BeneficiaryProject::factory()->create([
            'name' => 'توزيع الأغطية',
            'note' => 'صور التوزيع',
            'started_on' => '2026-11-21',
            'ended_on' => '2026-11-24',
        ]);
        $received = BeneficiaryFamily::factory()->create([
            'head_name' => 'أحمد يوسف علي حمدان',
            'national_id' => '400000006',
            'wife_name' => 'ليلى حسن',
            'family_size' => 6,
            'area' => 'rafah',
        ]);
        $absent = BeneficiaryFamily::factory()->create([
            'head_name' => 'سامي يوسف علي حمدان',
            'national_id' => '400000022',
        ]);
        $outsider = BeneficiaryFamily::factory()->create(['head_name' => 'أسرة خارج المشروع']);
        $project->families()->attach($received->id, [
            'receipt_status' => 'received',
            'receipt_date' => '2026-11-20',
            'receipt_note' => 'استلم السلة',
        ]);
        $project->families()->attach($absent->id, [
            'receipt_status' => 'absent',
            'receipt_date' => '2026-11-21',
        ]);

        $this->get(route('dashboard.beneficiary-projects.reports.roster', $project))
            ->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-projects.show', $project))
            ->assertOk()
            ->assertSee(__('beneficiary_projects.report_print'))
            ->assertSee(__('beneficiary_projects.export_short'))
            ->assertSee(__('beneficiary_projects.export_detail'))
            ->assertSee(route('dashboard.beneficiary-projects.reports.roster.export', $project), false);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-projects.reports.roster', $project))
            ->assertOk()
            ->assertSee('توزيع الأغطية')
            ->assertSee('صور التوزيع')
            ->assertSee('2026-11-21')
            ->assertSee('2026-11-24')
            ->assertSee(__('beneficiary_projects.status_closed'))
            ->assertSee('أحمد يوسف علي حمدان')
            ->assertSee('400000006')
            ->assertSee(__('beneficiary_projects.receipt.received'))
            ->assertSee('2026-11-20')
            ->assertSee('استلم السلة')
            ->assertSee('سامي يوسف علي حمدان')
            ->assertSee(__('beneficiary_projects.receipt.absent'))
            ->assertDontSee('أسرة خارج المشروع');

        $export = $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-projects.reports.roster.export', ['beneficiaryProject' => $project, 'kind' => 'short']));

        $export->assertOk();
        $export->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam(sys_get_temp_dir(), 'roster').'.xlsx';
        file_put_contents($path, $export->getContent());
        $zip = new \ZipArchive;
        $zip->open($path);
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $styles = (string) $zip->getFromName('xl/styles.xml');
        $zip->close();
        $this->assertStringContainsString('rightToLeft="1"', $sheet);
        $this->assertStringContainsString('FF1F4E78', $styles);
        $rows = SimpleSpreadsheet::readXlsx($path);
        @unlink($path);

        $this->assertSame([
            [
                __('beneficiaries.head_name'),
                __('beneficiaries.national_id'),
                __('beneficiary_projects.receipt_date'),
                __('beneficiaries.family_size'),
            ],
            ['أحمد يوسف علي حمدان', '400000006', '2026-11-20', '6'],
            ['سامي يوسف علي حمدان', '400000022', '2026-11-21', ''],
        ], $rows);
        $this->assertNotContains('أسرة خارج المشروع', array_column($rows, 0));

        $detailExport = $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-projects.reports.roster.export', ['beneficiaryProject' => $project, 'kind' => 'detail']));
        $detailPath = tempnam(sys_get_temp_dir(), 'roster-detail').'.xlsx';
        file_put_contents($detailPath, $detailExport->getContent());
        $detailRows = SimpleSpreadsheet::readXlsx($detailPath);
        @unlink($detailPath);

        $this->assertSame(__('beneficiaries.wife_name'), $detailRows[0][3]);
        $this->assertSame(__('beneficiary_projects.receipt_note'), $detailRows[0][array_key_last($detailRows[0])]);
        $this->assertSame('ليلى حسن', $detailRows[1][3]);
        $this->assertSame(__('beneficiaries.area.rafah'), $detailRows[1][8]);
        $this->assertSame(__('beneficiary_projects.receipt.received'), $detailRows[1][12]);
        $this->assertSame('2026-11-20', $detailRows[1][13]);
        $this->assertSame('استلم السلة', $detailRows[1][14]);

        $this->actingAs($board)
            ->get(route('dashboard.beneficiary-projects.reports.roster', $project))
            ->assertForbidden();

        $this->actingAs($board)
            ->get(route('dashboard.beneficiary-projects.reports.roster.export', $project))
            ->assertForbidden();
    }

    public function test_a_guest_is_sent_to_login(): void
    {
        $this->get(route('dashboard.beneficiary-projects.index'))
            ->assertRedirect(route('login'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function forbiddenRoles(): array
    {
        return [
            'board member' => [User::ROLE_BOARD_MEMBER],
            'editor' => [User::ROLE_EDITOR],
        ];
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function csv(array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'project-ids').'.csv';
        $handle = fopen($path, 'wb');
        fwrite($handle, "\xEF\xBB\xBF");

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        fclose($handle);

        return new UploadedFile($path, 'ids.csv', 'text/csv', null, true);
    }
}
