@props([
    'category',
    'items',
])

<section class="rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-700 dark:bg-zinc-800">
    <header class="flex items-center justify-between gap-4 border-b border-zinc-100 px-4 py-3 dark:border-zinc-700/60">
        <div class="flex min-w-0 items-center gap-2">
            <flux:heading size="sm" class="truncate">{{ $category->name }}</flux:heading>

            @if ($category->is_required)
                <flux:badge size="sm" color="zinc">{{ __('Required') }}</flux:badge>
            @endif

            @if ($category->allows_multiple)
                <flux:badge size="sm" color="zinc">{{ __('Multiple') }}</flux:badge>
            @endif
        </div>

        <flux:button size="sm" variant="ghost" icon="plus" wire:click="openPicker('{{ $category->slug }}')">
            {{ __('Add') }}
        </flux:button>
    </header>

    <div class="divide-y divide-zinc-100 dark:divide-zinc-700/60">
        @forelse ($items as $item)
            <div
                wire:key="build-component-{{ $item->id }}"
                class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="truncate text-sm font-medium">{{ $item->component->name }}</span>
                        <flux:badge size="sm" color="zinc">{{ $item->component->brand }}</flux:badge>

                        @if ($item->quantity > 1)
                            <flux:badge size="sm" color="blue">×{{ $item->quantity }}</flux:badge>
                        @endif
                    </div>

                    <p class="mt-0.5 truncate text-xs text-zinc-500 dark:text-zinc-400">
                        {{ $item->component->specSummary() }}
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    @if ($category->allows_multiple)
                        <div class="flex items-center gap-1 rounded-md border border-zinc-200 px-1 dark:border-zinc-700">
                            <flux:button
                                size="xs"
                                variant="ghost"
                                icon="minus"
                                wire:click="changeQuantity({{ $item->id }}, -1)"
                                :aria-label="__('Decrease quantity')"
                            />
                            <span class="min-w-6 text-center text-xs tabular-nums">{{ $item->quantity }}</span>
                            <flux:button
                                size="xs"
                                variant="ghost"
                                icon="plus"
                                wire:click="changeQuantity({{ $item->id }}, 1)"
                                :aria-label="__('Increase quantity')"
                            />
                        </div>
                    @endif

                    <span class="text-sm font-semibold tabular-nums">{{ $item->formattedPrice() }}</span>

                    <flux:button
                        size="xs"
                        variant="ghost"
                        icon="trash"
                        wire:click="removeComponent({{ $item->id }})"
                        wire:confirm="{{ __('Remove this component?') }}"
                        :aria-label="__('Remove')"
                    />
                </div>
            </div>
        @empty
            <div class="flex items-center gap-3 px-4 py-6 text-sm text-zinc-500 dark:text-zinc-400">
                <flux:icon.cube class="size-5" />
                {{ __('Nothing selected yet.') }}
            </div>
        @endforelse
    </div>
</section>
