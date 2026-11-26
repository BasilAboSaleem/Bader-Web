<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class BeneficiaryProjectFamily extends Pivot
{
    public const RECEIPT_WAITING = 'waiting';

    public const RECEIPT_RECEIVED = 'received';

    public const RECEIPT_ABSENT = 'absent';

    /** @var list<string> */
    public const RECEIPT_STATUSES = [
        self::RECEIPT_WAITING,
        self::RECEIPT_RECEIVED,
        self::RECEIPT_ABSENT,
    ];

    public $incrementing = true;

    protected $table = 'beneficiary_project_families';

    protected $fillable = [
        'beneficiary_project_id',
        'beneficiary_family_id',
        'receipt_status',
        'receipt_date',
        'receipt_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(BeneficiaryProject::class, 'beneficiary_project_id');
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(BeneficiaryFamily::class, 'beneficiary_family_id');
    }
}
