<?php

namespace App\Support;

use App\Models\Orphan;
use App\Models\OrphanFamily;
use App\Rules\PalestinianNationalId;
use App\Support\PalestinianNationalId as PalestinianId;
use GdImage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Validation and saving shared by the public orphan registration form and the dashboard.
 * Attachments live on the private "local" disk and are only served to signed-in staff.
 */
final class OrphanFamilyInput
{
    public const DOCUMENT_MAX_KB = 1024;

    public const DOCUMENT_DISK = 'local';

    public const PHOTO_MAX_KB = 2048;

    public const PHOTO_MAX_EDGE = 480;

    private const IMAGE_MAX_EDGE = 1600;

    private const IMAGE_QUALITY = 72;

    private const PHOTO_QUALITY = 70;

    /**
     * Decoding is skipped above this size so one oversized scan cannot exhaust PHP's memory limit.
     */
    private const IMAGE_MAX_DECODE_PIXELS = 12_000_000;

    private const CONTACT_FIELDS = ['contact_name', 'contact_relation', 'contact_phone'];

    private const MOTHER_FIELDS = [
        'mother_full_name', 'mother_national_id', 'mother_birth_date', 'mother_death_date', 'mother_death_cause', 'mother_passport_number', 'mother_residence_area',
        'mother_neighborhood', 'mother_nearest_landmark', 'mother_birth_country', 'mother_birth_place', 'mother_nationality', 'mother_phone',
    ];

    private const GUARDIAN_FIELDS = [
        'guardian_full_name', 'guardian_national_id', 'guardian_birth_date', 'guardian_passport_number', 'guardian_relation',
        'guardian_residence_area', 'guardian_neighborhood', 'guardian_nearest_landmark', 'guardian_birth_country',
        'guardian_birth_place', 'guardian_nationality', 'guardian_phone',
    ];

    private const ORPHAN_FIELDS = ['full_name', 'birth_date', 'birth_place', 'national_id', 'residence_area', 'education_stage', 'health_status', 'health_notes'];

