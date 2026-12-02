<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="app-bg min-h-screen text-zinc-900 antialiased dark:text-zinc-100">
        @php
            $user = auth()->user();
            $directed = $user->dashboardTeam();
            $role = $user->is_system_admin ? __('System administrator') : ($directed ? __('Director') : __('Attendant'));
        @endphp

        <div x-data="{ open: false }" x-on:keydown.escape.window="open = false" class="flex min-h-screen gap-5 p-3 lg:p-5">
            {{-- Dim the page behind the menu on phones. --}}
            <div x-show="open" x-cloak x-transition.opacity x-on:click="open = false" class="fixed inset-0 z-30 bg-zinc-950/60 backdrop-blur-sm lg:hidden"></div>

            <aside
                x-bind:class="open ? 'translate-x-0' : '-translate-x-[115%] lg:translate-x-0'"
                class="brand-panel fixed inset-y-3 start-3 z-40 flex w-72 max-w-[calc(100vw-1.5rem)] flex-col rounded-[2rem] p-5 text-zinc-300 shadow-2xl shadow-zinc-950/30 transition-transform duration-300 lg:sticky lg:inset-y-auto lg:top-5 lg:h-[calc(100vh-2.5rem)] lg:shrink-0"
            >
                <div class="flex items-center justify-between">
                    <a href="{{ route('app.home') }}" wire:navigate class="flex items-center gap-3">
                        <x-app-logo-icon class="size-11 drop-shadow-[0_4px_14px_rgb(6_182_212/0.45)]" />
                        <span class="grid leading-tight">
                            <span class="text-sm font-bold tracking-wide text-white">DNN Pool Tables</span>
                            <span class="text-[0.7rem] font-medium uppercase tracking-[0.18em] text-zinc-500">Tech</span>
                        </span>
                    </a>
                    <button type="button" x-on:click="open = false" class="rounded-xl p-2 text-zinc-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="{{ __('Close menu') }}">
                        <flux:icon name="x-mark" class="size-5" />
                    </button>
                </div>

                @if ($directed)
                    <div class="mt-6 rounded-2xl bg-white/5 p-2 ring-1 ring-white/10">
                        <livewire:team-switcher />
                    </div>
                @endif

                <nav class="mt-6 flex-1 space-y-6 overflow-y-auto pe-1" aria-label="{{ __('Main') }}">
                    @if ($user->is_system_admin)
                        <div class="space-y-1">
                            <p class="px-3 pb-1 text-[0.68rem] font-semibold uppercase tracking-[0.18em] text-zinc-500">{{ __('Platform') }}</p>
                            <x-nav-item :href="route('admin.overview')" icon="chart-pie" :active="request()->routeIs('admin.overview')">{{ __('Overview') }}</x-nav-item>
                            <x-nav-item :href="route('admin.institutions.index')" icon="building-storefront" :active="request()->routeIs('admin.institutions.*')">{{ __('Institutions') }}</x-nav-item>
                            <x-nav-item :href="route('admin.deployment')" icon="rocket-launch" :active="request()->routeIs('admin.deployment')">{{ __('Deployment') }}</x-nav-item>
                        </div>
                    @endif

                    @if ($directed)
                        <div class="space-y-1">
                            <p class="px-3 pb-1 text-[0.68rem] font-semibold uppercase tracking-[0.18em] text-zinc-500">{{ __('Institution') }}</p>
                            <x-nav-item :href="route('dashboard', ['current_team' => $directed->slug])" icon="squares-2x2" :active="request()->routeIs('dashboard')">{{ __('Dashboard') }}</x-nav-item>
                            <x-nav-item :href="route('institution.attendants', ['current_team' => $directed->slug])" icon="user-group" :active="request()->routeIs('institution.attendants')">{{ __('Attendants') }}</x-nav-item>
                            <x-nav-item :href="route('institution.games', ['current_team' => $directed->slug])" icon="play-circle" :active="request()->routeIs('institution.games')">{{ __('Games') }}</x-nav-item>
                            <x-nav-item :href="route('institution.shifts', ['current_team' => $directed->slug])" icon="clock" :active="request()->routeIs('institution.shifts')">{{ __('Shifts') }}</x-nav-item>
                            <x-nav-item :href="route('institution.tables', ['current_team' => $directed->slug])" icon="key" :active="request()->routeIs('institution.tables')">{{ __('Tables') }}</x-nav-item>
                        </div>
                    @endif

                    <div class="space-y-1">
                        <p class="px-3 pb-1 text-[0.68rem] font-semibold uppercase tracking-[0.18em] text-zinc-500">{{ __('Account') }}</p>
                        <x-nav-item :href="route('profile.edit')" icon="cog-6-tooth" :active="request()->routeIs('profile.edit', 'security.edit', 'appearance.edit')">{{ __('Settings') }}</x-nav-item>
                    </div>
                </nav>

                <div class="mt-4 flex items-center gap-3 rounded-2xl bg-white/5 p-3 ring-1 ring-white/10">
                    <x-avatar :name="$user->name" class="size-10" />
                    <div class="min-w-0 flex-1 leading-tight">
                        <p class="truncate text-sm font-semibold text-white">{{ $user->name }}</p>
                        <p class="truncate text-xs text-zinc-400">{{ $role }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-xl p-2 text-zinc-400 transition hover:bg-white/10 hover:text-white" title="{{ __('Log out') }}" aria-label="{{ __('Log out') }}" data-test="logout-button">
                            <flux:icon name="arrow-right-start-on-rectangle" class="size-5" />
                        </button>
                    </form>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col gap-5">
                {{-- Top bar --}}
                <header class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <button type="button" x-on:click="open = true" class="surface flex size-11 items-center justify-center rounded-2xl text-zinc-600 dark:text-zinc-300 lg:hidden" aria-label="{{ __('Open menu') }}">
                            <flux:icon name="bars-3" class="size-5" />
                        </button>
                        <div class="flex items-center gap-2 lg:hidden">
                            <x-app-logo-icon class="size-8" />
                        </div>
                    </div>

                    <div class="ms-auto flex items-center gap-2">
                        <span class="surface hidden items-center gap-2 rounded-2xl px-4 py-2.5 text-sm font-medium text-zinc-600 dark:text-zinc-300 sm:flex">
                            <flux:icon name="calendar-days" class="size-4 text-brand-emerald" />
                            {{ now()->setTimezone(config('pool.timezone'))->format('D, d M Y') }}
                        </span>
                        <button type="button" x-data x-on:click="$flux.dark = ! $flux.dark" class="surface flex size-11 items-center justify-center rounded-2xl text-zinc-600 transition hover:text-brand-emerald dark:text-zinc-300" title="{{ __('Switch light or dark') }}" aria-label="{{ __('Switch light or dark') }}">
                            <flux:icon name="moon" class="size-5 dark:hidden" />
                            <flux:icon name="sun" class="hidden size-5 dark:block" />
                        </button>
                        <a href="{{ route('profile.edit') }}" wire:navigate class="surface flex items-center gap-2 rounded-2xl py-1.5 pe-4 ps-1.5" title="{{ __('Settings') }}">
                            <x-avatar :name="$user->name" class="size-8" />
                            <span class="hidden text-sm font-semibold sm:block">{{ $user->name }}</span>
                        </a>
                    </div>
                </header>

                <main class="flex min-w-0 flex-1 flex-col gap-5">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
