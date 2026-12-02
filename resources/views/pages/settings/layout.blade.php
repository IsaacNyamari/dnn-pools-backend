@php
    $links = [
        ['profile.edit', 'user-circle', __('Profile')],
        ['security.edit', 'shield-check', __('Security')],
        ['appearance.edit', 'paint-brush', __('Appearance')],
    ];
@endphp

<div class="grid items-start gap-5 lg:grid-cols-[15rem_minmax(0,1fr)]">
    <x-card class="!p-3" aria-label="{{ __('Settings') }}">
        <nav class="flex gap-1 overflow-x-auto lg:flex-col">
            @foreach ($links as [$route, $icon, $label])
                <a href="{{ route($route) }}" wire:navigate @class([
                    'flex shrink-0 items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-medium transition',
                    'brand-gradient text-white shadow-md shadow-cyan-500/20' => request()->routeIs($route),
                    'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-white/5' => ! request()->routeIs($route),
                ]) @if (request()->routeIs($route)) aria-current="page" @endif>
                    <flux:icon :name="$icon" variant="outline" class="size-5" />{{ $label }}
                </a>
            @endforeach
        </nav>
    </x-card>

    <x-card :delay="60">
        <h2 class="text-lg font-semibold tracking-tight">{{ $heading ?? '' }}</h2>
        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $subheading ?? '' }}</p>

        <div class="mt-5 w-full max-w-xl">
            {{ $slot }}
        </div>
    </x-card>
</div>
