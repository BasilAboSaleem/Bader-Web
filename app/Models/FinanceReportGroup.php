<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A named finance report, such as one sponsoring organization.
 * Membership decides which cases appear when that report is chosen.
 */
class FinanceReportGroup extends Model
{
    protected $fillable = [
        'name',
    ];

    public function families(): BelongsToMany
    {
        return $this->belongsToMany(OrphanFamily::class, 'finance_report_group_families')
            ->withTimestamps();
    }
}
