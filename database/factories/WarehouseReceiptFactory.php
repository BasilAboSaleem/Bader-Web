<?php

namespace Database\Factories;

use App\Models\WarehouseItem;
use App\Models\WarehouseReceipt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarehouseReceipt>
 */
class WarehouseReceiptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'warehouse_item_id' => WarehouseItem::factory(),
            'quantity' => 10,
            'received_on' => now()->toDateString(),
            'supplier' => 'مورد محلي',
            'document_number' => null,
            'notes' => null,
            'received_by' => 'أمين المخزن',
        ];
    }
}
