<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = fake()->unique()->slug(2);

        return [
            'name' => Str::headline($slug),
            'slug' => $slug,
            'sort_order' => fake()->numberBetween(0, 20),
            'is_required' => true,
            'allows_multiple' => false,
        ];
    }
}
