<?php

namespace Database\Factories;

use App\Enums\PhoneStatus;
use App\Models\Company;
use App\Models\Phone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Phone>
 */
class PhoneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'number' => fake()->phoneNumber(),
            'contact_name' => fake()->optional()->name(),
            'position' => fake()->optional()->jobTitle(),
            'status' => PhoneStatus::NoContactado,
        ];
    }

    public function contacted(): static
    {
        return $this->state(['status' => PhoneStatus::Contactado]);
    }
}
