<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A case left out of one month's finance report. The payment rows stay stored.
 */
class FinanceReportExclusion extends Model
{
    protected $fillable = [
        'orphan_family_id',
        'period_year',
        'period_month',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'period_month' => 'integer',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(OrphanFamily::class, 'orphan_family_id');
    }
}
