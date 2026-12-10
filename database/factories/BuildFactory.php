<?php

namespace Database\Factories;

use App\Models\Build;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Build>
 */
class BuildFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'session_id' => null,
            'user_id' => null,
            'name' => 'Untitled Build',
            'total_price_cents' => 0,
            'estimated_wattage' => 0,
        ];
    }

    public function forSession(string $sessionId): static
    {
        return $this->state(fn (): array => ['session_id' => $sessionId]);
    }
}