    /**
     * @param  list<string|null>  $keptIds
     * @return array<string, list<mixed>>
     */
    public static function rules(bool $documentsRequired, array $keptIds = []): array
    {
        $nationalId = new PalestinianNationalId($keptIds);
        $orphanOnly = 'exclude_unless:type,'.OrphanFamily::TYPE_ORPHAN;
        $widowOnly = 'exclude_unless:type,'.OrphanFamily::TYPE_WIDOW_FAMILY;
        $motherOnly = 'exclude_if:type,'.OrphanFamily::TYPE_ORPHAN;
        $soleSurvivorOnly = 'exclude_unless:type,'.OrphanFamily::TYPE_SOLE_SURVIVOR;
        $documentRule = [$documentsRequired ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.self::DOCUMENT_MAX_KB];
        $motherDeathDocumentRule = [$documentsRequired ? 'required_if:type,'.OrphanFamily::TYPE_SOLE_SURVIVOR : 'nullable', 'exclude_unless:type,'.OrphanFamily::TYPE_SOLE_SURVIVOR, 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.self::DOCUMENT_MAX_KB];

        return [
            'type' => ['required', Rule::in(OrphanFamily::TYPES)],
            'contact_name' => [$orphanOnly, 'required', 'string', 'max:255'],
            'contact_relation' => [$orphanOnly, 'required', 'string', 'max:100'],
            'contact_phone' => [$orphanOnly, 'required', 'string', 'max:30'],
            'father_full_name' => ['required', 'string', 'max:255'],
            'father_death_date' => ['required', 'date', 'before_or_equal:today'],
            'father_death_cause' => ['required', 'string', 'max:255'],
            'mother_full_name' => [$motherOnly, 'required', 'string', 'max:255'],
            'mother_national_id' => [$widowOnly, 'required', $nationalId],
            'mother_birth_date' => [$widowOnly, 'required', 'date', 'before:today'],
            'mother_passport_number' => [$widowOnly, 'nullable', 'string', 'max:30'],
            'mother_residence_area' => [$widowOnly, 'required', Rule::in(self::residenceAreaKeys())],
            'mother_neighborhood' => [$widowOnly, 'required', 'string', 'max:255'],
            'mother_nearest_landmark' => [$widowOnly, 'required', 'string', 'max:255'],
            'mother_birth_country' => [$widowOnly, 'required', 'string', 'max:100'],
            'mother_birth_place' => [$widowOnly, 'required', 'string', 'max:255'],
            'mother_nationality' => [$widowOnly, 'required', 'string', 'max:100'],
            'mother_phone' => [$widowOnly, 'required', 'string', 'max:30'],
            'mother_death_date' => [$soleSurvivorOnly, 'required', 'date', 'before_or_equal:today'],
            'mother_death_cause' => [$soleSurvivorOnly, 'required', 'string', 'max:255'],
            'guardian_full_name' => [$soleSurvivorOnly, 'required', 'string', 'max:255'],
            'guardian_national_id' => [$soleSurvivorOnly, 'required', $nationalId],
            'guardian_birth_date' => [$soleSurvivorOnly, 'required', 'date', 'before:today'],
            'guardian_passport_number' => [$soleSurvivorOnly, 'nullable', 'string', 'max:30'],
            'guardian_relation' => [$soleSurvivorOnly, 'required', 'string', 'max:100'],
            'guardian_residence_area' => [$soleSurvivorOnly, 'required', Rule::in(self::residenceAreaKeys())],
            'guardian_neighborhood' => [$soleSurvivorOnly, 'required', 'string', 'max:255'],
            'guardian_nearest_landmark' => [$soleSurvivorOnly, 'required', 'string', 'max:255'],
            'guardian_birth_country' => [$soleSurvivorOnly, 'required', 'string', 'max:100'],
            'guardian_birth_place' => [$soleSurvivorOnly, 'required', 'string', 'max:255'],
            'guardian_nationality' => [$soleSurvivorOnly, 'required', 'string', 'max:100'],
            'guardian_phone' => [$soleSurvivorOnly, 'required', 'string', 'max:30'],
            'orphans' => [
                'required',
                'array',
                'min:1',
                'max:'.(request()->input('type') === OrphanFamily::TYPE_SOLE_SURVIVOR ? 1 : OrphanFamily::MAX_ORPHANS),
            ],
            'orphans.*.id' => ['nullable', 'integer'],
            'orphans.*.full_name' => ['required', 'string', 'max:255'],
            'orphans.*.birth_date' => ['required', 'date', 'before_or_equal:today'],
            'orphans.*.birth_place' => ['required_if:type,'.OrphanFamily::TYPE_SOLE_SURVIVOR, 'nullable', 'string', 'max:255'],
            'orphans.*.national_id' => ['required', $nationalId],
            'orphans.*.residence_area' => ['required_if:type,'.OrphanFamily::TYPE_SOLE_SURVIVOR, 'nullable', Rule::in(self::residenceAreaKeys())],
            'orphans.*.education_stage' => ['required', Rule::in(Orphan::EDUCATION_STAGES)],
            'orphans.*.health_status' => ['required', Rule::in(Orphan::HEALTH_STATUSES)],
            'orphans.*.health_notes' => ['nullable', 'string', 'max:500'],
            'orphans.*.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::PHOTO_MAX_KB],
            'documents' => [$documentsRequired ? 'required' : 'nullable', 'array'],
            ...collect(OrphanFamily::DOCUMENTS)->mapWithKeys(fn (string $document): array => ['documents.'.$document => $documentRule])->all(),
            'documents.mother_death_certificate' => $motherDeathDocumentRule,
        ];
    }

    /**
     * Public self-update: type and mother ID stay as stored, and the three certificates must be uploaded again.
     *
     * @return array<string, list<mixed>>
     */
    public static function publicUpdateRules(OrphanFamily $family): array
    {
        $family->loadMissing('orphans');
        $keptIds = array_values(array_filter([
            $family->mother_national_id,
            $family->guardian_national_id,
            ...$family->orphans->pluck('national_id')->all(),
        ]));
        $rules = self::rules(documentsRequired: true, keptIds: $keptIds);
        $rules['type'] = ['required', Rule::in([$family->type])];

        if ($family->type === OrphanFamily::TYPE_WIDOW_FAMILY && filled($family->mother_national_id)) {
            $rules['mother_national_id'] = ['required', new PalestinianNationalId($keptIds), Rule::in([$family->mother_national_id])];
        }

        return $rules;
    }

