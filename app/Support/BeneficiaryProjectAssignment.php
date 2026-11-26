<?php

namespace App\Support;

use App\Models\BeneficiaryFamily;
use App\Models\BeneficiaryProject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Matches pasted or uploaded national IDs to families already in the registry.
 * Unknown IDs are reported and never create a family. Existing links are left unchanged.
 */
final class BeneficiaryProjectAssignment
{
    public const MAX_IDS = 2000;

    /** @var list<string> */
    private const ID_HEADERS = ['رقم الهوية', 'رقم هوية الزوجة', 'الهوية'];

    /**
     * @return array{
     *     token: string,
     *     project_id: int,
     *     attach: list<array{family_id: int, name: string, national_id: string, matched_as: string}>,
     *     missing: list<string>,
     *     already: list<array{family_id: int, name: string, national_id: string}>
     * }
     */
    public static function inspect(BeneficiaryProject $project, string $pasted, ?UploadedFile $file): array
    {
        $submitted = self::idsFromText($pasted);

        if ($file !== null) {
            $submitted = array_merge($submitted, self::idsFromFile($file));
        }

        $submitted = self::uniqueIds($submitted);

        if ($submitted === []) {
            throw ValidationException::withMessages([
                'national_ids' => __('beneficiary_projects.empty_ids'),
            ]);
        }

        if (count($submitted) > self::MAX_IDS) {
            throw ValidationException::withMessages([
                'national_ids' => __('beneficiary_projects.too_many', ['max' => self::MAX_IDS]),
            ]);
        }

        $lookupIds = [];

        foreach ($submitted as $id) {
            foreach (PalestinianNationalId::lookupKeys($id) as $key) {
                $lookupIds[$key] = $key;
            }
        }

        $lookupIds = array_values($lookupIds);

        $families = $lookupIds === []
            ? collect()
            : BeneficiaryFamily::query()
                ->where(function ($query) use ($lookupIds): void {
                    $query->whereIn('national_id', $lookupIds)
                        ->orWhereIn('wife_national_id', $lookupIds);
                })
                ->get();

        $byId = [];

        foreach ($families as $family) {
            foreach (PalestinianNationalId::lookupKeys($family->national_id) as $key) {
                $byId[$key] = ['family' => $family, 'matched_as' => 'head'];
            }

            if ($family->wife_national_id) {
                foreach (PalestinianNationalId::lookupKeys($family->wife_national_id) as $key) {
                    $byId[$key] = ['family' => $family, 'matched_as' => 'wife'];
                }
            }
        }

        $linked = $project->families()->pluck('beneficiary_families.id')->flip();
        $seenFamilies = [];
        $attach = [];
        $missing = [];
        $already = [];

        foreach ($submitted as $id) {
            $match = null;

            foreach (PalestinianNationalId::lookupKeys($id) as $key) {
                if (isset($byId[$key])) {
                    $match = $byId[$key];
                    break;
                }
            }

            if ($match === null) {
                $missing[] = $id;

                continue;
            }

            /** @var BeneficiaryFamily $family */
            $family = $match['family'];

            if (isset($seenFamilies[$family->id])) {
                continue;
            }

            $seenFamilies[$family->id] = true;
            $person = $match['matched_as'] === 'wife' ? ($family->wife_name ?: $family->head_name) : $family->head_name;

            if ($linked->has($family->id)) {
                $already[] = [
                    'family_id' => $family->id,
                    'name' => $person,
                    'national_id' => $id,
                ];

                continue;
            }

            $attach[] = [
                'family_id' => $family->id,
                'name' => $person,
                'national_id' => $id,
                'matched_as' => $match['matched_as'],
            ];
        }

        return [
            'token' => Str::random(40),
            'project_id' => $project->id,
            'attach' => $attach,
            'missing' => $missing,
            'already' => $already,
        ];
    }

    /**
     * @param  list<int>  $familyIds
     */
    public static function store(BeneficiaryProject $project, array $familyIds): int
    {
        $familyIds = array_values(array_unique(array_map(intval(...), $familyIds)));

        if ($familyIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($project, $familyIds): int {
            $valid = BeneficiaryFamily::query()->whereIn('id', $familyIds)->pluck('id');
            $before = $project->families()->whereIn('beneficiary_families.id', $valid)->pluck('beneficiary_families.id');
            $project->families()->syncWithoutDetaching($valid->all());

            return $valid->diff($before)->count();
        });
    }

    /**
     * @return list<string>
     */
    private static function idsFromText(string $pasted): array
    {
        $parts = preg_split('/[\s,;،]+/u', $pasted, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_map(fn (string $part): string => self::normalizeId($part), $parts);
    }

    /**
     * @return list<string>
     */
    private static function idsFromFile(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        try {
            $rows = SimpleSpreadsheet::read($file->getRealPath(), $extension);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'file' => __('beneficiary_projects.unreadable'),
            ]);
        }

        if ($rows === []) {
            return [];
        }

        $column = 0;
        $start = 0;
        $headerIndex = self::headerColumn($rows[0]);

        if ($headerIndex !== null) {
            $column = $headerIndex;
            $start = 1;
        }

        $ids = [];

        foreach (array_slice($rows, $start) as $row) {
            $value = self::normalizeId((string) ($row[$column] ?? ''));

            if ($value !== '') {
                $ids[] = $value;
            }
        }

        return $ids;
    }

    /**
     * @param  list<string>  $row
     */
    private static function headerColumn(array $row): ?int
    {
        foreach ($row as $index => $cell) {
            $label = preg_replace('/\s+/u', ' ', trim((string) $cell)) ?? '';
            $label = ltrim($label, "\u{FEFF}");

            if (in_array($label, self::ID_HEADERS, true)) {
                return (int) $index;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function uniqueIds(array $ids): array
    {
        $unique = [];

        foreach ($ids as $id) {
            if ($id === '' || isset($unique[$id])) {
                continue;
            }

            $unique[$id] = $id;
        }

        return array_values($unique);
    }

    private static function normalizeId(string $value): string
    {
        return preg_replace('/\s+/u', '', PalestinianNationalId::digits($value)) ?? '';
    }
}
