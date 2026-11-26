<?php

namespace Database\Factories;

use App\Models\BeneficiaryAppeal;
use App\Models\BeneficiaryFamily;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BeneficiaryAppeal>
 */
class BeneficiaryAppealFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'beneficiary_family_id' => BeneficiaryFamily::factory(),
            'appealed_on' => '2026-11-01',
            'need' => 'tent',
            'needs' => ['tent'],
            'status' => BeneficiaryAppeal::STATUS_WAITING,
            'disbursement' => null,
            'disbursed_on' => null,
            'rejection_reason' => null,
        ];
    }

    public function disbursed(): static
    {
        return $this->state(fn (): array => [
            'status' => BeneficiaryAppeal::STATUS_DISBURSED,
            'disbursement' => 'خيمة',
            'disbursed_on' => '2026-11-20',
        ]);
    }
}
