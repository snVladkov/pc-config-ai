<?php

namespace App\Models;

use Database\Factories\ComponentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property string $brand
 * @property string $sku
 * @property int $price_cents
 * @property int $wattage
 * @property string|null $image_url
 * @property array<string, mixed> $specs
 * @property bool $is_active
 * @property-read Category $category
 */
#[Fillable([
    'category_id',
    'name',
    'brand',
    'sku',
    'price_cents',
    'wattage',
    'image_url',
    'specs',
    'is_active',
])]
class Component extends Model
{
    /** @use HasFactory<ComponentFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Retrieve a nested value from the component's specs payload.
     */
    public function spec(string $key, mixed $default = null): mixed
    {
        return data_get($this->specs, $key, $default);
    }

    /**
     * Limit the query to components that are available in the catalog.
     *
     * @param  Builder<Component>  $query
     * @return Builder<Component>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Format the catalog price for display.
     */
    public function formattedPrice(): string
    {
        $amount = $this->price_cents / 100;

        return Number::currency($amount, 'USD') ?: '$'.number_format($amount, 2);
    }

    /**
     * Get a short, human-readable line describing the most relevant specs.
     */
    public function specSummary(): string
    {
        return collect($this->specs)
            ->filter(fn (mixed $value): bool => is_scalar($value))
            ->take(3)
            ->map(fn (mixed $value, string $key): string => Str::headline($key).': '.$value)
            ->implode(' • ');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'wattage' => 'integer',
            'specs' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
