<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the PC component categories in build order.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'CPU', 'slug' => 'cpu', 'sort_order' => 1, 'is_required' => true, 'allows_multiple' => false],
            ['name' => 'CPU Cooler', 'slug' => 'cpu-cooler', 'sort_order' => 2, 'is_required' => true, 'allows_multiple' => false],
            ['name' => 'Motherboard', 'slug' => 'motherboard', 'sort_order' => 3, 'is_required' => true, 'allows_multiple' => false],
            ['name' => 'Memory (RAM)', 'slug' => 'ram', 'sort_order' => 4, 'is_required' => true, 'allows_multiple' => true],
            ['name' => 'Storage', 'slug' => 'storage', 'sort_order' => 5, 'is_required' => true, 'allows_multiple' => true],
            ['name' => 'Graphics Card (GPU)', 'slug' => 'gpu', 'sort_order' => 6, 'is_required' => true, 'allows_multiple' => false],
            ['name' => 'Power Supply (PSU)', 'slug' => 'psu', 'sort_order' => 7, 'is_required' => true, 'allows_multiple' => false],
            ['name' => 'Case', 'slug' => 'case', 'sort_order' => 8, 'is_required' => true, 'allows_multiple' => false],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
