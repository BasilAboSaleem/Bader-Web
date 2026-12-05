<?php

namespace App\Models;

use Database\Factories\WarehouseIssueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One outbound delivery of a warehouse item. The quantity is deducted from the stock balance.
 * The roster file is evidence only and never changes the quantity. Names are stored as text,
 * not as links to people or families elsewhere in the system.
 */
class WarehouseIssue extends Model
{
    /** @use HasFactory<WarehouseIssueFactory> */
    use HasFactory;

    protected $fillable = [
        'warehouse_item_id',
        'quantity',
        'issued_on',
        'recipient',
        'manager_name',
        'manager_phone',
        'beneficiaries_count',
        'notes',
        'issue_number',
        'roster_path',
        'roster_name',
    ];

    protected static function booted(): void
    {
        static::created(function (WarehouseIssue $issue): void {
            if (filled($issue->issue_number)) {
                return;
            }

            $issue->forceFill([
                'issue_number' => (string) $issue->id,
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
            'issued_on' => 'date',
            'beneficiaries_count' => 'integer',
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
}
