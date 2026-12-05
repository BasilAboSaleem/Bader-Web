<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WarehouseItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_add_show_edit_and_stop_an_item_without_changing_its_unit(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-items.store'), [
                'name' => 'شوادر',
                'category' => 'إيواء',
                'unit' => WarehouseItem::UNIT_PIECE,
            ])
            ->assertRedirect();

        $item = WarehouseItem::query()->where('name', 'شوادر')->sole();
        $this->assertSame('إيواء', $item->category);
        $this->assertSame(WarehouseItem::UNIT_PIECE, $item->unit);
        $this->assertTrue($item->isActive());

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-items.show', $item))
            ->assertOk()
            ->assertSee('شوادر')
            ->assertSee('إيواء')
            ->assertSee(__('warehouse.unit.piece'))
            ->assertSee('href="'.route('dashboard.warehouse-items.index').'"', false)
            ->assertSee(__('dashboard.back'));

        $this->actingAs($admin)
            ->put(route('dashboard.warehouse-items.update', $item), [
                'name' => 'خيام',
                'category' => 'مأوى',
                'unit' => WarehouseItem::UNIT_CARTON,
            ])
            ->assertSessionHasErrors('unit');

        $this->assertSame(WarehouseItem::UNIT_PIECE, $item->fresh()->unit);
        $this->assertSame('شوادر', $item->fresh()->name);

        $this->actingAs($admin)
            ->put(route('dashboard.warehouse-items.update', $item), [
                'name' => 'خيام',
                'category' => 'مأوى',
            ])
            ->assertRedirect(route('dashboard.warehouse-items.show', $item));

        $this->assertSame('خيام', $item->fresh()->name);
        $this->assertSame('مأوى', $item->fresh()->category);
        $this->assertSame(WarehouseItem::UNIT_PIECE, $item->fresh()->unit);

        $this->actingAs($admin)
            ->patch(route('dashboard.warehouse-items.deactivate', $item))
            ->assertRedirect();

        $this->assertNotNull($item->fresh()->deactivated_at);
        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-items.index'))
            ->assertOk()
            ->assertSee('خيام')
            ->assertSee(__('warehouse.status.stopped'));

        $this->actingAs($admin)
            ->patch(route('dashboard.warehouse-items.activate', $item))
            ->assertRedirect();

        $this->assertTrue($item->fresh()->isActive());
    }

    public function test_search_matches_the_item_name_or_its_category_and_rejects_a_duplicate_name(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        WarehouseItem::factory()->create(['name' => 'حليب أطفال', 'category' => 'أغذية']);
        WarehouseItem::factory()->create(['name' => 'بطانيات', 'category' => 'إيواء']);

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-items.index', ['q' => 'أغذية']))
            ->assertOk()
            ->assertSee('حليب أطفال')
            ->assertDontSee('بطانيات');

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-items.store'), [
                'name' => 'حليب أطفال',
                'category' => 'أغذية',
                'unit' => WarehouseItem::UNIT_CARTON,
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame(2, WarehouseItem::query()->count());
    }

    public function test_editors_board_members_and_guests_cannot_open_the_warehouse(): void
    {
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $board = User::factory()->create(['role' => User::ROLE_BOARD_MEMBER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('dashboard.warehouse-items.index').'"', false);

        $this->actingAs($editor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('dashboard.warehouse-items.index'), false);

        $this->actingAs($editor)->get(route('dashboard.warehouse-items.index'))->assertForbidden();
        $this->actingAs($board)->get(route('dashboard.warehouse-items.index'))->assertForbidden();

        auth()->logout();

        $this->get(route('dashboard.warehouse-items.index'))->assertRedirect(route('login'));
    }
}
