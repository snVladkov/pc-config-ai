<?php

namespace App\Services;

use App\Models\Build;
use App\Models\BuildComponent;
use App\Models\Component;
use Illuminate\Support\Collection;

class CompatibilityEngine
{
    /**
     * Evaluate a candidate component against the current contents of a build.
     */
    public function evaluate(Build $build, Component $candidate, int $quantity = 1): CompatibilityResult
    {
        $items = $build->buildComponents()->with('component.category')->get();

        return $this->evaluateItems($items, $candidate, $quantity);
    }

    /**
     * Evaluate a candidate against an already loaded set of build items.
     *
     * @param  Collection<int, BuildComponent>  $items
     */
    public function evaluateItems(Collection $items, Component $candidate, int $quantity = 1): CompatibilityResult
    {
        $candidate->loadMissing('category');
        $items->each(fn (BuildComponent $item) => $item->component->loadMissing('category'));

        $entries = $items
            ->filter(function (BuildComponent $item) use ($candidate): bool {
                if ($item->component_id === $candidate->id) {
                    return false;
                }

                if ($candidate->category->allows_multiple) {
                    return true;
                }

                return $item->component->category_id !== $candidate->category_id;
            })
            ->map(fn (BuildComponent $item): array => [
                'component' => $item->component,
                'quantity' => $item->quantity,
            ])
            ->values();

        $entries->push([
            'component' => $candidate,
            'quantity' => max(1, $quantity),
        ]);

        /** @var Collection<string, Collection<int, array{component: Component, quantity: int}>> $byCategory */
        $byCategory = $entries->groupBy(
            fn (array $entry): string => $entry['component']->category->slug,
        );

        $reasons = array_values(array_unique([
            ...$this->socketConflicts($byCategory),
            ...$this->memoryConflicts($byCategory),
            ...$this->motherboardCaseConflicts($byCategory),
            ...$this->gpuCaseConflicts($byCategory),
            ...$this->coolerCaseConflicts($byCategory),
            ...$this->powerConflicts($entries, $byCategory),
        ]));

        return $reasons === []
            ? CompatibilityResult::compatible()
            : CompatibilityResult::incompatible(...$reasons);
    }

    /**
     * @param  Collection<string, Collection<int, array{component: Component, quantity: int}>>  $byCategory
     * @return list<string>
     */
    private function socketConflicts(Collection $byCategory): array
    {
        $reasons = [];

        foreach ($byCategory->get('cpu', collect()) as $cpu) {
            foreach ($byCategory->get('motherboard', collect()) as $motherboard) {
                $cpuSocket = $this->spec($cpu['component'], 'socket');
                $motherboardSocket = $this->spec($motherboard['component'], 'socket');

                if ($cpuSocket !== null && $motherboardSocket !== null && $cpuSocket !== $motherboardSocket) {
                    $reasons[] = "The {$cpu['component']->name} requires socket {$cpuSocket}, but the {$motherboard['component']->name} uses {$motherboardSocket}.";
                }
            }
        }

        return $reasons;
    }

    /**
     * @param  Collection<string, Collection<int, array{component: Component, quantity: int}>>  $byCategory
     * @return list<string>
     */
    private function memoryConflicts(Collection $byCategory): array
    {
        $reasons = [];
        $memoryModules = $byCategory->get('ram', collect());

        foreach ($byCategory->get('motherboard', collect()) as $motherboard) {
            $ramType = $this->spec($motherboard['component'], 'ram_type');

            foreach ($memoryModules as $memoryModule) {
                $moduleType = $this->spec($memoryModule['component'], 'ram_type');

                if ($ramType !== null && $moduleType !== null && $ramType !== $moduleType) {
                    $reasons[] = "The {$memoryModule['component']->name} is {$moduleType}, but the {$motherboard['component']->name} supports {$ramType}.";
                }
            }

            $slots = $this->spec($motherboard['component'], 'ram_slots');

            if ($slots !== null) {
                $sticks = $memoryModules->sum('quantity');

                if ($sticks > $slots) {
                    $reasons[] = "This build uses {$sticks} memory sticks, but the {$motherboard['component']->name} has only {$slots} slots.";
                }
            }
        }

        return $reasons;
    }

