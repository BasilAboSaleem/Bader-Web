<?php

namespace Database\Factories;

use App\Models\BeneficiaryFamily;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BeneficiaryFamily>
 */
class BeneficiaryFamilyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'head_name' => 'محمد أحمد حسن '.$this->faker->unique()->lastName(),
            'national_id' => $this->faker->unique()->numerify('#########'),
            'wife_name' => null,
            'wife_national_id' => null,
            'family_type' => null,
            'family_size' => null,
            'phone' => null,
            'residence_status' => null,
            'area' => null,
            'shelter' => null,
            'displacement_type' => null,
            'original_residence' => null,
        ];
    }
}
