<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
        <header class="sticky top-0 z-40 border-b border-zinc-200 bg-white/90 backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/90">
            <div class="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <x-app-logo href="{{ route('home') }}" wire:navigate />

                <nav class="flex items-center gap-2">
                    @auth
                        <flux:button :href="route('dashboard')" variant="ghost" size="sm" wire:navigate>
                            {{ __('Dashboard') }}
                        </flux:button>
                    @else
                        @if (Route::has('login'))
                            <flux:button :href="route('login')" variant="ghost" size="sm" wire:navigate>
                                {{ __('Log in') }}
                            </flux:button>
                        @endif

                        @if (Route::has('register'))
                            <flux:button :href="route('register')" size="sm" wire:navigate>
                                {{ __('Register') }}
                            </flux:button>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            {{ $slot }}
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
