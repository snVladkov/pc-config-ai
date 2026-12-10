<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Component;
use Illuminate\Database\Seeder;

class ComponentSeeder extends Seeder
{
    /**
     * Seed a realistic catalog spanning AMD/Intel ecosystems and several form factors.
     */
    public function run(): void
    {
        $categoryIds = Category::query()->pluck('id', 'slug');
        $components = $this->components();

        foreach ($components as $categorySlug => $parts) {
            foreach ($parts as $part) {
                Component::updateOrCreate(
                    ['sku' => $part['sku']],
                    [
                        'category_id' => $categoryIds[$categorySlug],
                        'name' => $part['name'],
                        'brand' => $part['brand'],
                        'price_cents' => $part['price_cents'],
                        'wattage' => $part['wattage'],
                        'image_url' => null,
                        'specs' => $part['specs'],
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    /**
     * @return array<string, array<int, array{name: string, brand: string, sku: string, price_cents: int, wattage: int, specs: array<string, mixed>}>>
     */
    private function components(): array
    {
        return [
            'cpu' => [
                [
                    'name' => 'AMD Ryzen 5 7600',
                    'brand' => 'AMD',
                    'sku' => 'CPU-AMD-R5-7600',
                    'price_cents' => 21999,
                    'wattage' => 65,
                    'specs' => ['socket' => 'AM5', 'cores' => 6, 'threads' => 12, 'boost_clock_ghz' => 5.1],
                ],
                [
                    'name' => 'AMD Ryzen 7 7800X3D',
                    'brand' => 'AMD',
                    'sku' => 'CPU-AMD-R7-7800X3D',
                    'price_cents' => 44999,
                    'wattage' => 120,
                    'specs' => ['socket' => 'AM5', 'cores' => 8, 'threads' => 16, 'boost_clock_ghz' => 5.0],
                ],
                [
                    'name' => 'Intel Core i5-13600K',
                    'brand' => 'Intel',
                    'sku' => 'CPU-INT-I5-13600K',
                    'price_cents' => 29999,
                    'wattage' => 125,
                    'specs' => ['socket' => 'LGA1700', 'cores' => 14, 'threads' => 20, 'boost_clock_ghz' => 5.1],
                ],
                [
                    'name' => 'Intel Core i7-13700K',
                    'brand' => 'Intel',
                    'sku' => 'CPU-INT-I7-13700K',
                    'price_cents' => 40999,
                    'wattage' => 125,
                    'specs' => ['socket' => 'LGA1700', 'cores' => 16, 'threads' => 24, 'boost_clock_ghz' => 5.4],
                ],
            ],
            'cpu-cooler' => [
                [
                    'name' => 'AMD Wraith Stealth',
                    'brand' => 'AMD',
                    'sku' => 'COOL-AMD-WRAITH-STEALTH',
                    'price_cents' => 1999,
                    'wattage' => 5,
                    'specs' => ['height_mm' => 54, 'tdp_rating' => 95, 'type' => 'air'],
                ],
                [
                    'name' => 'Thermalright Peerless Assassin 120 SE',
                    'brand' => 'Thermalright',
                    'sku' => 'COOL-TR-PA120-SE',
                    'price_cents' => 3499,
                    'wattage' => 10,
                    'specs' => ['height_mm' => 155, 'tdp_rating' => 220, 'type' => 'air'],
                ],
                [
                    'name' => 'NZXT Kraken 240',
                    'brand' => 'NZXT',
                    'sku' => 'COOL-NZXT-KRAKEN-240',
                    'price_cents' => 13999,
                    'wattage' => 15,
                    'specs' => ['height_mm' => 55, 'tdp_rating' => 250, 'type' => 'aio'],
                ],
                [
                    'name' => 'Noctua NH-D15',
                    'brand' => 'Noctua',
                    'sku' => 'COOL-NOC-NH-D15',
                    'price_cents' => 10999,
                    'wattage' => 10,
                    'specs' => ['height_mm' => 165, 'tdp_rating' => 250, 'type' => 'air'],
                ],
            ],
            'motherboard' => [
                [
                    'name' => 'ASUS TUF Gaming B650-PLUS WIFI',
                    'brand' => 'ASUS',
                    'sku' => 'MB-ASUS-B650-PLUS',
                    'price_cents' => 17999,
                    'wattage' => 40,
                    'specs' => ['socket' => 'AM5', 'ram_type' => 'DDR5', 'form_factor' => 'ATX', 'ram_slots' => 4, 'max_ram_gb' => 128],
                ],
                [
                    'name' => 'MSI MAG X670E Tomahawk WIFI',
                    'brand' => 'MSI',
                    'sku' => 'MB-MSI-X670E-TOMAHAWK',
                    'price_cents' => 27999,
                    'wattage' => 45,
                    'specs' => ['socket' => 'AM5', 'ram_type' => 'DDR5', 'form_factor' => 'ATX', 'ram_slots' => 4, 'max_ram_gb' => 128],
                ],
                [
                    'name' => 'ASUS ROG Strix B650E-I Gaming WIFI',
                    'brand' => 'ASUS',
                    'sku' => 'MB-ASUS-B650E-I',
                    'price_cents' => 32999,
                    'wattage' => 35,
                    'specs' => ['socket' => 'AM5', 'ram_type' => 'DDR5', 'form_factor' => 'Mini-ITX', 'ram_slots' => 2, 'max_ram_gb' => 64],
                ],
                [
                    'name' => 'ASRock B760M Pro RS',
                    'brand' => 'ASRock',
                    'sku' => 'MB-ASROCK-B760M-PRO-RS',
                    'price_cents' => 12999,
                    'wattage' => 35,
                    'specs' => ['socket' => 'LGA1700', 'ram_type' => 'DDR4', 'form_factor' => 'Micro-ATX', 'ram_slots' => 2, 'max_ram_gb' => 64],
                ],
                [
                    'name' => 'Gigabyte Z790 AORUS Elite AX',
                    'brand' => 'Gigabyte',
                    'sku' => 'MB-GIGA-Z790-AORUS-ELITE',
                    'price_cents' => 21999,
                    'wattage' => 45,
                    'specs' => ['socket' => 'LGA1700', 'ram_type' => 'DDR5', 'form_factor' => 'ATX', 'ram_slots' => 4, 'max_ram_gb' => 128],
                ],
            ],
            'ram' => [
                [
                    'name' => 'Corsair Vengeance 16GB DDR5-5600',
                    'brand' => 'Corsair',
                    'sku' => 'RAM-COR-DDR5-16-5600',
                    'price_cents' => 5999,
                    'wattage' => 3,
                    'specs' => ['ram_type' => 'DDR5', 'capacity_gb' => 16, 'speed_mhz' => 5600],
                ],
                [
                    'name' => 'G.Skill Trident Z5 32GB DDR5-6000',
                    'brand' => 'G.Skill',
                    'sku' => 'RAM-GSK-DDR5-32-6000',
                    'price_cents' => 10999,
                    'wattage' => 3,
                    'specs' => ['ram_type' => 'DDR5', 'capacity_gb' => 32, 'speed_mhz' => 6000],
                ],
                [
                    'name' => 'Kingston Fury Beast 16GB DDR4-3200',
                    'brand' => 'Kingston',
                    'sku' => 'RAM-KIN-DDR4-16-3200',
                    'price_cents' => 4499,
                    'wattage' => 3,
                    'specs' => ['ram_type' => 'DDR4', 'capacity_gb' => 16, 'speed_mhz' => 3200],
                ],
                [
                    'name' => 'Crucial Pro 32GB DDR4-3200',
                    'brand' => 'Crucial',
                    'sku' => 'RAM-CRU-DDR4-32-3200',
                    'price_cents' => 7499,
                    'wattage' => 3,
                    'specs' => ['ram_type' => 'DDR4', 'capacity_gb' => 32, 'speed_mhz' => 3200],
                ],
            ],
            'storage' => [
                [
                    'name' => 'Samsung 990 Pro 1TB NVMe',
                    'brand' => 'Samsung',
                    'sku' => 'SSD-SAM-990P-1TB',
                    'price_cents' => 10999,
                    'wattage' => 6,
                    'specs' => ['capacity_gb' => 1000, 'type' => 'NVMe', 'interface' => 'PCIe 4.0'],
                ],
                [
                    'name' => 'WD Black SN850X 2TB NVMe',
                    'brand' => 'Western Digital',
                    'sku' => 'SSD-WD-SN850X-2TB',
                    'price_cents' => 15999,
                    'wattage' => 7,
                    'specs' => ['capacity_gb' => 2000, 'type' => 'NVMe', 'interface' => 'PCIe 4.0'],
                ],
                [
                    'name' => 'Crucial MX500 4TB SATA SSD',
                    'brand' => 'Crucial',
                    'sku' => 'SSD-CRU-MX500-4TB',
                    'price_cents' => 24999,
                    'wattage' => 4,
                    'specs' => ['capacity_gb' => 4000, 'type' => 'SATA SSD', 'interface' => 'SATA'],
                ],
                [
                    'name' => 'Seagate Barracuda 8TB HDD',
                    'brand' => 'Seagate',
                    'sku' => 'HDD-SEA-BARRACUDA-8TB',
                    'price_cents' => 13999,
                    'wattage' => 9,
                    'specs' => ['capacity_gb' => 8000, 'type' => 'HDD', 'interface' => 'SATA'],
                ],
            ],
            'gpu' => [
                [
                    'name' => 'ASUS Dual GeForce RTX 4060',
                    'brand' => 'ASUS',
                    'sku' => 'GPU-ASUS-RTX-4060',
                    'price_cents' => 29999,
                    'wattage' => 115,
                    'specs' => ['length_mm' => 244, 'memory_gb' => 8],
                ],
                [
                    'name' => 'MSI GeForce RTX 4070 Ventus 3X',
                    'brand' => 'MSI',
                    'sku' => 'GPU-MSI-RTX-4070',
                    'price_cents' => 54999,
                    'wattage' => 200,
                    'specs' => ['length_mm' => 300, 'memory_gb' => 12],
                ],
                [
                    'name' => 'Sapphire Pulse Radeon RX 7800 XT',
                    'brand' => 'Sapphire',
                    'sku' => 'GPU-SAP-RX-7800XT',
                    'price_cents' => 49999,
                    'wattage' => 263,
                    'specs' => ['length_mm' => 320, 'memory_gb' => 16],
                ],
                [
                    'name' => 'NVIDIA GeForce RTX 4090 Founders Edition',
                    'brand' => 'NVIDIA',
                    'sku' => 'GPU-NV-RTX-4090-FE',
                    'price_cents' => 159999,
                    'wattage' => 450,
                    'specs' => ['length_mm' => 340, 'memory_gb' => 24],
                ],
            ],
            'psu' => [
                [
                    'name' => 'EVGA 450 BR',
                    'brand' => 'EVGA',
                    'sku' => 'PSU-EVGA-450-BR',
                    'price_cents' => 4999,
                    'wattage' => 450,
                    'specs' => ['efficiency' => '80+ Bronze', 'modular' => false],
                ],
                [
                    'name' => 'Corsair RM650e',
                    'brand' => 'Corsair',
                    'sku' => 'PSU-COR-RM650E',
                    'price_cents' => 9999,
                    'wattage' => 650,
                    'specs' => ['efficiency' => '80+ Gold', 'modular' => true],
                ],
                [
                    'name' => 'Seasonic Focus GX-850',
                    'brand' => 'Seasonic',
                    'sku' => 'PSU-SEA-GX-850',
                    'price_cents' => 13999,
                    'wattage' => 850,
                    'specs' => ['efficiency' => '80+ Gold', 'modular' => true],
                ],
                [
                    'name' => 'Corsair HX1000i',
                    'brand' => 'Corsair',
                    'sku' => 'PSU-COR-HX1000I',
                    'price_cents' => 19999,
                    'wattage' => 1000,
                    'specs' => ['efficiency' => '80+ Platinum', 'modular' => true],
                ],
            ],
            'case' => [
                [
                    'name' => 'Fractal Design Meshify C',
                    'brand' => 'Fractal Design',
                    'sku' => 'CASE-FD-MESHIFY-C',
                    'price_cents' => 10999,
                    'wattage' => 0,
                    'specs' => [
                        'supported_form_factors' => ['ATX', 'Micro-ATX', 'Mini-ITX'],
                        'max_gpu_length_mm' => 360,
                        'max_cooler_height_mm' => 170,
                    ],
                ],
                [
                    'name' => 'NZXT H5 Flow',
                    'brand' => 'NZXT',
                    'sku' => 'CASE-NZXT-H5-FLOW',
                    'price_cents' => 9499,
                    'wattage' => 0,
                    'specs' => [
                        'supported_form_factors' => ['ATX', 'Micro-ATX', 'Mini-ITX'],
                        'max_gpu_length_mm' => 365,
                        'max_cooler_height_mm' => 165,
                    ],
                ],
                [
                    'name' => 'Lian Li A4-H2O',
                    'brand' => 'Lian Li',
                    'sku' => 'CASE-LIAN-A4-H2O',
                    'price_cents' => 14999,
                    'wattage' => 0,
                    'specs' => [
                        'supported_form_factors' => ['Mini-ITX'],
                        'max_gpu_length_mm' => 320,
                        'max_cooler_height_mm' => 70,
                    ],
                ],
                [
                    'name' => 'Thermaltake Versa H18',
                    'brand' => 'Thermaltake',
                    'sku' => 'CASE-TT-VERSA-H18',
                    'price_cents' => 5499,
                    'wattage' => 0,
                    'specs' => [
                        'supported_form_factors' => ['Micro-ATX', 'Mini-ITX'],
                        'max_gpu_length_mm' => 300,
                        'max_cooler_height_mm' => 155,
                    ],
                ],
            ],
        ];
    }
}