    /**
     * @param  Collection<string, Collection<int, array{component: Component, quantity: int}>>  $byCategory
     * @return list<string>
     */
    private function motherboardCaseConflicts(Collection $byCategory): array
    {
        $reasons = [];

        foreach ($byCategory->get('case', collect()) as $case) {
            $supported = $this->spec($case['component'], 'supported_form_factors', []);

            foreach ($byCategory->get('motherboard', collect()) as $motherboard) {
                $formFactor = $this->spec($motherboard['component'], 'form_factor');

                if (
                    is_array($supported)
                    && $supported !== []
                    && $formFactor !== null
                    && ! in_array($formFactor, $supported, true)
                ) {
                    $reasons[] = "The {$case['component']->name} does not support {$formFactor} motherboards.";
                }
            }
        }

        return $reasons;
    }

    /**
     * @param  Collection<string, Collection<int, array{component: Component, quantity: int}>>  $byCategory
     * @return list<string>
     */
    private function gpuCaseConflicts(Collection $byCategory): array
    {
        $reasons = [];

        foreach ($byCategory->get('case', collect()) as $case) {
            $maxLength = $this->spec($case['component'], 'max_gpu_length_mm');

            foreach ($byCategory->get('gpu', collect()) as $gpu) {
                $length = $this->spec($gpu['component'], 'length_mm');

                if ($maxLength !== null && $length !== null && $length > $maxLength) {
                    $reasons[] = "The {$gpu['component']->name} is {$length} mm long, but the {$case['component']->name} supports GPUs up to {$maxLength} mm.";
                }
            }
        }

        return $reasons;
    }

    /**
     * @param  Collection<string, Collection<int, array{component: Component, quantity: int}>>  $byCategory
     * @return list<string>
     */
    private function coolerCaseConflicts(Collection $byCategory): array
    {
        $reasons = [];

        foreach ($byCategory->get('case', collect()) as $case) {
            $maxHeight = $this->spec($case['component'], 'max_cooler_height_mm');

            foreach ($byCategory->get('cpu-cooler', collect()) as $cooler) {
                $height = $this->spec($cooler['component'], 'height_mm');

                if ($maxHeight !== null && $height !== null && $height > $maxHeight) {
                    $reasons[] = "The {$cooler['component']->name} is {$height} mm tall, but the {$case['component']->name} supports coolers up to {$maxHeight} mm.";
                }
            }
        }

        return $reasons;
    }

    /**
     * @param  Collection<int, array{component: Component, quantity: int}>  $entries
     * @param  Collection<string, Collection<int, array{component: Component, quantity: int}>>  $byCategory
     * @return list<string>
     */
    private function powerConflicts(Collection $entries, Collection $byCategory): array
    {
        $powerSupplies = $byCategory->get('psu', collect());

        if ($powerSupplies->isEmpty()) {
            return [];
        }

        $draw = $entries
            ->filter(fn (array $entry): bool => $entry['component']->category->slug !== 'psu')
            ->sum(fn (array $entry): int => $entry['component']->wattage * $entry['quantity']);

        $required = (int) ceil($draw * 1.2);
        $reasons = [];

        foreach ($powerSupplies as $powerSupply) {
            $capacity = $powerSupply['component']->wattage;

            if ($capacity < $required) {
                $reasons[] = "The {$powerSupply['component']->name} provides {$capacity} W, but this build draws {$draw} W and needs at least {$required} W (20% headroom).";
            }
        }

        return $reasons;
    }

    private function spec(Component $component, string $key, mixed $default = null): mixed
    {
        return $component->spec($key, $default);
    }
}
