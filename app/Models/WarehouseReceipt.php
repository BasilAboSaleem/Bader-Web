<?php

namespace App\Models;

use Database\Factories\WarehouseReceiptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One inbound delivery of a warehouse item. The quantity is the source of the stock balance.
 * received_by is the person's name as written on the delivery, not a link to a user account.
 */
class WarehouseReceipt extends Model
{
    /** @use HasFactory<WarehouseReceiptFactory> */
    use HasFactory;

    protected $fillable = [
        'warehouse_item_id',
        'quantity',
        'received_on',
        'supplier',
        'document_number',
        'notes',
        'received_by',
    ];

    protected static function booted(): void
    {
        static::created(function (WarehouseReceipt $receipt): void {
            if (filled($receipt->document_number)) {
                return;
            }

            $receipt->forceFill([
                'document_number' => self::referenceFor($receipt->id),
            ])->saveQuietly();
        });
    }

    public static function referenceFor(int $id): string
    {
        return (string) $id;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'received_on' => 'date',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(WarehouseItem::class, 'warehouse_item_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(WarehouseReversal::class);
    }

    public static function formatQuantity(mixed $quantity): string
    {
        $formatted = number_format((float) $quantity, 3, '.', '');

        if (! str_contains($formatted, '.')) {
            return $formatted;
        }

        return rtrim(rtrim($formatted, '0'), '.');
    }
}
