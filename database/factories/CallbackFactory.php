<?php

namespace Database\Factories;

use App\Models\Callback;
use App\Models\Phone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Callback>
 */
class CallbackFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'phone_id' => Phone::factory(),
            'scheduled_at' => now()->addHour(),
            'notes' => fake()->optional()->sentence(),
            'reminded_at' => null,
            'completed_at' => null,
        ];
    }

    public function reminded(): static
    {
        return $this->state(['reminded_at' => now()]);
    }

    public function completed(): static
    {
        return $this->state(['completed_at' => now()]);
    }
}
