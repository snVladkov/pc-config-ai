<?php

use App\Models\Build;
use App\Models\BuildComponent;
use App\Models\Category;
use App\Models\Component as PcComponent;
use App\Services\BuildManager;
use App\Services\CompatibilityEngine;
use App\Services\CompatibilityResult;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('PC Builder')] #[Layout('layouts::builder')] class extends Component {
    #[Locked]
    public int $buildId;

    #[Url]
    public ?string $pick = null;

    #[Url]
    public string $search = '';

    #[Url]
    public string $brand = '';

    #[Url]
    public int $maxPrice = 0;

    #[Url]
    public bool $hideIncompatible = true;

    public bool $showPicker = false;

    public string $buildName = '';

    public bool $showResetModal = false;

    public function mount(): void
    {
        $build = $this->resolveBuild();

        $this->buildId = $build->id;
        $this->buildName = $build->name;

        if ($this->pick !== null && ! Category::query()->where('slug', $this->pick)->exists()) {
            $this->pick = null;
        }

        $this->showPicker = filled($this->pick);
    }

    private function resolveBuild(): Build
    {
        $sessionId = session()->getId();
        $buildId = session('build_id');

        if ($buildId !== null) {
            $build = Build::query()
                ->whereKey($buildId)
                ->where('session_id', $sessionId)
                ->first();

            if ($build !== null) {
                return $build;
            }
        }

        $build = Build::create([
            'session_id' => $sessionId,
            'name' => 'Untitled Build',
        ]);

        session(['build_id' => $build->id]);

        return $build;
    }

    #[Computed]
    public function build(): Build
    {
        return Build::query()
            ->with(['buildComponents.component.category'])
            ->findOrFail($this->buildId);
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->ordered()->get();
    }

    /**
     * @return Collection<string, Collection<int, BuildComponent>>
     */
    #[Computed]
    public function selectedByCategory(): Collection
    {
        return $this->build->buildComponents
            ->groupBy(fn (BuildComponent $item): string => $item->component->category->slug);
    }

    #[Computed]
    public function pickerCategory(): ?Category
    {
        if (! $this->showPicker || $this->pick === null) {
            return null;
        }

        return $this->categories->firstWhere('slug', $this->pick);
    }

    /**
     * @return Collection<int, array{component: PcComponent, compatibility: CompatibilityResult}>
     */
    #[Computed]
    public function catalog(): Collection
    {
        $category = $this->pickerCategory;

        if ($category === null) {
            return collect();
        }

        $items = $this->build->buildComponents;
        $engine = app(CompatibilityEngine::class);

        return PcComponent::query()
            ->with('category')
            ->whereBelongsTo($category)
            ->active()
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('brand', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->brand !== '', fn (Builder $query): Builder => $query->where('brand', $this->brand))
            ->when($this->maxPrice > 0, fn (Builder $query): Builder => $query->where('price_cents', '<=', $this->maxPrice * 100))
            ->orderBy('price_cents')
            ->get()
            ->map(fn (PcComponent $component): array => [
                'component' => $component,
                'compatibility' => $engine->evaluateItems($items, $component),
            ])
            ->when(
                $this->hideIncompatible,
                fn (Collection $entries): Collection => $entries
                    ->filter(fn (array $entry): bool => $entry['compatibility']->isCompatible),
            )
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    #[Computed]
    public function brands(): Collection
    {
        $category = $this->pickerCategory;

        if ($category === null) {
            return collect();
        }

        return PcComponent::query()
            ->whereBelongsTo($category)
            ->active()
            ->orderBy('brand')
            ->pluck('brand')
            ->unique()
            ->values();
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function missingRequired(): Collection
    {
        $selected = $this->selectedByCategory;

        return $this->categories
            ->filter(fn (Category $category): bool => $category->is_required && ! $selected->has($category->slug))
            ->values();
    }

    #[Computed]
    public function powerSupply(): ?PcComponent
    {
        return $this->selectedByCategory->get('psu')?->first()?->component;
    }

    #[Computed]
    public function wattagePercent(): int
    {
        $capacity = $this->powerSupply?->wattage;

        if (! $capacity) {
            return 0;
        }

        return (int) min(100, round($this->build->estimated_wattage / $capacity * 100));
    }

    public function updatedPick(?string $value): void
    {
        if ($value !== null && ! Category::query()->where('slug', $value)->exists()) {
            $this->pick = null;
            $this->showPicker = false;

            return;
        }

        $this->showPicker = filled($value);
        $this->search = '';
        $this->brand = '';
        $this->maxPrice = 0;
    }

    public function updatedShowPicker(bool $value): void
    {
        if (! $value) {
            $this->pick = null;
        }
    }

    public function openPicker(string $slug): void
    {
        $this->pick = $slug;
        $this->showPicker = true;
        $this->search = '';
        $this->brand = '';
        $this->maxPrice = 0;
    }

    public function closePicker(): void
    {
        $this->pick = null;
        $this->showPicker = false;
    }

    public function addComponent(int $componentId): void
    {
        $this->throttleMutation();

        $build = $this->authorizedBuild('addComponent');

        $component = PcComponent::query()
            ->with('category')
            ->active()
            ->find($componentId);

        if ($component === null) {
            Flux::toast(variant: 'danger', text: __('That component is no longer available.'));

            return;
        }

        $result = app(CompatibilityEngine::class)->evaluate($build, $component);

        if (! $result->isCompatible) {
            Flux::toast(variant: 'danger', text: $result->summary());

            return;
        }

        app(BuildManager::class)->addComponent($build, $component);

        $this->forgetBuildState();
        $this->closePicker();

        Flux::toast(variant: 'success', text: __(':name added to your build.', ['name' => $component->name]));
    }

    public function removeComponent(int $buildComponentId): void
    {
        $this->throttleMutation();

        $build = $this->authorizedBuild('removeComponent');

        app(BuildManager::class)->removeComponent($build, $buildComponentId);

        $this->forgetBuildState();

        Flux::toast(text: __('Component removed.'));
    }

    public function changeQuantity(int $buildComponentId, int $delta): void
    {
        $this->throttleMutation();

        $build = $this->authorizedBuild('update');
        $item = $build->buildComponents()->with('component.category')->findOrFail($buildComponentId);

        $newQuantity = max(0, min(BuildComponent::MAX_QUANTITY, $item->quantity + $delta));

        if ($newQuantity > $item->quantity) {
            $result = app(CompatibilityEngine::class)->evaluate($build, $item->component, $newQuantity);

            if (! $result->isCompatible) {
                Flux::toast(variant: 'danger', text: $result->summary());

                return;
            }
        }

        app(BuildManager::class)->updateQuantity($build, $buildComponentId, $newQuantity);

        $this->forgetBuildState();
    }

    public function saveName(): void
    {
        $this->throttleMutation();

        $build = $this->authorizedBuild('update');

        $validated = $this->validate([
            'buildName' => ['required', 'string', 'min:1', 'max:100'],
        ]);

        $build->update(['name' => $validated['buildName']]);

        unset($this->build);

        Flux::toast(variant: 'success', text: __('Build name updated.'));
    }

    public function resetBuild(): void
    {
        $this->throttleMutation();

        $build = $this->authorizedBuild('reset');

        app(BuildManager::class)->reset($build);

        $this->forgetBuildState();
        $this->showResetModal = false;

        Flux::toast(text: __('Build cleared.'));
    }

    public function copyShareLink(): void
    {
        $url = $this->build->shareUrl();

        $this->js('navigator.clipboard.writeText('.json_encode($url).')');

        Flux::toast(variant: 'success', text: __('Share link copied to clipboard.'));
    }

    private function authorizedBuild(string $ability): Build
    {
        $build = Build::query()->findOrFail($this->buildId);

        Gate::authorize($ability, $build);

        return $build;
    }

    private function forgetBuildState(): void
    {
        unset(
            $this->build,
            $this->selectedByCategory,
            $this->missingRequired,
            $this->powerSupply,
            $this->wattagePercent,
            $this->catalog,
        );
    }

    private function throttleMutation(): void
    {
        $key = 'pc-builder:'.session()->getId();

        if (RateLimiter::tooManyAttempts($key, 60)) {
            abort(429, __('Too many build changes. Give it a minute and try again.'));
        }

        RateLimiter::hit($key, 60);
    }
}; ?>

<div>
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <flux:heading size="xl">{{ __('Build your PC') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Pick parts, check compatibility, and share your build.') }}</flux:text>
            </div>

            <div class="flex flex-wrap items-start gap-2">
                <div>
                    <flux:input
                        wire:model="buildName"
                        class="w-full sm:w-64"
                        :aria-label="__('Build name')"
                        maxlength="100"
                    />
                    <flux:error name="buildName" />
                </div>

                <flux:button wire:click="saveName" icon="check" variant="filled">
                    {{ __('Save') }}
                </flux:button>

                <flux:button wire:click="$set('showResetModal', true)" icon="arrow-path" variant="ghost">
                    {{ __('Reset') }}
                </flux:button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
            <div class="space-y-4">
                @foreach ($this->categories as $category)
                    <x-builder.slot-row
                        wire:key="category-{{ $category->id }}"
                        :category="$category"
                        :items="$this->selectedByCategory->get($category->slug, collect())"
                    />
                @endforeach
            </div>

            <aside class="lg:sticky lg:top-24">
                <x-builder.summary
                    :build="$this->build"
                    :missing="$this->missingRequired"
                    :power-supply="$this->powerSupply"
                    :wattage-percent="$this->wattagePercent"
                />
            </aside>
        </div>
    </div>

    <flux:modal wire:model.self="showPicker" class="md:w-3xl">
        <div class="space-y-6">
            @if ($this->pickerCategory)
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <flux:heading size="lg">
                            {{ __('Choose :category', ['category' => $this->pickerCategory->name]) }}
                        </flux:heading>
                        <flux:text class="mt-1">
                            {{ __('Incompatible parts are blocked before they reach your build.') }}
                        </flux:text>
                    </div>

                    <flux:badge color="zinc">
                        {{ trans_choice(':count part|:count parts', $this->catalog->count()) }}
                    </flux:badge>
                </div>

                <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_10rem_10rem]">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        icon="magnifying-glass"
                        :placeholder="__('Search parts...')"
                        :aria-label="__('Search parts')"
                    />

                    <flux:select wire:model.live="brand" :aria-label="__('Filter by brand')">
                        <flux:select.option value="">{{ __('All brands') }}</flux:select.option>
                        @foreach ($this->brands as $brand)
                            <flux:select.option value="{{ $brand }}">{{ $brand }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model.live="maxPrice" :aria-label="__('Filter by price')">
                        <flux:select.option value="0">{{ __('Any price') }}</flux:select.option>
                        <flux:select.option value="100">{{ __('Up to $100') }}</flux:select.option>
                        <flux:select.option value="250">{{ __('Up to $250') }}</flux:select.option>
                        <flux:select.option value="500">{{ __('Up to $500') }}</flux:select.option>
                        <flux:select.option value="1000">{{ __('Up to $1,000') }}</flux:select.option>
                    </flux:select>
                </div>

                <flux:switch
                    wire:model.live="hideIncompatible"
                    :label="__('Hide incompatible parts')"
                    align="left"
                />

                <div wire:loading class="space-y-3">
                    <flux:skeleton class="h-24 w-full rounded-lg" />
                    <flux:skeleton class="h-24 w-full rounded-lg" />
                    <flux:skeleton class="h-24 w-full rounded-lg" />
                </div>

                <div wire:loading.remove class="max-h-[55vh] space-y-3 overflow-y-auto pe-1">
                    @forelse ($this->catalog as $entry)
                        <div
                            wire:key="catalog-{{ $entry['component']->id }}"
                            class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700"
                        >
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold">{{ $entry['component']->name }}</span>
                                        <flux:badge size="sm" color="zinc">{{ $entry['component']->brand }}</flux:badge>
                                    </div>

                                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $entry['component']->specSummary() }}
                                    </p>
                                </div>

                                <div class="flex shrink-0 items-center gap-3">
                                    <span class="text-sm font-semibold tabular-nums">
                                        {{ $entry['component']->formattedPrice() }}
                                    </span>

                                    <flux:button
                                        size="sm"
                                        variant="primary"
                                        wire:click="addComponent({{ $entry['component']->id }})"
                                        :disabled="! $entry['compatibility']->isCompatible"
                                    >
                                        {{ __('Add') }}
                                    </flux:button>
                                </div>
                            </div>

                            @if (! $entry['compatibility']->isCompatible)
                                <flux:callout variant="warning" icon="exclamation-triangle" class="mt-3">
                                    <flux:callout.text>{{ $entry['compatibility']->summary() }}</flux:callout.text>
                                </flux:callout>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-lg border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                            <flux:icon.magnifying-glass class="mx-auto size-8 text-zinc-400" />
                            <flux:text class="mt-2">{{ __('No parts match your filters.') }}</flux:text>
                        </div>
                    @endforelse
                </div>
            @endif
        </div>
    </flux:modal>

    <flux:modal wire:model.self="showResetModal" class="md:w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Clear this build?') }}</flux:heading>
                <flux:text class="mt-2">
                    {{ __('Every selected component will be removed. This cannot be undone.') }}
                </flux:text>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" wire:click="$set('showResetModal', false)">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button variant="danger" wire:click="resetBuild">
                    {{ __('Clear build') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
