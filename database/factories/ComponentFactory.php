<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Component;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Component>
 */
class ComponentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->unique()->words(3, true),
            'brand' => fake()->randomElement(['AMD', 'Intel', 'ASUS', 'MSI', 'Corsair', 'NZXT', 'Samsung', 'EVGA']),
            'sku' => strtoupper(fake()->unique()->bothify('???-#####')),
            'price_cents' => fake()->numberBetween(1_000, 250_000),
            'wattage' => fake()->numberBetween(0, 250),
            'image_url' => null,
            'specs' => [],
            'is_active' => true,
        ];
    }

    public function cpu(string $socket = 'AM5', int $wattage = 105): static
    {
        return $this->forCategory('cpu', 'CPU', 1)->state(fn (): array => [
            'name' => "Test CPU {$socket}",
            'brand' => str_starts_with($socket, 'AM') ? 'AMD' : 'Intel',
            'wattage' => $wattage,
            'specs' => ['socket' => $socket, 'cores' => 8, 'threads' => 16],
        ]);
    }

    public function motherboard(
        string $socket = 'AM5',
        string $ramType = 'DDR5',
        string $formFactor = 'ATX',
        int $ramSlots = 4,
    ): static {
        return $this->forCategory('motherboard', 'Motherboard', 3)->state(fn (): array => [
            'name' => "Test Motherboard {$socket} {$ramType} {$formFactor}",
            'brand' => 'ASUS',
            'wattage' => 40,
            'specs' => [
                'socket' => $socket,
                'ram_type' => $ramType,
                'form_factor' => $formFactor,
                'ram_slots' => $ramSlots,
                'max_ram_gb' => 128,
            ],
        ]);
    }

    public function ram(string $ramType = 'DDR5', int $capacityGb = 16): static
    {
        return $this->forCategory('ram', 'Memory (RAM)', 4, true)->state(fn (): array => [
            'name' => "Test RAM {$capacityGb}GB {$ramType}",
            'brand' => 'Corsair',
            'wattage' => 3,
            'specs' => ['ram_type' => $ramType, 'capacity_gb' => $capacityGb, 'speed_mhz' => 5600],
        ]);
    }

    public function gpu(int $lengthMm = 300, int $wattage = 200): static
    {
        return $this->forCategory('gpu', 'Graphics Card (GPU)', 6)->state(fn (): array => [
            'name' => "Test GPU {$lengthMm}mm",
            'brand' => 'NVIDIA',
            'wattage' => $wattage,
            'specs' => ['length_mm' => $lengthMm, 'memory_gb' => 12],
        ]);
    }

    /**
     * @param  array<int, string>  $supportedFormFactors
     */
    public function pcCase(
        int $maxGpuLengthMm = 360,
        int $maxCoolerHeightMm = 170,
        array $supportedFormFactors = ['ATX', 'Micro-ATX', 'Mini-ITX'],
    ): static {
        return $this->forCategory('case', 'Case', 8)->state(fn (): array => [
            'name' => 'Test Case',
            'brand' => 'Fractal Design',
            'wattage' => 0,
            'specs' => [
                'supported_form_factors' => $supportedFormFactors,
                'max_gpu_length_mm' => $maxGpuLengthMm,
                'max_cooler_height_mm' => $maxCoolerHeightMm,
            ],
        ]);
    }

    public function psu(int $wattage = 650): static
    {
        return $this->forCategory('psu', 'Power Supply (PSU)', 7)->state(fn (): array => [
            'name' => "Test PSU {$wattage}W",
            'brand' => 'Corsair',
            'wattage' => $wattage,
            'specs' => ['efficiency' => '80+ Gold', 'modular' => true],
        ]);
    }

    public function cooler(int $heightMm = 155, int $tdpRating = 220): static
    {
        return $this->forCategory('cpu-cooler', 'CPU Cooler', 2)->state(fn (): array => [
            'name' => "Test Cooler {$heightMm}mm",
            'brand' => 'Thermalright',
            'wattage' => 5,
            'specs' => ['height_mm' => $heightMm, 'tdp_rating' => $tdpRating],
        ]);
    }

    public function storage(int $capacityGb = 1000): static
    {
        return $this->forCategory('storage', 'Storage', 5, true)->state(fn (): array => [
            'name' => "Test SSD {$capacityGb}GB",
            'brand' => 'Samsung',
            'wattage' => 6,
            'specs' => ['capacity_gb' => $capacityGb, 'type' => 'NVMe'],
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    private function forCategory(string $slug, string $name, int $sortOrder, bool $allowsMultiple = false): static
    {
        return $this->state(fn (): array => [
            'category_id' => Category::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'sort_order' => $sortOrder,
                    'is_required' => true,
                    'allows_multiple' => $allowsMultiple,
                ],
            )->id,
        ]);
    }
}
