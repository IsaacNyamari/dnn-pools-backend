{{-- A progress ring in the logo's ring colours. $value is a percentage, or null when there is nothing to measure. --}}
@props(['value' => null, 'size' => 'size-36', 'label' => null])

@php
    $id = 'ring-'.\Illuminate\Support\Str::random(8);
    $percent = $value === null ? 0 : max(0, min(100, $value));
@endphp

<div {{ $attributes->class(['relative inline-flex shrink-0', $size]) }}>
    <svg viewBox="0 0 42 42" class="size-full -rotate-90" role="img" aria-label="{{ $label ?? __('Progress') }}">
        <defs>
            <linearGradient id="{{ $id }}" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#10b981" />
                <stop offset="0.55" stop-color="#06b6d4" />
                <stop offset="1" stop-color="#3b82f6" />
            </linearGradient>
        </defs>
        <circle cx="21" cy="21" r="15.9155" fill="none" stroke="var(--chart-grid)" stroke-width="4" />
        @if ($percent > 0)
            <circle cx="21" cy="21" r="15.9155" fill="none" stroke="url(#{{ $id }})" stroke-width="4" stroke-linecap="round"
                stroke-dasharray="{{ round($percent, 1) }} {{ round(100 - $percent, 1) }}" />
        @endif
    </svg>
    <div class="absolute inset-0 flex flex-col items-center justify-center">
        @if ($value === null)
            <span class="text-2xl font-bold text-zinc-400">—</span>
        @else
            <span class="text-3xl font-bold tracking-tight text-zinc-900 tabular-nums dark:text-white">{{ round($percent) }}<span class="text-lg">%</span></span>
        @endif
        @if ($label)
            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $label }}</span>
        @endif
    </div>
</div>
