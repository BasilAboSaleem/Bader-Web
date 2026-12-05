<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WarehouseIssue;
use App\Models\WarehouseItem;
use App\Models\WarehouseReceipt;
use App\Models\WarehouseReversal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_inbound_delivery_increases_the_balance_calculated_from_receipts(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'أمين المخزن']);
        $item = WarehouseItem::factory()->create(['name' => 'شوادر', 'unit' => WarehouseItem::UNIT_PIECE]);
        $other = WarehouseItem::factory()->create(['name' => 'حليب']);

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-receipts.store'), [
                'warehouse_item_id' => $item->id,
                'quantity' => 10,
                'received_on' => '2026-11-20',
                'supplier' => 'جمعية الإغاثة',
                'notes' => 'دفعة أولى',
                'received_by' => 'سامي أحمد',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-receipts.store'), [
                'warehouse_item_id' => $item->id,
                'quantity' => 2.5,
                'received_on' => '2026-11-28',
                'supplier' => 'مورد محلي',
                'received_by' => 'سامي أحمد',
            ])
            ->assertRedirect();

        $this->assertSame(2, WarehouseReceipt::query()->count());
        $first = WarehouseReceipt::query()->where('supplier', 'جمعية الإغاثة')->sole();
        $second = WarehouseReceipt::query()->where('supplier', 'مورد محلي')->sole();
        $this->assertSame(WarehouseReceipt::referenceFor($first->id), $first->document_number);
        $this->assertSame(WarehouseReceipt::referenceFor($second->id), $second->document_number);
        $this->assertTrue($second->id > $first->id);
        $this->assertDatabaseHas('warehouse_receipts', [
            'warehouse_item_id' => $item->id,
            'supplier' => 'جمعية الإغاثة',
            'document_number' => WarehouseReceipt::referenceFor($first->id),
            'received_by' => 'سامي أحمد',
        ]);
        $this->assertFalse(array_key_exists('quantity', $item->fresh()->getAttributes()));

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-items.show', $item))
            ->assertOk()
            ->assertSee('12.5')
            ->assertSee('جمعية الإغاثة');

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-items.index'))
            ->assertOk()
            ->assertSee('12.5');

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-receipts.index'))
            ->assertOk()
            ->assertSee('شوادر')
            ->assertDontSee('حليب');

        $receipt = $first;
        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-receipts.show', $receipt))
            ->assertOk()
            ->assertSee('href="'.route('dashboard.warehouse-receipts.index').'"', false)
            ->assertSee(__('dashboard.back'))
            ->assertSee('دفعة أولى');

        $this->assertSame(0.0, (float) $other->fresh()->receipts()->sum('quantity'));
    }

    public function test_a_receipt_rejects_a_stopped_item_a_non_positive_quantity_and_other_roles(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $stopped = WarehouseItem::factory()->stopped()->create();
        $item = WarehouseItem::factory()->create();

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-receipts.store'), [
                'warehouse_item_id' => $stopped->id,
                'quantity' => 4,
                'received_on' => now()->toDateString(),
                'supplier' => 'مورد',
                'received_by' => 'أمين',
            ])
            ->assertSessionHasErrors('warehouse_item_id');

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-receipts.store'), [
                'warehouse_item_id' => $item->id,
                'quantity' => 0,
                'received_on' => now()->toDateString(),
                'supplier' => 'مورد',
                'received_by' => 'أمين',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, WarehouseReceipt::query()->count());

        $editable = WarehouseReceipt::factory()->create(['warehouse_item_id' => $item->id]);
        $this->actingAs($editor)
            ->get(route('dashboard.warehouse-receipts.edit', $editable))
            ->assertForbidden();

        $this->actingAs($editor)->get(route('dashboard.warehouse-receipts.index'))->assertForbidden();

        auth()->logout();

        $this->get(route('dashboard.warehouse-receipts.index'))->assertRedirect(route('login'));
        $this->get(route('dashboard.warehouse-receipts.edit', $editable))->assertRedirect(route('login'));
    }

    public function test_a_receipt_can_be_corrected_while_the_balance_stays_available(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = WarehouseItem::factory()->create(['name' => 'شوادر']);
        $other = WarehouseItem::factory()->create(['name' => 'بطانيات']);
        $stopped = WarehouseItem::factory()->stopped()->create();
        $receipt = WarehouseReceipt::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 10,
            'supplier' => 'الاقتصاد',
            'received_on' => '2026-11-20',
            'notes' => 'دفعة أولى',
            'received_by' => 'سامي أحمد',
        ]);
        WarehouseIssue::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 6,
        ]);
        $number = $receipt->document_number;

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-receipts.show', $receipt))
            ->assertOk()
            ->assertSee(route('dashboard.warehouse-receipts.edit', $receipt), false);

        $payload = [
            'warehouse_item_id' => $item->id,
            'quantity' => 10,
            'received_on' => '2026-11-20',
            'supplier' => 'الاقتصاد المعدّل',
            'notes' => 'بعد المراجعة',
            'received_by' => 'ليلى حسن',
        ];

        $this->actingAs($admin)
            ->put(route('dashboard.warehouse-receipts.update', $receipt), $payload)
            ->assertRedirect(route('dashboard.warehouse-receipts.show', $receipt))
            ->assertSessionHas('status', __('warehouse.receipt_updated'));

        $receipt->refresh();
        $this->assertSame('الاقتصاد المعدّل', $receipt->supplier);
        $this->assertSame('بعد المراجعة', $receipt->notes);
        $this->assertSame('ليلى حسن', $receipt->received_by);
        $this->assertSame($number, $receipt->document_number);
        $this->assertSame(4.0, $item->freshOnHandAmount());

        $this->actingAs($admin)
            ->put(route('dashboard.warehouse-receipts.update', $receipt), [...$payload, 'quantity' => 5])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(10.0, (float) $receipt->refresh()->quantity);
        $this->assertSame(4.0, $item->freshOnHandAmount());

        $this->actingAs($admin)
            ->put(route('dashboard.warehouse-receipts.update', $receipt), [...$payload, 'quantity' => 6])
            ->assertRedirect(route('dashboard.warehouse-receipts.show', $receipt));

        $this->assertSame(6.0, (float) $receipt->refresh()->quantity);
        $this->assertSame(0.0, $item->freshOnHandAmount());

        $this->actingAs($admin)
            ->put(route('dashboard.warehouse-receipts.update', $receipt), [
                ...$payload,
                'warehouse_item_id' => $other->id,
                'quantity' => 6,
            ])
            ->assertSessionHasErrors('warehouse_item_id');

        $this->assertSame($item->id, $receipt->refresh()->warehouse_item_id);

        $free = WarehouseReceipt::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 3,
            'received_on' => '2026-11-21',
        ]);

        $this->actingAs($admin)
            ->put(route('dashboard.warehouse-receipts.update', $free), [
                'warehouse_item_id' => $other->id,
                'quantity' => 3,
                'received_on' => '2026-11-21',
                'supplier' => 'مورد محلي',
                'received_by' => 'أمين المخزن',
            ])
            ->assertRedirect(route('dashboard.warehouse-receipts.show', $free));

        $this->assertSame($other->id, $free->refresh()->warehouse_item_id);
        $this->assertSame(3.0, $other->freshOnHandAmount());
        $this->assertSame(0.0, $item->freshOnHandAmount());

        $this->actingAs($admin)
            ->put(route('dashboard.warehouse-receipts.update', $free), [
                'warehouse_item_id' => $stopped->id,
                'quantity' => 3,
                'received_on' => '2026-11-21',
                'supplier' => 'مورد محلي',
                'received_by' => 'أمين المخزن',
            ])
            ->assertSessionHasErrors('warehouse_item_id');

        WarehouseReversal::factory()->create([
            'warehouse_item_id' => $receipt->warehouse_item_id,
            'warehouse_receipt_id' => $receipt->id,
            'quantity' => $receipt->quantity,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-receipts.edit', $receipt))
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('dashboard.warehouse-receipts.update', $receipt), [...$payload, 'quantity' => 6])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(6.0, (float) $receipt->refresh()->quantity);
    }
}
