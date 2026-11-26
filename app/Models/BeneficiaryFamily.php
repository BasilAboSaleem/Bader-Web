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

    /**
     * Gaza Strip localities for current and original residence, grouped by governorate.
     * The first key of each group is the governorate itself, so families already stored
     * against that value stay valid.
     *
     * @var array<string, list<string>>
     */
    public const AREA_GROUPS = [
        'north_gaza' => ['north_gaza', 'jabalia', 'jabalia_camp', 'beit_lahia', 'beit_hanoun', 'umm_al_nasr'],
        'gaza' => ['gaza', 'beach_camp', 'shujaia', 'zaytoun', 'tuffah', 'daraj', 'sabra', 'rimal', 'sheikh_radwan', 'nasr', 'tal_al_hawa', 'sheikh_ajleen'],
        'middle_area' => ['deir_al_balah', 'deir_al_balah_camp', 'zawayda', 'musaddar', 'wadi_salqa', 'nuseirat', 'nuseirat_camp', 'bureij', 'bureij_camp', 'maghazi', 'maghazi_camp', 'zahra', 'mughraqa', 'wadi_gaza'],
        'khan_younis' => ['khan_younis', 'khan_younis_camp', 'bani_suheila', 'abasan_kabira', 'abasan_jadida', 'khuzaa', 'qarara', 'fukhari', 'qizan_najjar', 'mawasi_khan_younis'],
        'rafah' => ['rafah', 'rafah_camp', 'tal_sultan', 'shokat_al_sufi', 'bayuk', 'mawasi_rafah'],
    ];

    /**
     * @return list<string>
     */
    public static function areaKeys(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::AREA_GROUPS))));
    }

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
