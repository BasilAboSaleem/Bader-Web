<?php

namespace App\Support;

use App\Models\BeneficiaryAppeal;
use App\Models\BeneficiaryFamily;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Reads a beneficiary or appeal workbook, reports every incomplete row, and inserts only new families.
 * An existing national ID is reported as already registered and is never overwritten.
 */
final class BeneficiaryImport
{
    public const MAX_ROWS = 2000;

    /**
     * Family columns shared by the beneficiary sheet and the appeal sheet.
     *
     * @var array<string, string>
     */
    public const COLUMNS = [
        'head_name' => 'اسم رب الأسرة',
        'wife_name' => 'اسم الزوجة',
        'wife_national_id' => 'رقم هوية الزوجة',
        'national_id' => 'رقم الهوية',
        'family_type' => 'نوع الأسرة',
        'family_size' => 'حجم الأسرة',
        'phone' => 'الهاتف',
        'residence_status' => 'حالة الإقامة',
        'area' => 'المنطقة',
        'shelter' => 'مركز الإيواء',
        'displacement_type' => 'نوع النزوح',
        'original_residence' => 'مكان الإقامة الأصلي',
    ];

    /**
     * Appeal columns on the individual-appeal workbook. A beneficiary sheet omits them.
     *
     * @var array<string, string>
     */
    public const APPEAL_COLUMNS = [
        'appealed_on' => 'تاريخ المناشدة',
        'need' => 'الاحتياج المطلوب',
        'status' => 'حالة الطلب',
        'disbursement' => 'ما تم صرفه',
        'disbursed_on' => 'تاريخ الصرف',
        'rejection_reason' => 'سبب الرفض',
    ];

