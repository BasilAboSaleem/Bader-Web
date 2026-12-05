<?php

namespace App\Support;

use App\Models\BeneficiaryAppeal;
use App\Models\BeneficiaryFamily;
use App\Models\BeneficiaryProjectFamily;
use Illuminate\Support\Collection;

/**
 * Families who received one kind of aid, either from a disbursed individual
 * appeal or from an internal project where receipt was confirmed.
 */
final class BeneficiaryBenefitReport
{
    /**
     * @return Collection<int, array{family: BeneficiaryFamily, notes: string}>
     */
    public static function rows(string $need): Collection
    {
        /** @var array<int, list<string>> $notes */
        $notes = [];

        BeneficiaryAppeal::query()
            ->with('family')
            ->where('status', BeneficiaryAppeal::STATUS_DISBURSED)
            ->where(function ($query) use ($need): void {
                $query->whereJsonContains('needs', $need)->orWhere('need', $need);
            })
            ->orderBy('id')
            ->get()
            ->each(function (BeneficiaryAppeal $appeal) use ($need, &$notes): void {
                $family = $appeal->family;

                if (! $family instanceof BeneficiaryFamily || ! in_array($need, $appeal->selectedNeeds(), true)) {
                    return;
                }

                $text = trim((string) $appeal->disbursement);

                if ($text !== '') {
                    $notes[$family->id][] = $text;
                } else {
                    $notes[$family->id] ??= [];
                }
            });

        BeneficiaryProjectFamily::query()
            ->with(['family', 'project'])
            ->where('receipt_status', BeneficiaryProjectFamily::RECEIPT_RECEIVED)
            ->whereHas('project', function ($query) use ($need): void {
                $query->whereJsonContains('needs', $need);
            })
            ->orderBy('id')
            ->get()
            ->each(function (BeneficiaryProjectFamily $row) use ($need, &$notes): void {
                $family = $row->family;
                $project = $row->project;

                if (! $family instanceof BeneficiaryFamily || $project === null || ! in_array($need, $project->selectedNeeds(), true)) {
                    return;
                }

                $text = trim((string) $project->shared_receipt_note);

                if ($text !== '') {
                    $notes[$family->id][] = $text;
                } else {
                    $notes[$family->id] ??= [];
                }
            });

        if ($notes === []) {
            return collect();
        }

        return BeneficiaryFamily::query()
            ->whereIn('id', array_keys($notes))
            ->orderBy('head_name')
            ->get()
            ->map(fn (BeneficiaryFamily $family): array => [
                'family' => $family,
                'notes' => implode(' | ', $notes[$family->id] ?? []),
            ])
            ->values();
    }

    /**
     * @param  Collection<int, array{family: BeneficiaryFamily, notes: string}>  $rows
     * @return list<list<string>>
     */
    public static function summary(Collection $rows): array
    {
        return $rows->map(fn (array $row): array => [
            $row['family']->head_name,
            $row['family']->national_id,
            (string) ($row['family']->phone ?? ''),
            $row['notes'],
        ])->all();
    }

    /**
     * @param  Collection<int, array{family: BeneficiaryFamily, notes: string}>  $rows
     * @return list<list<string>>
     */
    public static function detail(Collection $rows): array
    {
        return $rows->map(function (array $row): array {
            $family = $row['family'];

            return [
                ...self::familyValues($family),
                $row['notes'],
            ];
        })->all();
    }

    /**
     * @return list<string>
     */
    public static function summaryHeaders(): array
    {
        return [
            __('beneficiaries.head_name'),
            __('beneficiaries.national_id'),
            __('beneficiaries.phone'),
            __('beneficiary_reports.notes'),
        ];
    }

    /**
     * The beneficiary file columns used by the detailed benefit report, without the notes column.
     *
     * @return list<string>
     */
    public static function familyHeaders(): array
    {
        return [
            __('beneficiaries.head_name'),
            __('beneficiaries.national_id'),
            __('beneficiaries.phone'),
            __('beneficiaries.wife_name'),
            __('beneficiaries.wife_national_id'),
            __('beneficiaries.family_type'),
            __('beneficiaries.family_size'),
            __('beneficiaries.residence_status'),
            __('beneficiaries.area'),
            __('beneficiaries.shelter'),
            __('beneficiaries.displacement_type'),
            __('beneficiaries.original_residence'),
        ];
    }

    /**
     * @return list<string>
     */
    public static function familyValues(BeneficiaryFamily $family): array
    {
        return [
            $family->head_name,
            $family->national_id,
            (string) ($family->phone ?? ''),
            (string) ($family->wife_name ?? ''),
            (string) ($family->wife_national_id ?? ''),
            self::label($family->family_type, 'beneficiaries.family_type.'),
            $family->family_size === null ? '' : (string) $family->family_size,
            self::label($family->residence_status, 'beneficiaries.residence_status.'),
            self::label($family->area, 'beneficiaries.area.'),
            (string) ($family->shelter ?? ''),
            self::label($family->displacement_type, 'beneficiaries.displacement_type.'),
            self::label($family->original_residence, 'beneficiaries.area.'),
        ];
    }

    /**
     * @return list<string>
     */
    public static function detailHeaders(): array
    {
        return [
            ...self::familyHeaders(),
            __('beneficiary_reports.notes'),
        ];
    }

    private static function label(?string $value, string $prefix): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $key = $prefix.$value;
        $label = __($key);

        return $label === $key ? $value : $label;
    }
}
