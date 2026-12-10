<?php

namespace App\Services;

use App\Models\Build;
use App\Models\BuildComponent;
use App\Models\Component;
use Illuminate\Database\Eloquent\Builder;

class BuildManager
{
    /**
     * Attach a component, replacing single-slot parts and stacking multi-slot quantities.
     */
    public function addComponent(Build $build, Component $component, int $quantity = 1): BuildComponent
    {
        $component->loadMissing('category');
        $quantity = max(1, min(BuildComponent::MAX_QUANTITY, $quantity));

        if (! $component->category->allows_multiple) {
            $build->buildComponents()
                ->whereHas('component', fn (Builder $query) => $query->where('category_id', $component->category_id))
                ->delete();
        }

        $item = $build->buildComponents()->firstOrNew(['component_id' => $component->id]);
        $item->quantity = min(
            BuildComponent::MAX_QUANTITY,
            ($item->exists ? $item->quantity : 0) + $quantity,
        );
        $item->save();

        $build->recalculateTotals();

        return $item;
    }

    /**
     * Remove a selected part from the build.
     */
    public function removeComponent(Build $build, int $buildComponentId): void
    {
        $build->buildComponents()->whereKey($buildComponentId)->delete();

        $build->recalculateTotals();
    }

    /**
     * Set the quantity of a selected part, removing it when the quantity reaches zero.
     */
    public function updateQuantity(Build $build, int $buildComponentId, int $quantity): void
    {
        $item = $build->buildComponents()->findOrFail($buildComponentId);

        if ($quantity < 1) {
            $item->delete();
        } else {
            $item->update(['quantity' => min(BuildComponent::MAX_QUANTITY, $quantity)]);
        }

        $build->recalculateTotals();
    }

    /**
     * Remove every part from the build.
     */
    public function reset(Build $build): void
    {
        $build->buildComponents()->delete();

        $build->recalculateTotals();
    }

    /**
     * Copy a shared build into a new build owned by the given guest session.
     */
    public function cloneIntoSession(Build $source, string $sessionId): Build
    {
        $source->loadMissing('buildComponents');

        $clone = Build::create([
            'session_id' => $sessionId,
            'name' => $source->name,
        ]);

        foreach ($source->buildComponents as $item) {
            $clone->buildComponents()->create([
                'component_id' => $item->component_id,
                'quantity' => $item->quantity,
            ]);
        }

        $clone->recalculateTotals();

        return $clone;
    }
}
