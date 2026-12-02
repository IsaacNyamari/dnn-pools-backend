{{--
    Donut with a legend. $segments: [['label' => 'Cash', 'value' => 12, 'color' => 'var(--chart-cash)'], ...]
    The slot is the text in the middle.
--}}
@props(['segments', 'size' => 'size-40'])

@php
    $total = array_sum(array_column($segments, 'value'));
    $offset = 0;
    $circle = 2 * M_PI * 15.9155; // a circle whose length is 100, so values are plain percentages
@endphp

<div {{ $attributes->class('flex flex-col items-center gap-5 sm:flex-row sm:justify-center sm:gap-6') }}>
    <div class="relative shrink-0 {{ $size }}">
        <svg viewBox="0 0 42 42" class="size-full -rotate-90" role="img" aria-label="{{ __('Share of each payment type') }}">
            <circle cx="21" cy="21" r="15.9155" fill="none" stroke="var(--chart-grid)" stroke-width="5" />
            @if ($total > 0)
                @foreach ($segments as $segment)
                    @php
                        $share = $segment['value'] / $total * 100;
                        $gap = count(array_filter($segments, fn ($s) => $s['value'] > 0)) > 1 ? 1.2 : 0;
                        $dash = max(0, $share - $gap);
                    @endphp
                    @if ($segment['value'] > 0)
                        <circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $segment['color'] }}" stroke-width="5" stroke-linecap="round"
                            stroke-dasharray="{{ round($dash, 2) }} {{ round(100 - $dash, 2) }}" stroke-dashoffset="{{ round(-$offset, 2) }}">
                            <title>{{ $segment['label'] }}: {{ $segment['value'] }}</title>
                        </circle>
                    @endif
                    @php $offset += $share; @endphp
                @endforeach
            @endif
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">{{ $slot }}</div>
    </div>

    <ul class="w-full min-w-0 max-w-56 space-y-3 sm:w-auto sm:flex-1">
        @foreach ($segments as $segment)
            <li class="flex items-center justify-between gap-3 text-sm">
                <span class="inline-flex items-center gap-2 whitespace-nowrap text-zinc-600 dark:text-zinc-300">
                    <span class="size-2.5 rounded-full" style="background: {{ $segment['color'] }}"></span>{{ $segment['label'] }}
                </span>
                <span class="whitespace-nowrap tabular-nums text-zinc-500 dark:text-zinc-400">
                    <span class="font-semibold text-zinc-900 dark:text-white">{{ $segment['value'] }}</span>
                    @if ($total > 0)
                        <span class="text-xs">· {{ round($segment['value'] / $total * 100) }}%</span>
                    @endif
                </span>
            </li>
        @endforeach
    </ul>
</div>
