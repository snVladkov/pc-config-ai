<?php

namespace Database\Factories;

use App\Models\Build;
use App\Models\BuildComponent;
use App\Models\Component;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BuildComponent>
 */
class BuildComponentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'build_id' => Build::factory(),
            'component_id' => Component::factory(),
            'quantity' => 1,
        ];
    }
}