    /**
     * @return array{token: string, create: list<array<string, mixed>>, link: list<array<string, mixed>>, reject: list<array<string, mixed>>}
     */
    public static function inspect(UploadedFile $file): array
    {
        $matrix = self::matrix($file);
        $header = array_shift($matrix);
        $columns = self::headerIndexes(is_array($header) ? $header : []);

        if (! isset($columns['head_name'], $columns['national_id'])) {
            throw ValidationException::withMessages(['file' => __('beneficiaries.import.missing_columns')]);
        }

        if (count($matrix) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => __('beneficiaries.import.too_many_rows', ['max' => self::MAX_ROWS])]);
        }

        $families = BeneficiaryFamily::query()->get();
        $byHead = $families->keyBy('national_id');
        $byWife = $families->filter(fn (BeneficiaryFamily $family): bool => filled($family->wife_national_id))->keyBy('wife_national_id');
        $seen = [];
        $create = [];
        $link = [];
        $reject = [];

        foreach ($matrix as $offset => $row) {
            $line = $offset + 2;
            $parsed = self::parseRow($row, $columns);
            $reasons = $parsed['reasons'];
            $data = $parsed['data'];
            $nationalId = $data['national_id'] ?? '';

            if ($nationalId !== '' && isset($seen[$nationalId])) {
                $reasons[] = __('beneficiaries.import.duplicate_in_file');
            }

            if ($reasons !== []) {
                $reject[] = self::rejectedRow($line, $data, $parsed['appeal'], $reasons);

                continue;
            }

            $seen[$nationalId] = true;
            $existing = $byHead->get($nationalId);

            if ($existing instanceof BeneficiaryFamily) {
                $link[] = [
                    'line' => $line,
                    'name' => $existing->head_name,
                    'national_id' => $nationalId,
                    'family_id' => $existing->id,
                    'differences' => self::differences($existing, $data),
                    'appeal' => $parsed['appeal'],
                ];

                continue;
            }

            $wifeId = $data['wife_national_id'];
            $wifeBelongsElsewhere = filled($wifeId)
                && $wifeId !== $nationalId
                && ($byHead->has($wifeId) || $byWife->has($wifeId) || isset($seen[$wifeId]));

            if ($byWife->has($nationalId) || $wifeBelongsElsewhere) {
                $reject[] = self::rejectedRow($line, $data, $parsed['appeal'], [__('beneficiaries.import.id_belongs_to_another_family')]);
                unset($seen[$nationalId]);

                continue;
            }

            $create[] = ['line' => $line, 'data' => $data, 'appeal' => $parsed['appeal']];
            if ($data['wife_national_id']) {
                $seen[$data['wife_national_id']] = true;
            }
        }

        return [
            'token' => bin2hex(random_bytes(16)),
            'create' => $create,
            'link' => $link,
            'reject' => $reject,
        ];
    }

    /**
     * Move rejected rows the staff explicitly exempted into the ready list.
     * A row can be exempted only when it still has a name and a national ID,
     * and the ID is not already used by another family or repeated in the file.
     *
     * @param  array{create?: list<array<string, mixed>>, link?: list<array<string, mixed>>, reject?: list<array<string, mixed>>}  $preview
     * @param  array<int, mixed>  $lines
     * @return array{create: list<array<string, mixed>>, link: list<array<string, mixed>>, reject: list<array<string, mixed>>}
     */
    public static function withAcceptedLines(array $preview, array $lines): array
    {
        $wanted = [];

        foreach ($lines as $line) {
            if (is_numeric($line)) {
                $wanted[(int) $line] = true;
            }
        }

        $create = $preview['create'] ?? [];
        $seen = [];

        foreach ($create as $row) {
            $id = (string) ($row['data']['national_id'] ?? '');

            if ($id !== '') {
                $seen[$id] = true;
            }
        }

        $reject = [];

        foreach ($preview['reject'] ?? [] as $row) {
            $id = (string) ($row['data']['national_id'] ?? '');
            $accept = ($row['can_accept'] ?? false) === true
                && isset($wanted[(int) ($row['line'] ?? 0)])
                && $id !== ''
                && ! isset($seen[$id]);

            if (! $accept) {
                $reject[] = $row;

                continue;
            }

            $seen[$id] = true;
            $create[] = [
                'line' => $row['line'],
                'data' => $row['data'],
                'appeal' => $row['appeal'] ?? null,
            ];
        }

        $preview['create'] = $create;
        $preview['reject'] = $reject;

        return $preview;
    }

    /**
     * @param  array{create?: list<array<string, mixed>>, link?: list<array<string, mixed>>}  $preview
     * @return array{count: int, appeals: int}
     */
    public static function store(array $preview): array
    {
        return DB::transaction(function () use ($preview): array {
            $families = 0;
            $appeals = 0;

            foreach ($preview['create'] ?? [] as $row) {
                $data = $row['data'];
                $exists = BeneficiaryFamily::query()
                    ->where('national_id', $data['national_id'])
                    ->orWhere('wife_national_id', $data['national_id'])
                    ->when($data['wife_national_id'], fn ($query) => $query
                        ->orWhere('national_id', $data['wife_national_id'])
                        ->orWhere('wife_national_id', $data['wife_national_id']))
                    ->exists();

                if ($exists) {
                    continue;
                }

                $family = BeneficiaryFamily::create($data);
                $families++;
                $appeals += self::storeAppeal($family, $row['appeal'] ?? null);
            }

            foreach ($preview['link'] ?? [] as $row) {
                $family = BeneficiaryFamily::query()->find($row['family_id'] ?? null);

                if ($family instanceof BeneficiaryFamily) {
                    $appeals += self::storeAppeal($family, $row['appeal'] ?? null);
                }
            }

            return ['count' => $families, 'appeals' => $appeals];
        });
    }

    /**
     * @param  array<string, mixed>|null  $appeal
     */
    private static function storeAppeal(BeneficiaryFamily $family, ?array $appeal): int
    {
        if ($appeal === null) {
            return 0;
        }

        $appeal['needs'] = [$appeal['need']];
        $family->appeals()->create($appeal);

        return 1;
    }

    public static function templateBytes(): string
    {
        return SimpleSpreadsheet::xlsxBytes(array_values(self::COLUMNS), [[
            'خالد أحمد محمد النجار',
            'ليلى حسن عمر النجار',
            '400000014',
            '400000006',
            'أسرة متزوجة',
            '5',
            '0599000111',
            'نازح',
            'رفح',
            'مخيم أرض الصمود',
            'ايواء',
            'شمال غزة',
        ]]);
    }

    /**
     * @return list<list<string>>
     */
    private static function matrix(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));

        if (! in_array($extension, ['xlsx', 'csv', 'txt'], true)) {
            throw ValidationException::withMessages(['file' => __('beneficiaries.import.invalid_type')]);
        }

        try {
            $matrix = SimpleSpreadsheet::read($file->getRealPath(), $extension);
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => __('beneficiaries.import.unreadable')]);
        }

        if ($matrix === []) {
            throw ValidationException::withMessages(['file' => __('beneficiaries.import.empty')]);
        }

        return $matrix;
    }

    /**
     * @param  list<string>  $header
     * @return array<string, int>
     */
    private static function headerIndexes(array $header): array
    {
        $wanted = [];

        foreach ([...self::COLUMNS, ...self::APPEAL_COLUMNS] as $field => $label) {
            $wanted[self::key($label)] = $field;
        }

        $wanted[self::key('مكان الإقامة الحالي')] = 'area';

        $indexes = [];

        foreach ($header as $index => $cell) {
            $field = $wanted[self::key((string) $cell)] ?? null;

            if ($field !== null) {
                $indexes[$field] = (int) $index;
            }
        }

        return $indexes;
    }

    /**
     * @param  list<string>  $row
     * @param  array<string, int>  $columns
     * @return array{data: array<string, mixed>, appeal: array<string, mixed>|null, reasons: list<string>}
     */
    private static function parseRow(array $row, array $columns): array
    {
        $cell = function (string $field) use ($row, $columns): string {
            $index = $columns[$field] ?? null;

            return $index === null ? '' : trim((string) ($row[$index] ?? ''));
        };

        $reasons = [];
        $headName = $cell('head_name');
        $nationalId = self::identity($cell('national_id'));
        $wifeId = self::identity($cell('wife_national_id'));

        if ($headName === '') {
            $reasons[] = __('beneficiaries.import.missing_name');
        }

        if ($cell('national_id') === '') {
            $reasons[] = __('beneficiaries.import.missing_id');
        } elseif ($nationalId === null) {
            $reasons[] = __('palestinian_id.invalid');
            $nationalId = self::looseIdentity($cell('national_id'));
        }

        if ($cell('wife_national_id') !== '' && $wifeId === null) {
            $reasons[] = __('palestinian_id.invalid');
        }

        $familyType = self::mapped($cell('family_type'), self::familyTypes(), __('beneficiaries.import.unknown_family_type'), $reasons);
        $residence = self::mapped($cell('residence_status'), self::residenceStatuses(), __('beneficiaries.import.unknown_residence'), $reasons);
        $area = self::area($cell('area'));
        $origin = self::area($cell('original_residence'));
        $displacement = self::mapped($cell('displacement_type'), self::displacementTypes(), __('beneficiaries.import.unknown_displacement'), $reasons);
        $size = self::size($cell('family_size'));
        $phone = $cell('phone');

        if (mb_strlen($phone) > 30) {
            $reasons[] = __('beneficiaries.import.phone_too_long');
            $phone = '';
        }

        $appeal = self::appeal($cell, $columns, $reasons);

        return [
            'reasons' => $reasons,
            'appeal' => $appeal,
            'data' => [
                'head_name' => $headName,
                'national_id' => $nationalId,
                'wife_name' => $cell('wife_name') ?: null,
                'wife_national_id' => $wifeId,
                'family_type' => $familyType,
                'family_size' => $size,
                'phone' => $phone !== '' ? $phone : null,
                'residence_status' => $residence,
                'area' => $area,
                'shelter' => $cell('shelter') ?: null,
                'displacement_type' => $displacement,
                'original_residence' => $origin,
            ],
        ];
    }

    /**
     * @param  callable(string): string  $cell
     * @param  array<string, int>  $columns
     * @param  list<string>  $reasons
     * @return array<string, mixed>|null
     */
    private static function appeal(callable $cell, array $columns, array &$reasons): ?array
    {
        if (array_intersect(array_keys(self::APPEAL_COLUMNS), array_keys($columns)) === []) {
            return null;
        }

        $values = [];

        foreach (array_keys(self::APPEAL_COLUMNS) as $field) {
            $values[$field] = $cell($field);
        }

        if (implode('', $values) === '') {
            return null;
        }

        $date = self::date($values['appealed_on'], __('beneficiaries.appeal.invalid_date'), $reasons);
        $need = self::mapped($values['need'], self::needs(), __('beneficiaries.appeal.unknown_need'), $reasons);
        $status = $values['status'] === ''
            ? BeneficiaryAppeal::STATUS_WAITING
            : self::mapped($values['status'], self::appealStatuses(), __('beneficiaries.appeal.unknown_status'), $reasons);

        if ($values['appealed_on'] === '') {
            $reasons[] = __('beneficiaries.appeal.missing_date');
        }

        if ($values['need'] === '') {
            $reasons[] = __('beneficiaries.appeal.missing_need');
        }

        $disbursement = $values['disbursement'];
        $disbursedOn = self::date($values['disbursed_on'], __('beneficiaries.appeal.invalid_date'), $reasons);
        $rejection = $values['rejection_reason'];

        if (mb_strlen($disbursement) > 255) {
            $reasons[] = __('beneficiaries.appeal.disbursement_too_long');
            $disbursement = '';
        }

        if (mb_strlen($rejection) > 2000) {
            $reasons[] = __('beneficiaries.appeal.rejection_too_long');
            $rejection = '';
        }

        if ($status === BeneficiaryAppeal::STATUS_DISBURSED) {
            if ($disbursement === '') {
                $reasons[] = __('beneficiaries.appeal.missing_disbursement');
            }

            if ($values['disbursed_on'] === '') {
                $reasons[] = __('beneficiaries.appeal.missing_disbursed_on');
            }
        }

        if ($status === BeneficiaryAppeal::STATUS_REJECTED && $rejection === '') {
            $reasons[] = __('beneficiaries.appeal.missing_rejection');
        }

        if ($date === null || $need === null || $status === null) {
            return null;
        }

        return [
            'appealed_on' => $date,
            'need' => $need,
            'status' => $status,
            'disbursement' => $status === BeneficiaryAppeal::STATUS_DISBURSED ? $disbursement : null,
            'disbursed_on' => $status === BeneficiaryAppeal::STATUS_DISBURSED ? $disbursedOn : null,
            'rejection_reason' => $status === BeneficiaryAppeal::STATUS_REJECTED ? $rejection : null,
        ];
    }

    /**
     * @param  list<string>  $reasons
     */
    private static function date(string $value, string $error, array &$reasons): ?string
    {
        if ($value === '') {
            return null;
        }

        $value = preg_replace('/\s+\d{1,2}:\d{2}(:\d{2})?$/', '', trim($value)) ?? trim($value);

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);

            if ($date instanceof \DateTimeImmutable && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        $reasons[] = $error;

        return null;
    }

    /**
     * @param  array<string, string>  $map
     * @param  list<string>  $reasons
     */
    private static function mapped(string $value, array $map, string $error, array &$reasons): ?string
    {
        if (self::blank($value)) {
            return null;
        }

        $mapped = $map[self::key($value)] ?? null;

        if ($mapped === null) {
            $reasons[] = $error.' «'.$value.'»';
        }

        return $mapped;
    }

    /**
     * Family size is optional. A blank, a dash, or a value outside 1–50 is stored empty.
     */
    private static function size(string $value): ?int
    {
        if (self::blank($value) || ! preg_match('/^\d+$/', trim($value))) {
            return null;
        }

        $size = (int) $value;

        return $size >= 1 && $size <= 50 ? $size : null;
    }

    private static function identity(string $value): ?string
    {
        if (trim($value) === '') {
            return null;
        }

        return PalestinianNationalId::canonical($value);
    }

    /**
     * Digits kept only so a staff exception can still register a row whose
     * identity failed the Palestinian checksum. Normal rows never use this.
     */
    private static function looseIdentity(string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if ($digits === '') {
            return null;
        }

        return mb_substr($digits, 0, 20);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $appeal
     * @param  list<string>  $reasons
     * @return array<string, mixed>
     */
    private static function rejectedRow(int $line, array $data, ?array $appeal, array $reasons): array
    {
        $name = is_string($data['head_name'] ?? null) ? trim($data['head_name']) : '';
        $id = is_string($data['national_id'] ?? null) ? $data['national_id'] : '';
        $blocked = [
            __('beneficiaries.import.duplicate_in_file'),
            __('beneficiaries.import.missing_name'),
            __('beneficiaries.import.missing_id'),
            __('beneficiaries.import.id_belongs_to_another_family'),
        ];
        $appealErrors = [
            __('beneficiaries.appeal.invalid_date'),
            __('beneficiaries.appeal.unknown_need'),
            __('beneficiaries.appeal.unknown_status'),
            __('beneficiaries.appeal.missing_date'),
            __('beneficiaries.appeal.missing_need'),
            __('beneficiaries.appeal.missing_disbursement'),
            __('beneficiaries.appeal.missing_disbursed_on'),
            __('beneficiaries.appeal.disbursement_too_long'),
            __('beneficiaries.appeal.rejection_too_long'),
            __('beneficiaries.appeal.missing_rejection'),
        ];

        foreach ($reasons as $reason) {
            foreach ($appealErrors as $error) {
                if (str_starts_with($reason, $error)) {
                    $appeal = null;
                }
            }
        }

        return [
            'line' => $line,
            'name' => $name !== '' ? $name : '—',
            'national_id' => $id !== '' ? $id : '—',
            'reason' => implode('؛ ', $reasons),
            'can_accept' => $name !== '' && $id !== '' && array_intersect($reasons, $blocked) === [],
            'data' => $data,
            'appeal' => $appeal,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private static function differences(BeneficiaryFamily $family, array $data): array
    {
        $lines = [];
        $current = [
            'head_name' => $family->head_name,
            'wife_name' => $family->wife_name,
            'wife_national_id' => $family->wife_national_id,
            'family_type' => $family->family_type,
            'family_size' => $family->family_size,
            'phone' => $family->phone,
            'residence_status' => $family->residence_status,
            'area' => $family->area,
            'shelter' => $family->shelter,
            'displacement_type' => $family->displacement_type,
            'original_residence' => $family->original_residence,
        ];

        foreach ($current as $field => $stored) {
            $incoming = $data[$field] ?? null;

            if ($incoming === null || $incoming === '' || (string) $incoming === (string) $stored) {
                continue;
            }

            $lines[] = __('beneficiaries.import.difference', [
                'field' => __('beneficiaries.'.$field),
                'sheet' => self::display($field, $incoming),
                'registry' => self::display($field, $stored),
            ]);
        }

        return $lines;
    }

    private static function display(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $key = match ($field) {
            'family_type' => 'beneficiaries.family_type.'.$value,
            'residence_status' => 'beneficiaries.residence_status.'.$value,
            'area', 'original_residence' => 'beneficiaries.area.'.$value,
            'displacement_type' => 'beneficiaries.displacement_type.'.$value,
            default => null,
        };

        return $key !== null && __($key) !== $key ? __($key) : (string) $value;
    }

    /**
     * @return array<string, string>
     */
    private static function needs(): array
    {
        return self::labelMap([
            'شادر' => 'tarp',
            'شوادر' => 'tarp',
            'خيمة' => 'tent',
            'خيام' => 'tent',
            'طرد غذائي' => 'food_parcel',
            'طرد صحي' => 'hygiene_parcel',
            'حليب أطفال / حفاضات' => 'baby_supplies',
            'حليب اطفال / حفاضات' => 'baby_supplies',
            'كسوة شتوية' => 'winter_clothing',
            'فرشات / أغطية' => 'bedding',
            'فرشات / اغطية' => 'bedding',
            'مساعدة نقدية' => 'cash',
            'أدوية' => 'medicine',
            'ادوية' => 'medicine',
            'أخرى' => 'other',
            'اخرى' => 'other',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private static function appealStatuses(): array
    {
        return self::labelMap([
            'قيد الانتظار' => BeneficiaryAppeal::STATUS_WAITING,
            'بانتظار التأكيد' => BeneficiaryAppeal::STATUS_WAITING,
            'البحث الميداني' => BeneficiaryAppeal::STATUS_FIELD_RESEARCH,
            'بحث ميداني' => BeneficiaryAppeal::STATUS_FIELD_RESEARCH,
            'تم الصرف' => BeneficiaryAppeal::STATUS_DISBURSED,
            'مرفوض' => BeneficiaryAppeal::STATUS_REJECTED,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private static function familyTypes(): array
    {
        return self::labelMap([
            'أسرة متزوجة' => 'married',
            'أسرة أرملة' => 'widow',
            'أسرة مطلقة' => 'divorced',
            'أسرة أعزب' => 'single',
            'برئاسة طفل' => 'child_headed',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private static function residenceStatuses(): array
    {
        return self::labelMap([
            'نازح' => 'displaced',
            'مقيم' => 'resident',
        ]);
    }

    /**
     * Current and original residence are optional. A blank, a dash, or an unknown place
     * is stored empty instead of rejecting the family. A governorate name still maps to that
     * governorate, and a locality name maps to the locality.
     */
    private static function area(string $value): ?string
    {
        if (self::blank($value)) {
            return null;
        }

        $stripped = preg_replace('/^(?:ال)?(?:منطقة|محافظة)\s+/u', '', trim($value)) ?? trim($value);
        $map = self::areas();

        return $map[self::key($stripped)] ?? $map[self::key($value)] ?? null;
    }

    private static function blank(string $value): bool
    {
        $key = self::key($value);

        return $key === '' || in_array($key, ['-', '—', '–', 'غيرمعروف', 'غيرمحدد', 'لايوجد', 'بدون', 'na', 'none'], true);
    }

    /**
     * @return array<string, string>
     */
    private static function areas(): array
    {
        return self::labelMap([
            'شمال غزة' => 'north_gaza',
            'جباليا' => 'jabalia',
            'مخيم جباليا' => 'jabalia_camp',
            'بيت لاهيا' => 'beit_lahia',
            'بيت حانون' => 'beit_hanoun',
            'أم النصر' => 'umm_al_nasr',
            'غزة' => 'gaza',
            'مدينة غزة' => 'gaza',
            'مخيم الشاطئ' => 'beach_camp',
            'الشجاعية' => 'shujaia',
            'الزيتون' => 'zaytoun',
            'التفاح' => 'tuffah',
            'الدرج' => 'daraj',
            'الصبرة' => 'sabra',
            'الرمال' => 'rimal',
            'الشيخ رضوان' => 'sheikh_radwan',
            'حي النصر' => 'nasr',
            'تل الهوا' => 'tal_al_hawa',
            'الشيخ عجلين' => 'sheikh_ajleen',
            'دير البلح' => 'deir_al_balah',
            'الوسطى' => 'deir_al_balah',
            'وسطى' => 'deir_al_balah',
            'المحافظة الوسطى' => 'deir_al_balah',
            'مخيم دير البلح' => 'deir_al_balah_camp',
            'الزوايدة' => 'zawayda',
            'المصدر' => 'musaddar',
            'وادي السلقا' => 'wadi_salqa',
            'النصيرات' => 'nuseirat',
            'مخيم النصيرات' => 'nuseirat_camp',
            'البريج' => 'bureij',
            'مخيم البريج' => 'bureij_camp',
            'المغازي' => 'maghazi',
            'مخيم المغازي' => 'maghazi_camp',
            'الزهراء' => 'zahra',
            'المغراقة' => 'mughraqa',
            'وادي غزة' => 'wadi_gaza',
            'جحر الديك' => 'wadi_gaza',
            'خانيونس' => 'khan_younis',
            'خان يونس' => 'khan_younis',
            'مخيم خان يونس' => 'khan_younis_camp',
            'مخيم خانيونس' => 'khan_younis_camp',
            'بني سهيلا' => 'bani_suheila',
            'عبسان الكبيرة' => 'abasan_kabira',
            'عبسان الجديدة' => 'abasan_jadida',
            'خزاعة' => 'khuzaa',
            'القرارة' => 'qarara',
            'الفخاري' => 'fukhari',
            'قيزان النجار' => 'qizan_najjar',
            'مواصي خان يونس' => 'mawasi_khan_younis',
            'مواصي خانيونس' => 'mawasi_khan_younis',
            'رفح' => 'rafah',
            'مخيم رفح' => 'rafah_camp',
            'تل السلطان' => 'tal_sultan',
            'الشوكة' => 'shokat_al_sufi',
            'البيوك' => 'bayuk',
            'مواصي رفح' => 'mawasi_rafah',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private static function displacementTypes(): array
    {
        return self::labelMap([
            'ايواء' => 'shelter',
            'إيواء' => 'shelter',
            'خارج مراكز الإيواء' => 'outside_shelter',
            'خارج مراكز الايواء' => 'outside_shelter',
            'مقيم' => 'resident',
        ]);
    }

    /**
     * @param  array<string, string>  $labels
     * @return array<string, string>
     */
    private static function labelMap(array $labels): array
    {
        $map = [];

        foreach ($labels as $label => $value) {
            $map[self::key($label)] = $value;
        }

        return $map;
    }

    private static function key(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = str_replace(['أ', 'إ', 'آ', 'ى', 'ة', 'ؤ', 'ئ'], ['ا', 'ا', 'ا', 'ي', 'ه', 'و', 'ي'], $value);

        return (string) preg_replace('/[\s_\-]+/u', '', $value);
    }
}
