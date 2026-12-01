<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An in-app reminder that a prepaid sponsorship is near its planned end, or already past it.
 * sponsorship_id is a plain index so this table can be added without changing sponsorship rows.
 */
class SponsorshipNotice extends Model
{
    protected $fillable = [
        'sponsorship_id',
        'planned_ended_at',
        'read_at',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planned_ended_at' => 'date',
            'read_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function sponsorship(): BelongsTo
    {
        return $this->belongsTo(Sponsorship::class);
    }
}
