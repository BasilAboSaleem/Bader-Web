<?php

namespace App\Models;

use Database\Factories\BeneficiaryAppealFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BeneficiaryAppeal extends Model
{
    /** @use HasFactory<BeneficiaryAppealFactory> */
    use HasFactory;

    public const STATUS_WAITING = 'waiting';

    public const STATUS_FIELD_RESEARCH = 'field_research';

    public const STATUS_DISBURSED = 'disbursed';

    public const STATUS_REJECTED = 'rejected';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_WAITING,
        self::STATUS_FIELD_RESEARCH,
        self::STATUS_DISBURSED,
        self::STATUS_REJECTED,
    ];

    /** @var list<string> */
    public const NEEDS = [
        'tarp',
        'tent',
        'food_parcel',
        'hygiene_parcel',
        'baby_supplies',
        'winter_clothing',
        'bedding',
        'cash',
        'medicine',
        'other',
    ];

    protected $fillable = [
        'beneficiary_family_id',
        'appealed_on',
        'need',
        'needs',
        'status',
        'disbursement',
        'disbursed_on',
        'rejection_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'appealed_on' => 'date',
            'disbursed_on' => 'date',
            'needs' => 'array',
        ];
    }

    /**
     * @return list<string>
     */
    public function selectedNeeds(): array
    {
        $needs = array_values(array_filter(
            is_array($this->needs) ? $this->needs : [],
            fn (mixed $need): bool => is_string($need) && $need !== '',
        ));

        if ($needs !== []) {
            return $needs;
        }

        return filled($this->need) ? [$this->need] : [];
    }

    public function needLabel(): string
    {
        $separator = app()->getLocale() === 'ar' ? '، ' : ', ';

        return collect($this->selectedNeeds())
            ->map(fn (string $need): string => __('beneficiaries.appeal.need.'.$need))
            ->implode($separator);
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(BeneficiaryFamily::class, 'beneficiary_family_id');
    }

    public function isBenefit(): bool
    {
        return $this->status === self::STATUS_DISBURSED;
    }
}
