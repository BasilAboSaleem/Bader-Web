<?php

namespace Database\Factories;

use App\Models\WarehouseItem;
use App\Models\WarehouseReceipt;
use App\Models\WarehouseReversal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarehouseReversal>
 */
class WarehouseReversalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'warehouse_issue_id' => null,
            'quantity' => 1,
            'reversed_on' => now()->toDateString(),
            'reason' => 'كمية مسجّلة بالخطأ',
            'reversed_by' => 'أحمد محمد',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (WarehouseReversal $reversal): void {
            if ($reversal->warehouse_receipt_id !== null || $reversal->warehouse_issue_id !== null) {
                return;
            }

            $receipt = WarehouseReceipt::factory()->create([
                'warehouse_item_id' => $reversal->warehouse_item_id ?? WarehouseItem::factory(),
            ]);
            $reversal->warehouse_item_id = $receipt->warehouse_item_id;
            $reversal->warehouse_receipt_id = $receipt->id;
            $reversal->quantity = $receipt->quantity;
        });
    }
}
