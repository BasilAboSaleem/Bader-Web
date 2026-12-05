<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WarehouseIssue;
use App\Models\WarehouseItem;
use App\Models\WarehouseReceipt;
use App\Models\WarehouseReversal;
use App\Support\WarehouseReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_period_keeps_original_quantities_and_shows_a_later_reversal_in_its_own_period(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = WarehouseItem::factory()->create(['name' => 'شوادر', 'unit' => WarehouseItem::UNIT_PIECE]);
        $blankets = WarehouseItem::factory()->stopped()->create(['name' => 'بطانيات']);
        WarehouseReceipt::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 2,
            'received_on' => '2026-10-01',
            'supplier' => 'مورد أكتوبر',
        ]);
        WarehouseReceipt::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 10,
            'received_on' => '2026-11-10',
            'supplier' => 'مورد نوفمبر',
        ]);
        WarehouseReceipt::factory()->create([
            'warehouse_item_id' => $blankets->id,
            'quantity' => 5,
            'received_on' => '2026-11-11',
            'supplier' => 'مورد البطانيات',
        ]);
        $issue = WarehouseIssue::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 4,
            'issued_on' => '2026-11-12',
            'recipient' => 'لجنة نوفمبر',
            'manager_name' => 'خالد',
            'beneficiaries_count' => 8,
            'roster_path' => 'warehouse-issues/roster.xlsx',
            'roster_name' => 'كشف.xlsx',
        ]);
        WarehouseReversal::factory()->create([
            'warehouse_item_id' => $item->id,
            'warehouse_issue_id' => $issue->id,
            'quantity' => 4,
            'reversed_on' => '2026-12-02',
            'reason' => 'أُعيد في ديسمبر',
        ]);

        $this->assertSame(['2', '12', '8', '12'], WarehouseReport::ledger($item)->pluck('balance')->all());

        $november = $this->actingAs($admin)->get(route('dashboard.warehouse-reports.index', [
            'from' => '2026-11-01',
            'to' => '2026-11-30',
            'item' => $item->id,
        ]));

        $november->assertOk();
        $november->assertSee('مورد نوفمبر');
        $november->assertSee('لجنة نوفمبر');
        $november->assertSee('خالد');
        $november->assertSee('8');
        $november->assertSee('href="'.route('dashboard.warehouse-issues.roster', $issue).'"', false);
        $november->assertSee(__('warehouse.stopped_mark'));
        $november->assertSee('12');
        $november->assertDontSee('مورد أكتوبر');
        $november->assertDontSee('أُعيد في ديسمبر');

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-reports.index', [
                'from' => '2026-12-01',
                'to' => '2026-12-02',
            ]))
            ->assertOk()
            ->assertSee('أُعيد في ديسمبر')
            ->assertDontSee('مورد نوفمبر');

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-reports.index', [
                'from' => '2026-11-20',
                'to' => '2026-11-01',
            ]))
            ->assertSessionHasErrors('to');
    }

    public function test_an_editor_cannot_open_warehouse_reports(): void
    {
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);

        $this->actingAs($editor)->get(route('dashboard.warehouse-reports.index'))->assertForbidden();

        auth()->logout();

        $this->get(route('dashboard.warehouse-reports.index'))->assertRedirect(route('login'));
    }
}
