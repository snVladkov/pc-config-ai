<?php

namespace App\Models;

use Database\Factories\BuildFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $uuid
 * @property string|null $session_id
 * @property int|null $user_id
 * @property string $name
 * @property int $total_price_cents
 * @property int $estimated_wattage
 * @property-read Collection<int, BuildComponent> $buildComponents
 * @property-read Collection<int, Component> $components
 */
#[Fillable(['uuid', 'session_id', 'user_id', 'name', 'total_price_cents', 'estimated_wattage'])]
class Build extends Model
{
    /** @use HasFactory<BuildFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Build $build): void {
            $build->uuid ??= (string) Str::uuid();
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<BuildComponent, $this>
     */
    public function buildComponents(): HasMany
    {
        return $this->hasMany(BuildComponent::class);
    }

    /**
     * @return BelongsToMany<Component, $this>
     */
    public function components(): BelongsToMany
    {
        return $this->belongsToMany(Component::class)
            ->withPivot('quantity')
            ->withTimestamps();
    }

    /**
     * Recalculate the cached price and power draw from the selected parts.
     */
    public function recalculateTotals(): void
    {
        $items = $this->buildComponents()
            ->with('component.category')
            ->get();

        $totalPriceCents = $items->sum(
            fn (BuildComponent $item): int => $item->component->price_cents * $item->quantity,
        );

        $estimatedWattage = $items
            ->filter(fn (BuildComponent $item): bool => $item->component->category->slug !== 'psu')
            ->sum(fn (BuildComponent $item): int => $item->component->wattage * $item->quantity);

        $this->forceFill([
            'total_price_cents' => $totalPriceCents,
            'estimated_wattage' => $estimatedWattage,
        ])->save();
    }

    /**
     * Get the public URL for this build.
     */
    public function shareUrl(): string
    {
        return route('builds.show', $this->uuid);
    }

    /**
     * Format the build total for display.
     */
    public function formattedTotalPrice(): string
    {
        $amount = $this->total_price_cents / 100;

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
            'total_price_cents' => 'integer',
            'estimated_wattage' => 'integer',
        ];
    }
}
