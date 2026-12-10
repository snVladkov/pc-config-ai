<?php

namespace App\Models;

use Database\Factories\BuildComponentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Number;

/**
 * @property int $id
 * @property int $build_id
 * @property int $component_id
 * @property int $quantity
 * @property-read Build $build
 * @property-read Component $component
 */
#[Fillable(['build_id', 'component_id', 'quantity'])]
class BuildComponent extends Model
{
    /** @use HasFactory<BuildComponentFactory> */
    use HasFactory;

    public const MAX_QUANTITY = 4;

    /**
     * @return BelongsTo<Build, $this>
     */
    public function build(): BelongsTo
    {
        return $this->belongsTo(Build::class);
    }

    /**
     * @return BelongsTo<Component, $this>
     */
    public function component(): BelongsTo
    {
        return $this->belongsTo(Component::class);
    }

    /**
     * Format the line price (unit price multiplied by quantity) for display.
     */
    public function formattedPrice(): string
    {
        $amount = $this->component->price_cents * $this->quantity / 100;

        return Number::currency($amount, 'USD') ?: '$'.number_format($amount, 2);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }
}
