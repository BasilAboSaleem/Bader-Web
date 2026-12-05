<?php

namespace Tests\Feature;

use App\Models\BeneficiaryAppeal;
use App\Models\BeneficiaryFamily;
use App\Models\BeneficiaryProject;
use App\Models\BeneficiaryProjectFamily;
use App\Models\User;
use App\Support\SimpleSpreadsheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeneficiaryBenefitReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sheet_includes_disbursed_appeals_and_received_project_cases_for_the_chosen_type(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $appealFamily = BeneficiaryFamily::factory()->create([
            'head_name' => 'سامي يوسف علي حمدان',
            'national_id' => '400000006',
            'phone' => '0591111111',
        ]);
        $both = BeneficiaryFamily::factory()->create([
            'head_name' => 'أحمد يوسف علي حمدان',
            'national_id' => '400000014',
            'phone' => '0592222222',
            'wife_name' => 'ليلى حسن',
            'wife_national_id' => '400000022',
            'family_type' => 'widow',
            'family_size' => 4,
            'residence_status' => 'displaced',
            'area' => 'rafah',
            'shelter' => 'مدرسة رفح',
            'displacement_type' => 'shelter',
            'original_residence' => 'gaza',
        ]);
        $waiting = BeneficiaryFamily::factory()->create([
            'head_name' => 'أسرة بانتظار الصرف',
            'national_id' => '400000063',
        ]);
        $absent = BeneficiaryFamily::factory()->create([
            'head_name' => 'أسرة لم تستلم',
            'national_id' => '400000089',
        ]);
        $tentOnly = BeneficiaryFamily::factory()->create([
            'head_name' => 'أسرة الخيام',
            'national_id' => '400000030',
            'phone' => '0593333333',
        ]);

        BeneficiaryAppeal::factory()->disbursed()->create([
            'beneficiary_family_id' => $appealFamily->id,
            'need' => 'tarp',
            'needs' => ['tarp'],
            'disbursement' => 'شادرين',
        ]);
        BeneficiaryAppeal::factory()->disbursed()->create([
            'beneficiary_family_id' => $both->id,
            'need' => 'tarp',
            'needs' => ['tarp', 'tent'],
            'disbursement' => 'شادر من المناشدة',
        ]);
        BeneficiaryAppeal::factory()->create([
            'beneficiary_family_id' => $waiting->id,
            'need' => 'tarp',
            'needs' => ['tarp'],
            'status' => BeneficiaryAppeal::STATUS_WAITING,
        ]);

        $tarps = BeneficiaryProject::factory()->create([
            'name' => 'توزيع الشوادر',
            'needs' => ['tarp'],
            'note' => 'ملاحظة المشروع لا تدخل التقرير',
            'shared_receipt_note' => 'دفعة الشوادر الأولى',
        ]);
        $tarps->families()->attach($both->id, [
            'receipt_status' => BeneficiaryProjectFamily::RECEIPT_RECEIVED,
            'receipt_note' => 'وصل الشادر',
        ]);
        $tarps->families()->attach($absent->id, [
            'receipt_status' => BeneficiaryProjectFamily::RECEIPT_ABSENT,
            'receipt_note' => 'لم يحضر',
        ]);
        $tents = BeneficiaryProject::factory()->create([
            'name' => 'توزيع الخيام',
            'needs' => ['tent'],
        ]);
        $tents->families()->attach($tentOnly->id, [
            'receipt_status' => BeneficiaryProjectFamily::RECEIPT_RECEIVED,
            'receipt_note' => 'خيمة عائلية',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.beneficiary-reports.index', ['need' => 'tarp']))
            ->assertOk()
            ->assertSee(__('beneficiary_reports.count', ['count' => 2]))
            ->assertSee(__('beneficiaries.appeal.need.tarp'));

        $summary = $this->sheet($admin, 'dashboard.beneficiary-reports.summary', 'tarp');

        $this->assertSame([
            __('beneficiaries.head_name'),
            __('beneficiaries.national_id'),
            __('beneficiaries.phone'),
            __('beneficiary_reports.notes'),
        ], $summary[0]);
        $this->assertSame([
            'أحمد يوسف علي حمدان',
            '400000014',
            '0592222222',
            'شادر من المناشدة | دفعة الشوادر الأولى',
        ], $summary[1]);
        $this->assertSame([
            'سامي يوسف علي حمدان',
            '400000006',
            '0591111111',
            'شادرين',
        ], $summary[2]);
        $this->assertCount(3, $summary);
        $this->assertStringNotContainsString('وصل الشادر', $summary[1][3]);
        $this->assertStringNotContainsString('ملاحظة المشروع لا تدخل التقرير', $summary[1][3]);

        $detail = $this->sheet($admin, 'dashboard.beneficiary-reports.detail', 'tarp');
        $this->assertSame('ليلى حسن', $detail[1][3]);
        $this->assertSame('400000022', $detail[1][4]);
        $this->assertSame(__('beneficiaries.family_type.widow'), $detail[1][5]);
        $this->assertSame('4', $detail[1][6]);
        $this->assertSame(__('beneficiaries.residence_status.displaced'), $detail[1][7]);
        $this->assertSame(__('beneficiaries.area.rafah'), $detail[1][8]);
        $this->assertSame('مدرسة رفح', $detail[1][9]);
        $this->assertSame(__('beneficiaries.displacement_type.shelter'), $detail[1][10]);
        $this->assertSame(__('beneficiaries.area.gaza'), $detail[1][11]);

        $tentsSheet = $this->sheet($admin, 'dashboard.beneficiary-reports.summary', 'tent');
        $names = array_column($tentsSheet, 0);
        $this->assertContains('أحمد يوسف علي حمدان', $names);
        $this->assertContains('أسرة الخيام', $names);
        $this->assertNotContains('سامي يوسف علي حمدان', $names);
    }

    public function test_board_members_cannot_open_the_benefit_report(): void
    {
        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);

        $this->actingAs($board)
            ->get(route('dashboard.beneficiary-reports.index'))
            ->assertForbidden();

        $this->actingAs($board)
            ->get(route('dashboard.beneficiary-reports.summary', ['need' => 'tarp']))
            ->assertForbidden();
    }

    /**
     * @return list<list<string>>
     */
    private function sheet(User $admin, string $route, string $need): array
    {
        $export = $this->actingAs($admin)->get(route($route, ['need' => $need]));
        $export->assertOk();
        $export->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam(sys_get_temp_dir(), 'benefit').'.xlsx';
        file_put_contents($path, $export->getContent());
        $this->assertStyledSheet($path);
        $rows = SimpleSpreadsheet::readXlsx($path);
        @unlink($path);

        return $rows;
    }

    private function assertStyledSheet(string $path): void
    {
        $zip = new \ZipArchive;
        $zip->open($path);
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $styles = (string) $zip->getFromName('xl/styles.xml');
        $zip->close();

        $this->assertStringContainsString('rightToLeft="1"', $sheet);
        $this->assertStringContainsString('FF1F4E78', $styles);
        $this->assertStringContainsString('FFF2F5F9', $styles);
    }
}
