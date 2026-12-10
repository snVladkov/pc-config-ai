<?php

use App\Models\Build;
use App\Models\BuildComponent;
use App\Models\Category;
use App\Models\Component as PcComponent;
use App\Services\BuildManager;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Shared Build')] #[Layout('layouts::builder')] class extends Component {
    #[Locked]
    public Build $build;

    public function mount(Build $build): void
    {
        $this->build = $build->load('buildComponents.component.category');
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function missingRequired(): Collection
    {
        $selected = $this->build->buildComponents
            ->map(fn (BuildComponent $item): string => $item->component->category->slug)
            ->unique();

        return Category::query()
            ->ordered()
            ->where('is_required', true)
            ->get()
            ->reject(fn (Category $category): bool => $selected->contains($category->slug))
            ->values();
    }

    #[Computed]
    public function powerSupply(): ?PcComponent
    {
        return $this->build->buildComponents
            ->first(fn (BuildComponent $item): bool => $item->component->category->slug === 'psu')
            ?->component;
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

    public function cloneBuild(): void
    {
        $this->throttleMutation();

        $clone = app(BuildManager::class)->cloneIntoSession($this->build, session()->getId());

        session(['build_id' => $clone->id]);

        $this->redirect(route('home'), navigate: true);
    }

    public function copyShareLink(): void
    {
        $url = $this->build->shareUrl();

        $this->js('navigator.clipboard.writeText('.json_encode($url).')');

        Flux::toast(variant: 'success', text: __('Share link copied to clipboard.'));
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
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <flux:badge color="blue">{{ __('Shared build') }}</flux:badge>
                <flux:heading size="xl" class="mt-2">{{ $build->name }}</flux:heading>
                <flux:text class="mt-1">
                    {{ __('Viewing a shared configuration. Clone it to make it yours.') }}
                </flux:text>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <flux:button :href="route('home')" variant="ghost" wire:navigate>
                    {{ __('Back to builder') }}
                </flux:button>

                <flux:button variant="primary" icon="document-duplicate" wire:click="cloneBuild">
                    {{ __('Clone into my build') }}
                </flux:button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
            <flux:card class="divide-y divide-zinc-100 dark:divide-zinc-700/60">
                @forelse ($build->buildComponents->sortBy(fn ($item) => $item->component->category->sort_order) as $item)
                    <div
                        wire:key="shared-{{ $item->id }}"
                        class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <p class="text-xs uppercase tracking-wide text-zinc-500">
                                {{ $item->component->category->name }}
                            </p>
                            <p class="truncate text-sm font-medium">{{ $item->component->name }}</p>
                            <p class="truncate text-xs text-zinc-500">{{ $item->component->specSummary() }}</p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            @if ($item->quantity > 1)
                                <flux:badge size="sm" color="blue">×{{ $item->quantity }}</flux:badge>
                            @endif

                            <span class="text-sm font-semibold tabular-nums">{{ $item->formattedPrice() }}</span>
                        </div>
                    </div>
                @empty
                    <flux:text>{{ __('This build has no components yet.') }}</flux:text>
                @endforelse
            </flux:card>

            <aside class="lg:sticky lg:top-24">
                <x-builder.summary
                    :build="$build"
                    :missing="$this->missingRequired"
                    :power-supply="$this->powerSupply"
                    :wattage-percent="$this->wattagePercent"
                />
            </aside>
        </div>
    </div>
</div>
