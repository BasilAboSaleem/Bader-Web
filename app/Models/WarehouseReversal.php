<?php

namespace App\Models;

use Database\Factories\WarehouseReversalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A correction of one warehouse receipt or issue. The original movement stays in the record.
 * Reversing a receipt removes its quantity from the balance, and reversing an issue puts it back.
 */
class WarehouseReversal extends Model
{
    /** @use HasFactory<WarehouseReversalFactory> */
    use HasFactory;

    protected $fillable = [
        'warehouse_item_id',
        'warehouse_receipt_id',
        'warehouse_issue_id',
        'quantity',
        'reversed_on',
        'reason',
        'reversed_by',
        'reversal_number',
    ];

    protected static function booted(): void
    {
        static::created(function (WarehouseReversal $reversal): void {
            if (filled($reversal->reversal_number)) {
                return;
            }

            $reversal->forceFill([
                'reversal_number' => (string) $reversal->id,
            ])->saveQuietly();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'reversed_on' => 'date',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(WarehouseItem::class, 'warehouse_item_id');
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(WarehouseReceipt::class, 'warehouse_receipt_id');
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(WarehouseIssue::class, 'warehouse_issue_id');
    }

    public function correctsReceipt(): bool
    {
        return $this->warehouse_receipt_id !== null;
    }
}
