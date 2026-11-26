<?php

namespace Database\Factories;

use App\Models\BeneficiaryProject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BeneficiaryProject>
 */
class BeneficiaryProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'مشروع سلال غذائية',
            'drive_url' => 'https://drive.google.com/drive/folders/bader-project',
            'note' => null,
            'started_on' => '2026-11-01',
            'ended_on' => null,
        ];
    }
}
