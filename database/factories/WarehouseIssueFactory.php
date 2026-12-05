<?php

namespace Database\Factories;

use App\Models\WarehouseIssue;
use App\Models\WarehouseItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarehouseIssue>
 */
class WarehouseIssueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'warehouse_item_id' => WarehouseItem::factory(),
            'quantity' => 1,
            'issued_on' => now()->toDateString(),
            'recipient' => 'لجنة الحي',
            'manager_name' => 'أحمد محمد',
            'manager_phone' => '0599000000',
            'beneficiaries_count' => 10,
        ];
    }
}
