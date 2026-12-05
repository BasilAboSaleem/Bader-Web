<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WarehouseIssue;
use App\Models\WarehouseItem;
use App\Models\WarehouseReceipt;
use App\Models\WarehouseReversal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseReversalTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reversal_restores_or_removes_quantity_and_keeps_the_original_movement(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = WarehouseItem::factory()->create(['name' => 'شوادر']);
        $receipt = WarehouseReceipt::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 10,
            'received_on' => '2026-11-20',
            'supplier' => 'مورد الشوادر',
        ]);
        $issue = WarehouseIssue::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 4,
            'issued_on' => '2026-11-21',
            'recipient' => 'لجنة الحي',
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-issues.reverse.store', $issue), [
                'reversed_on' => '2026-11-22',
                'reason' => 'صُرف لصنف آخر',
                'reversed_by' => 'سامي',
            ])
            ->assertRedirect();

        $issueReversal = WarehouseReversal::query()->whereNotNull('warehouse_issue_id')->sole();
        $this->assertSame((string) $issueReversal->id, $issueReversal->reversal_number);
        $this->assertSame(4.0, (float) $issueReversal->quantity);
        $this->assertSame(4.0, (float) $issue->fresh()->quantity);
        $this->assertSame(10.0, $item->fresh()->freshOnHandAmount());

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-items.show', $item))
            ->assertOk()
            ->assertSee('10')
            ->assertSee('مورد الشوادر')
            ->assertSee('لجنة الحي')
            ->assertSee(__('warehouse.reversed_mark'));

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-receipts.reverse.store', $receipt), [
                'reversed_on' => '2026-11-23',
                'reason' => 'توريد مكرر',
                'reversed_by' => 'سامي',
            ])
            ->assertRedirect();

        $this->assertSame(1, WarehouseReceipt::query()->count());
        $this->assertSame(10.0, (float) $receipt->fresh()->quantity);
        $this->assertSame('2026-11-20', $receipt->fresh()->received_on->toDateString());
        $this->assertSame(0.0, $item->fresh()->freshOnHandAmount());

        $receiptReversal = WarehouseReversal::query()->whereNotNull('warehouse_receipt_id')->sole();

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-reversals.show', $receiptReversal))
            ->assertOk()
            ->assertSee('href="'.route('dashboard.warehouse-reversals.index').'"', false)
            ->assertSee('توريد مكرر')
            ->assertSee((string) $receiptReversal->id);

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-receipts.reverse.store', $receipt), [
                'reversed_on' => '2026-11-24',
                'reason' => 'مرة ثانية',
                'reversed_by' => 'سامي',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame(2, WarehouseReversal::query()->count());
    }

    public function test_a_receipt_reversal_cannot_make_stock_negative_and_stopping_keeps_movements(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $item = WarehouseItem::factory()->create();
        $receipt = WarehouseReceipt::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 10,
            'received_on' => '2026-11-01',
        ]);
        WarehouseIssue::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 6,
            'issued_on' => '2026-11-02',
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-receipts.reverse.store', $receipt), [
                'reversed_on' => '2026-10-31',
                'reason' => 'تاريخ قبل الحركة',
                'reversed_by' => 'سامي',
            ])
            ->assertSessionHasErrors('reversed_on');

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-receipts.reverse.store', $receipt), [
                'reversed_on' => '2026-11-03',
                'reason' => 'الرصيد لا يكفي',
                'reversed_by' => 'سامي',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame(0, WarehouseReversal::query()->count());
        $this->assertSame(4.0, $item->fresh()->freshOnHandAmount());

        $this->actingAs($admin)
            ->patch(route('dashboard.warehouse-items.deactivate', $item))
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-items.show', $item))
            ->assertOk()
            ->assertSee('10')
            ->assertSee('6');

        $this->assertSame(1, WarehouseReceipt::query()->whereKey($receipt->id)->count());
        $this->assertSame(1, WarehouseIssue::query()->where('warehouse_item_id', $item->id)->count());

        $this->actingAs($editor)->get(route('dashboard.warehouse-reversals.index'))->assertForbidden();

        auth()->logout();

        $this->get(route('dashboard.warehouse-reversals.index'))->assertRedirect(route('login'));
    }
}
