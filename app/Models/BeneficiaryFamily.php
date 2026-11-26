<?php

namespace App\Models;

use Database\Factories\BeneficiaryFamilyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BeneficiaryFamily extends Model
{
    /** @use HasFactory<BeneficiaryFamilyFactory> */
    use HasFactory;

    /** @var list<string> */
    public const FAMILY_TYPES = ['married', 'widow', 'divorced', 'single', 'child_headed'];

    /** @var list<string> */
    public const RESIDENCE_STATUSES = ['displaced', 'resident'];

    /** @var list<string> */
    public const DISPLACEMENT_TYPES = ['shelter', 'outside_shelter', 'resident'];

    /** @var list<string> */
    public const AREAS = ['north_gaza', 'gaza', 'deir_al_balah', 'khan_younis', 'rafah'];

    protected $fillable = [
        'head_name',
        'national_id',
        'wife_name',
        'wife_national_id',
        'family_type',
        'family_size',
        'phone',
        'residence_status',
        'area',
        'shelter',
        'displacement_type',
        'original_residence',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'family_size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (BeneficiaryFamily $family): void {
            $family->projects()->detach();
            $family->appeals()->delete();
        });
    }

    public function scopeMatching(Builder $query, string $term): Builder
    {
        $term = self::searchTerm($term);

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('head_name', 'like', '%'.$term.'%')
                ->orWhere('wife_name', 'like', '%'.$term.'%')
                ->orWhere('national_id', 'like', '%'.$term.'%')
                ->orWhere('wife_national_id', 'like', '%'.$term.'%');
        });
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(BeneficiaryAppeal::class)->orderByDesc('appealed_on')->orderByDesc('id');
    }

    public function benefits(): HasMany
    {
        return $this->hasMany(BeneficiaryAppeal::class)
            ->where('status', BeneficiaryAppeal::STATUS_DISBURSED)
            ->orderByDesc('disbursed_on')
            ->orderByDesc('id');
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(
            BeneficiaryProject::class,
            'beneficiary_project_families',
            'beneficiary_family_id',
            'beneficiary_project_id',
        )->using(BeneficiaryProjectFamily::class)
            ->withPivot(['receipt_status', 'receipt_date', 'receipt_note'])
            ->withTimestamps();
    }

    /**
     * People in this household whose name or national ID contains the search term.
     *
     * @return list<'head'|'wife'>
     */
    public function matchedRoles(string $term): array
    {
        $term = self::searchTerm($term);

        if ($term === '') {
            return [];
        }

        $roles = [];

        if ($this->contains($this->head_name, $term) || $this->contains($this->national_id, $term)) {
            $roles[] = 'head';
        }

        if ($this->contains($this->wife_name, $term) || $this->contains($this->wife_national_id, $term)) {
            $roles[] = 'wife';
        }

        return $roles;
    }

    public static function searchTerm(string $term): string
    {
        return str_replace(['%', '_'], '', trim($term));
    }

    private function contains(?string $value, string $term): bool
    {
        return $value !== null && $value !== '' && mb_stripos($value, $term) !== false;
    }
}
