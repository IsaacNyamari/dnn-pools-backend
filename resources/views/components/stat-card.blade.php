{{--
    A headline number with an optional change against before and a small trend line.
    $change is a percentage (null hides it); $invert marks metrics where up is bad.
--}}
@props(['label', 'value', 'icon' => 'chart-bar', 'tone' => 'emerald', 'hint' => null, 'change' => null, 'invert' => false, 'spark' => [], 'delay' => 0])

@php
    $tones = [
        'emerald' => ['from-emerald-400 to-emerald-600', 'var(--chart-cash)', 'shadow-emerald-500/30'],
        'blue' => ['from-blue-400 to-blue-600', 'var(--chart-mpesa)', 'shadow-blue-500/30'],
        'cyan' => ['from-cyan-400 to-cyan-600', 'var(--chart-cyan)', 'shadow-cyan-500/30'],
        'rose' => ['from-rose-400 to-rose-600', 'var(--chart-bad)', 'shadow-rose-500/30'],
        'amber' => ['from-amber-400 to-amber-600', 'var(--chart-warn)', 'shadow-amber-500/30'],
    ];
    [$gradient, $color, $shadow] = $tones[$tone] ?? $tones['emerald'];
    $good = $change === null ? null : (($change >= 0) xor $invert);
@endphp

<x-card :delay="$delay" {{ $attributes->class('relative overflow-hidden') }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="truncate text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</p>
            <p class="mt-2 text-4xl font-bold tracking-tight text-zinc-900 tabular-nums dark:text-white">{{ $value }}</p>
        </div>
        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br text-white shadow-lg {{ $gradient }} {{ $shadow }}">
            <flux:icon :name="$icon" variant="outline" class="size-6" />
        </span>
    </div>

    @if ($change !== null || $hint)
        <div class="mt-3 space-y-1">
            @if ($change !== null)
                <p @class(['flex flex-wrap items-center gap-x-1.5 text-sm font-semibold', 'text-emerald-600 dark:text-emerald-400' => $good, 'text-rose-600 dark:text-rose-400' => ! $good])>
                    <span class="inline-flex items-center gap-1 whitespace-nowrap">
                        <flux:icon :name="$change >= 0 ? 'arrow-trending-up' : 'arrow-trending-down'" variant="mini" class="size-4" />
                        {{ $change >= 0 ? '+' : '' }}{{ $change }}%
                    </span>
                    <span class="whitespace-nowrap font-normal text-zinc-500 dark:text-zinc-400">{{ __('vs yesterday') }}</span>
                </p>
            @endif
            @if ($hint)
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
            @endif
        </div>
    @endif

    @if (count($spark) > 1)
        <x-chart.spark :values="$spark" :color="$color" class="-mx-1 mt-3 h-12 w-[calc(100%+0.5rem)]" />
    @endif
</x-card>
