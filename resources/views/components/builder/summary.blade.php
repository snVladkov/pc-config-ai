@props([
    'build',
    'missing',
    'powerSupply' => null,
    'wattagePercent' => 0,
])

<flux:card class="space-y-5">
    <div class="flex items-center justify-between gap-3">
        <flux:heading size="sm">{{ __('Build Summary') }}</flux:heading>
        <flux:badge size="sm" color="zinc">
            {{ trans_choice(':count part|:count parts', $build->buildComponents->count()) }}
        </flux:badge>
    </div>

    @if ($build->buildComponents->isEmpty())
        <div class="rounded-lg border border-dashed border-zinc-300 p-6 text-center dark:border-zinc-700">
            <flux:icon.cube class="mx-auto size-8 text-zinc-400" />
            <flux:text class="mt-2">{{ __('Start by adding a CPU or motherboard.') }}</flux:text>
        </div>
    @else
        <div class="space-y-2">
            @foreach ($build->buildComponents as $item)
                <div wire:key="summary-{{ $item->id }}" class="flex items-center justify-between gap-3 text-sm">
                    <span class="truncate text-zinc-600 dark:text-zinc-300">
                        {{ $item->component->name }}
                        @if ($item->quantity > 1)
                            <span class="text-zinc-400">×{{ $item->quantity }}</span>
                        @endif
                    </span>
                    <span class="shrink-0 tabular-nums">{{ $item->formattedPrice() }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <flux:separator />

    <div class="flex items-baseline justify-between gap-3">
        <flux:text>{{ __('Total') }}</flux:text>
        <span class="text-2xl font-semibold tabular-nums">{{ $build->formattedTotalPrice() }}</span>
    </div>

    <div class="space-y-2">
        <div class="flex items-center justify-between text-sm">
            <span class="text-zinc-600 dark:text-zinc-300">{{ __('Estimated wattage') }}</span>
            <span class="font-medium tabular-nums">
                {{ $build->estimated_wattage }} W
                @if ($powerSupply)
                    / {{ $powerSupply->wattage }} W
                @endif
            </span>
        </div>

        <flux:progress
            :value="$wattagePercent"
            :color="$wattagePercent > 90 ? 'red' : ($wattagePercent > 75 ? 'amber' : 'green')"
        />

        @unless ($powerSupply)
            <flux:text class="text-xs">{{ __('Add a power supply to check capacity.') }}</flux:text>
        @endunless
    </div>

    @if ($missing->isNotEmpty())
        <div class="space-y-2 rounded-lg bg-amber-50 p-3 dark:bg-amber-950/40">
            <p class="text-xs font-medium text-amber-800 dark:text-amber-200">{{ __('Missing parts') }}</p>
            <ul class="space-y-1">
                @foreach ($missing as $category)
                    <li wire:key="missing-{{ $category->id }}" class="flex items-center gap-2 text-xs text-amber-700 dark:text-amber-300">
                        <flux:icon.exclamation-circle class="size-4" />
                        {{ $category->name }}
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="flex items-center gap-2 rounded-lg bg-green-50 p-3 text-xs font-medium text-green-700 dark:bg-green-950/40 dark:text-green-300">
            <flux:icon.check-circle class="size-4" />
            {{ __('Your build is complete.') }}
        </div>
    @endif

    <flux:button class="w-full" icon="share" wire:click="copyShareLink">
        {{ __('Copy share link') }}
    </flux:button>

    <flux:text class="break-all text-xs">
        {{ $build->shareUrl() }}
    </flux:text>
</flux:card>