    /**
     * Readable field names for validation messages.
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        $fields = ['type', ...self::CONTACT_FIELDS, ...self::GUARDIAN_FIELDS, 'father_full_name', 'father_death_date', 'father_death_cause', ...self::MOTHER_FIELDS];
        $attributes = collect($fields)->mapWithKeys(fn (string $field): array => [$field => __('orphans.field.'.$field)]);

        foreach (self::ORPHAN_FIELDS as $field) {
            $attributes['orphans.*.'.$field] = __('orphans.field.orphan_'.$field);
        }

        $attributes['orphans.*.photo'] = __('orphans.field.orphan_photo');

        foreach (OrphanFamily::SOLE_SURVIVOR_DOCUMENTS as $document) {
            $attributes['documents.'.$document] = __('orphans.document.'.$document);
        }

        return $attributes->all();
    }

    /**
     * Refuse a file when any national ID is repeated in it, or already belongs to another file.
     * One orphan ID may also exist on a separate individual file and on one widow family.
     * IDs already stored on the file being edited stay valid, including older duplicate files.
     *
     * @param  array<string, mixed>  $validated
     */
    public static function assertNationalIdsAreUnique(array $validated, ?OrphanFamily $except = null): void
    {
        /** @var array<string, string> $fields */
        $fields = [];

        foreach (['mother_national_id', 'guardian_national_id'] as $field) {
            $id = self::storedNationalId($validated[$field] ?? null);

            if ($id !== null) {
                $fields[$field] = $id;
            }
        }

        foreach ($validated['orphans'] ?? [] as $index => $orphan) {
            if (! is_array($orphan)) {
                continue;
            }

            $id = self::storedNationalId($orphan['national_id'] ?? null);

            if ($id !== null) {
                $fields['orphans.'.$index.'.national_id'] = $id;
            }
        }

        /** @var array<string, string> $errors */
        $errors = [];
        $seen = [];

        foreach ($fields as $attribute => $id) {
            $digits = PalestinianId::digits($id);

            if (isset($seen[$digits])) {
                $errors[$attribute] = __('orphans.national_id_repeated_in_form', ['id' => $id]);

                continue;
            }

            $seen[$digits] = true;
        }

        $owned = self::ownedNationalIdDigits($except);
        $candidates = [];

        foreach ($fields as $attribute => $id) {
            if (isset($errors[$attribute]) || isset($owned[PalestinianId::digits($id)])) {
                continue;
            }

            $candidates[$attribute] = $id;
        }

        if ($candidates !== []) {
            $type = (string) ($validated['type'] ?? $except?->type ?? '');
            $placements = self::nationalIdPlacements(array_values($candidates), $except);

            foreach ($candidates as $attribute => $id) {
                $places = $placements[PalestinianId::digits($id)] ?? [];

                if ($attribute === 'mother_national_id' && $except instanceof OrphanFamily && self::motherIdExchangePartner($except, $validated) instanceof OrphanFamily) {
                    continue;
                }

                if (self::nationalIdIsBlocked($attribute, $type, $places)) {
                    $errors[$attribute] = __('orphans.national_id_already_registered', ['id' => $id]);
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * The other widow file when these two files are exchanging mother ID numbers.
     * Saving one file moves her previous number onto the other file.
     *
     * @param  array<string, mixed>  $validated
     */
    public static function motherIdExchangePartner(OrphanFamily $family, array $validated): ?OrphanFamily
    {
        if ($family->type !== OrphanFamily::TYPE_WIDOW_FAMILY) {
            return null;
        }

        $current = self::storedNationalId($family->mother_national_id);
        $incoming = self::storedNationalId($validated['mother_national_id'] ?? null);

        if ($current === null || $incoming === null || PalestinianId::digits($current) === PalestinianId::digits($incoming)) {
            return null;
        }

        $partners = OrphanFamily::query()
            ->whereKeyNot($family->id)
            ->where('type', OrphanFamily::TYPE_WIDOW_FAMILY)
            ->whereIn('mother_national_id', PalestinianId::lookupKeys($incoming))
            ->get();

        if ($partners->count() !== 1) {
            return null;
        }

        if (self::nationalIdAppearsOutside($incoming, $family, $partners->first())) {
            return null;
        }

        if (self::nationalIdAppearsOutside($current, $family)) {
            return null;
        }

        return $partners->first();
    }

    /**
     * Family columns from validated input; fields that do not apply to the chosen type are cleared.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function familyAttributes(array $validated): array
    {
        $attributes = [
            ...array_fill_keys([...self::CONTACT_FIELDS, ...self::GUARDIAN_FIELDS, ...self::MOTHER_FIELDS], null),
            ...Arr::except($validated, ['orphans', 'documents']),
        ];

        foreach (['mother_national_id', 'guardian_national_id'] as $field) {
            if (is_string($attributes[$field] ?? null) && $attributes[$field] !== '') {
                $attributes[$field] = PalestinianId::canonical($attributes[$field]) ?? $attributes[$field];
            }
        }

        return $attributes;
    }

    /**
     * Update the listed orphans, add new ones and drop those removed from the form.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public static function syncOrphans(OrphanFamily $family, array $rows): void
    {
        $keptIds = [];

        foreach ($rows as $row) {
            $attributes = Arr::only($row, self::ORPHAN_FIELDS) + ['health_notes' => null];
            $orphan = isset($row['id']) ? Orphan::where('orphan_family_id', $family->id)->find($row['id']) : null;

            if (is_string($attributes['national_id'] ?? null) && $attributes['national_id'] !== '') {
                $attributes['national_id'] = PalestinianId::canonical($attributes['national_id']) ?? $attributes['national_id'];
            }

            if ($orphan) {
                $orphan->update($attributes);
            } else {
                $orphan = $family->orphans()->create($attributes);
            }

            self::storePortrait($orphan, $row['photo'] ?? null, $family);
            $keptIds[] = $orphan->id;
        }

        $removed = Orphan::query()
            ->where('orphan_family_id', $family->id)
            ->whereNotIn('id', $keptIds)
            ->get();

        foreach ($removed as $removedOrphan) {
            self::deleteStoredFile($removedOrphan->photo);
        }

        Orphan::query()->whereKey($removed->modelKeys())->delete();
    }

    /**
     * Save uploaded attachments, replacing any earlier file of the same kind.
     */
    public static function storeDocuments(Request $request, OrphanFamily $family): void
    {
        $documents = $family->documents ?? [];

        $documentTypes = $family->type === OrphanFamily::TYPE_SOLE_SURVIVOR
            ? OrphanFamily::SOLE_SURVIVOR_DOCUMENTS
            : OrphanFamily::DOCUMENTS;

        foreach ($documentTypes as $document) {
            $file = $request->file('documents.'.$document);

            if (! $file instanceof UploadedFile) {
                continue;
            }

            $previous = $documents[$document] ?? null;
            $documents[$document] = self::storeDocument($file, 'orphan-documents/'.$family->id);

            if ($previous) {
                Storage::disk(self::DOCUMENT_DISK)->delete($previous);
            }
        }

        $family->update(['documents' => $documents]);
    }

    public static function deleteDocuments(OrphanFamily $family): void
    {
        $disk = Storage::disk(self::DOCUMENT_DISK);
        $disk->deleteDirectory('orphan-documents/'.$family->id);
        $disk->deleteDirectory('orphan-photos/'.$family->id);
    }

    /**
     * Stream a private file inline. The host disables fpassthru, which Laravel's Storage::response() uses.
     *
     * @param  array<string, string>  $headers
     */
    public static function inlineResponse(string $path, string $name, array $headers = []): StreamedResponse
    {
        $disk = Storage::disk(self::DOCUMENT_DISK);
        $response = new StreamedResponse;
        $headers['Content-Type'] ??= $disk->mimeType($path) ?: 'application/octet-stream';
        $headers['Content-Length'] ??= (string) $disk->size($path);

        if (! array_key_exists('Content-Disposition', $headers)) {
            $headers['Content-Disposition'] = $response->headers->makeDisposition('inline', $name, Str::ascii($name));
        }

        $response->headers->replace($headers);
        $response->setCallback(function () use ($disk, $path): void {
            $stream = $disk->readStream($path);

            if (! is_resource($stream)) {
                return;
            }

            try {
                while (! feof($stream)) {
                    $chunk = fread($stream, 8192);

                    if ($chunk === false) {
                        break;
                    }

                    echo $chunk;
                }
            } finally {
                fclose($stream);
            }
        });

        return $response;
    }

    /**
     * True when the ID is stored on a file other than the ones taking part in the exchange.
     */
    private static function nationalIdAppearsOutside(string $id, OrphanFamily $family, ?OrphanFamily $partner = null): bool
    {
        $keys = PalestinianId::lookupKeys($id);
        $ignored = array_filter([$family->id, $partner?->id]);

        $orphanExists = Orphan::query()
            ->whereIn('national_id', $keys)
            ->whereNotIn('orphan_family_id', $ignored)
            ->exists();

        if ($orphanExists) {
            return true;
        }

        return OrphanFamily::query()
            ->whereNotIn('id', $ignored)
            ->where(function ($query) use ($keys): void {
                $query->whereIn('mother_national_id', $keys)
                    ->orWhereIn('guardian_national_id', $keys);
            })
            ->exists();
    }

    private static function storedNationalId(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return PalestinianId::canonical($value) ?? $value;
    }

    /**
     * @return array<string, true>
     */
    private static function ownedNationalIdDigits(?OrphanFamily $family): array
    {
        if ($family === null) {
            return [];
        }

        $family->loadMissing('orphans');
        $owned = [];

        foreach ([$family->mother_national_id, $family->guardian_national_id, ...$family->orphans->pluck('national_id')->all()] as $value) {
            $digits = PalestinianId::digits((string) $value);

            if ($digits !== '') {
                $owned[$digits] = true;
            }
        }

        return $owned;
    }

    /**
     * Other files that already store each ID, counted once per file and role.
     *
     * @param  list<string>  $ids
     * @return array<string, array{mother: int, guardian: int, orphan: int, widow: int, sole: int}>
     */
    private static function nationalIdPlacements(array $ids, ?OrphanFamily $except): array
    {
        $lookup = [];

        foreach ($ids as $id) {
            foreach (PalestinianId::lookupKeys($id) as $key) {
                $lookup[$key] = true;
            }
        }

        $keys = array_keys($lookup);

        if ($keys === []) {
            return [];
        }

        /** @var array<string, array{mother: array<int, true>, guardian: array<int, true>, orphan: array<int, true>, widow: array<int, true>, sole: array<int, true>}> $files */
        $files = [];
        $touch = function (string $digits, string $role, int $familyId) use (&$files): void {
            if ($digits === '') {
                return;
            }

            $files[$digits][$role][$familyId] = true;
        };

        $orphans = Orphan::query()->with('family:id,type')->whereIn('national_id', $keys);

        if ($except !== null) {
            $orphans->where('orphan_family_id', '!=', $except->id);
        }

        foreach ($orphans->get() as $orphan) {
            $role = match ($orphan->family?->type) {
                OrphanFamily::TYPE_ORPHAN => 'orphan',
                OrphanFamily::TYPE_WIDOW_FAMILY => 'widow',
                default => 'sole',
            };
            $touch(PalestinianId::digits((string) $orphan->national_id), $role, (int) $orphan->orphan_family_id);
        }

        $families = OrphanFamily::query()->where(function ($query) use ($keys): void {
            $query->whereIn('mother_national_id', $keys)
                ->orWhereIn('guardian_national_id', $keys);
        });

        if ($except !== null) {
            $families->whereKeyNot($except->id);
        }

        foreach ($families->get(['id', 'mother_national_id', 'guardian_national_id']) as $family) {
            $touch(PalestinianId::digits((string) $family->mother_national_id), 'mother', $family->id);
            $touch(PalestinianId::digits((string) $family->guardian_national_id), 'guardian', $family->id);
        }

        $placements = [];

        foreach ($files as $digits => $roles) {
            $placements[$digits] = [
                'mother' => count($roles['mother'] ?? []),
                'guardian' => count($roles['guardian'] ?? []),
                'orphan' => count($roles['orphan'] ?? []),
                'widow' => count($roles['widow'] ?? []),
                'sole' => count($roles['sole'] ?? []),
            ];
        }

        return $placements;
    }

    /**
     * @param  array{mother?: int, guardian?: int, orphan?: int, widow?: int, sole?: int}  $places
     */
    private static function nationalIdIsBlocked(string $attribute, string $type, array $places): bool
    {
        if (($places['mother'] ?? 0) > 0 || ($places['guardian'] ?? 0) > 0) {
            return true;
        }

        $onAnotherOrphan = ($places['orphan'] ?? 0) > 0;
        $onAnotherWidow = ($places['widow'] ?? 0) > 0;
        $onAnotherSole = ($places['sole'] ?? 0) > 0;
        $isChildId = str_starts_with($attribute, 'orphans.');

        if (! $isChildId) {
            return $onAnotherOrphan || $onAnotherWidow || $onAnotherSole;
        }

        if ($type === OrphanFamily::TYPE_ORPHAN) {
            return $onAnotherOrphan || $onAnotherSole || ($places['widow'] ?? 0) > 1;
        }

        if ($type === OrphanFamily::TYPE_WIDOW_FAMILY) {
            return $onAnotherWidow || $onAnotherSole || ($places['orphan'] ?? 0) > 1;
        }

        return $onAnotherOrphan || $onAnotherWidow || $onAnotherSole;
    }

    /**
     * @return list<string>
     */
    public static function residenceAreaKeys(): array
    {
        return array_merge(...array_values(config('bader.residence_areas')));
    }

    /**
     * Replace the portrait only when a new image was uploaded. The stored file is a small JPEG.
     */
    private static function storePortrait(Orphan $orphan, mixed $upload, OrphanFamily $family): void
    {
        if (! $upload instanceof UploadedFile) {
            return;
        }

        $previous = $orphan->photo;
        $path = self::storeCompressedImage($upload, 'orphan-photos/'.$family->id, self::PHOTO_MAX_EDGE, self::PHOTO_QUALITY);

        if ($path === null) {
            throw ValidationException::withMessages(['orphans' => __('orphans.photo_unreadable')]);
        }

        $orphan->update(['photo' => $path]);

        if ($previous && $previous !== $path) {
            self::deleteStoredFile($previous);
        }
    }

    private static function deleteStoredFile(?string $path): void
    {
        if (filled($path)) {
            Storage::disk(self::DOCUMENT_DISK)->delete($path);
        }
    }

    private static function storeDocument(UploadedFile $file, string $directory): string
    {
        if ($file->getMimeType() === 'application/pdf') {
            return $file->store($directory, self::DOCUMENT_DISK);
        }

        return self::storeCompressedImage($file, $directory, self::IMAGE_MAX_EDGE, self::IMAGE_QUALITY)
            ?? $file->store($directory, self::DOCUMENT_DISK);
    }

    /**
     * Re-encode a photo as a compressed JPEG, which also strips anything hidden in the file.
     */
    private static function storeCompressedImage(UploadedFile $file, string $directory, int $maxEdge, int $quality): ?string
    {
        $dimensions = @getimagesize($file->getRealPath());
        $canDecode = $dimensions && $dimensions[0] * $dimensions[1] <= self::IMAGE_MAX_DECODE_PIXELS;
        $image = $canDecode ? @imagecreatefromstring((string) file_get_contents($file->getRealPath())) : false;

        if (! $image instanceof GdImage) {
            return null;
        }

        $image = self::applyExifOrientation($image, $file);
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxEdge / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, $quality);
        $jpeg = (string) ob_get_clean();

        $path = $directory.'/'.Str::random(40).'.jpg';
        Storage::disk(self::DOCUMENT_DISK)->put($path, $jpeg);

        return $path;
    }

    private static function applyExifOrientation(GdImage $image, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}
