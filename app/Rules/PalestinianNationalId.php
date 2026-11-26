<?php

namespace App\Rules;

use App\Support\PalestinianNationalId as Identity;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PalestinianNationalId implements ValidationRule
{
    /**
     * @param  list<string|null>  $kept
     */
    public function __construct(private array $kept = []) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (Identity::canonical((string) $value, $this->kept) === null) {
            $fail(__('palestinian_id.invalid'));
        }
    }
}
