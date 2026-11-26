<?php

namespace App\Models;

use Database\Factories\BeneficiaryProjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BeneficiaryProject extends Model
{
    /** @use HasFactory<BeneficiaryProjectFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'drive_url',
        'note',
        'started_on',
        'ended_on',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'ended_on' => 'date',
        ];
    }

    public function isClosed(): bool
    {
        return $this->ended_on !== null;
    }

    protected static function booted(): void
    {
        static::deleting(function (BeneficiaryProject $project): void {
            $project->families()->detach();
        });
    }

    public function families(): BelongsToMany
    {
        return $this->belongsToMany(
            BeneficiaryFamily::class,
            'beneficiary_project_families',
            'beneficiary_project_id',
            'beneficiary_family_id',
        )->using(BeneficiaryProjectFamily::class)
            ->withPivot(['receipt_status', 'receipt_date', 'receipt_note'])
            ->withTimestamps();
    }
}
