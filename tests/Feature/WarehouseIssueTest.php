<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WarehouseIssue;
use App\Models\WarehouseItem;
use App\Models\WarehouseReceipt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WarehouseIssueTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_issue_deducts_only_the_entered_quantity_and_keeps_the_roster_as_a_file(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = WarehouseItem::factory()->create(['name' => 'شوادر', 'unit' => WarehouseItem::UNIT_PIECE]);
        WarehouseReceipt::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 10,
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-issues.store'), [
                'warehouse_item_id' => $item->id,
                'quantity' => 4,
                'issued_on' => '2026-11-29',
                'recipient' => 'لجنة الشجاعية',
                'manager_name' => 'خالد يوسف',
                'manager_phone' => '0599111222',
                'beneficiaries_count' => 25,
                'notes' => 'صرف عاجل للخيام',
                'roster' => UploadedFile::fake()->create('كشف.xlsx', 20, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            ])
            ->assertRedirect();

        $issue = WarehouseIssue::query()->sole();
        $this->assertSame(4.0, (float) $issue->quantity);
        $this->assertSame((string) $issue->id, $issue->issue_number);
        $this->assertSame('صرف عاجل للخيام', $issue->notes);
        $this->assertSame('كشف.xlsx', $issue->roster_name);
        Storage::disk('local')->assertExists($issue->roster_path);

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-items.show', $item))
            ->assertOk()
            ->assertSee('6')
            ->assertSee('لجنة الشجاعية');

        $this->actingAs($admin)
            ->get(route('dashboard.warehouse-issues.show', $issue))
            ->assertOk()
            ->assertSee('href="'.route('dashboard.warehouse-issues.index').'"', false)
            ->assertSee((string) $issue->id)
            ->assertSee('خالد يوسف')
            ->assertSee('صرف عاجل للخيام')
            ->assertSee('كشف.xlsx');

        $download = $this->actingAs($admin)
            ->get(route('dashboard.warehouse-issues.roster', $issue))
            ->assertOk();
        $this->assertStringContainsString(rawurlencode('كشف.xlsx'), (string) $download->headers->get('content-disposition'));
    }

    public function test_an_issue_cannot_exceed_the_balance_or_use_a_stopped_item(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $item = WarehouseItem::factory()->create();
        WarehouseReceipt::factory()->create([
            'warehouse_item_id' => $item->id,
            'quantity' => 3,
        ]);
        $stopped = WarehouseItem::factory()->stopped()->create();
        WarehouseReceipt::factory()->create([
            'warehouse_item_id' => $stopped->id,
            'quantity' => 5,
        ]);

        $payload = [
            'warehouse_item_id' => $item->id,
            'quantity' => 4,
            'issued_on' => now()->toDateString(),
            'recipient' => 'جهة',
            'manager_name' => 'مدير',
            'manager_phone' => '0599000000',
            'beneficiaries_count' => 1,
            'roster' => UploadedFile::fake()->create('زيادة.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ];

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-issues.store'), $payload)
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, WarehouseIssue::query()->count());
        $this->assertCount(0, Storage::disk('local')->allFiles('warehouse-issues'));

        $this->actingAs($admin)
            ->post(route('dashboard.warehouse-issues.store'), [
                ...$payload,
                'warehouse_item_id' => $stopped->id,
                'quantity' => 1,
                'roster' => null,
            ])
            ->assertSessionHasErrors('warehouse_item_id');

        $this->actingAs($editor)->get(route('dashboard.warehouse-issues.index'))->assertForbidden();

        auth()->logout();

        $this->get(route('dashboard.warehouse-issues.index'))->assertRedirect(route('login'));
    }
}
