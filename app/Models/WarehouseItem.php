<?php

namespace App\Models;

use Database\Factories\WarehouseItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A stock item in the association warehouse. This record stands alone and is not tied to families,
 * sponsorships, or beneficiary files. The unit is chosen once and is not changed afterwards.
 */
class WarehouseItem extends Model
{
    /** @use HasFactory<WarehouseItemFactory> */
    use HasFactory;

    public const UNIT_PIECE = 'piece';

    public const UNIT_CARTON = 'carton';

    public const UNIT_BAG = 'bag';

    public const UNIT_PARCEL = 'parcel';

    public const UNIT_KILOGRAM = 'kilogram';

    public const UNIT_LITER = 'liter';

    public const UNIT_SET = 'set';

    public const UNITS = [
        self::UNIT_PIECE,
        self::UNIT_CARTON,
        self::UNIT_BAG,
        self::UNIT_PARCEL,
        self::UNIT_KILOGRAM,
        self::UNIT_LITER,
        self::UNIT_SET,
    ];

    protected $fillable = [
        'name',
        'category',
        'unit',
        'deactivated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deactivated_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('deactivated_at');
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(WarehouseReceipt::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(WarehouseIssue::class);
    }

    public function receiptReversals(): HasMany
    {
        return $this->hasMany(WarehouseReversal::class)->whereNotNull('warehouse_receipt_id');
    }

    public function issueReversals(): HasMany
    {
        return $this->hasMany(WarehouseReversal::class)->whereNotNull('warehouse_issue_id');
    }

    public function scopeWithOnHand(Builder $query): Builder
    {
        return $query
            ->withSum('receipts', 'quantity')
            ->withSum('receiptReversals', 'quantity')
            ->withSum('issues', 'quantity')
            ->withSum('issueReversals', 'quantity');
    }

    public function onHandAmount(): float
    {
        if (! array_key_exists('receipts_sum_quantity', $this->attributes)) {
            return $this->freshOnHandAmount();
        }

        return round(
            (float) ($this->receipts_sum_quantity ?? 0)
            - (float) ($this->receipt_reversals_sum_quantity ?? 0)
            - (float) ($this->issues_sum_quantity ?? 0)
            + (float) ($this->issue_reversals_sum_quantity ?? 0),
            3
        );
    }

    public function freshOnHandAmount(): float
    {
        return round(
            (float) $this->receipts()->sum('quantity')
            - (float) $this->receiptReversals()->sum('quantity')
            - (float) $this->issues()->sum('quantity')
            + (float) $this->issueReversals()->sum('quantity'),
            3
        );
    }

    public function onHandQuantity(): string
    {
        return WarehouseReceipt::formatQuantity($this->onHandAmount());
    }
}
