{{--
    Smooth line chart. $series: [['name' => ..., 'color' => 'var(--chart-cash)', 'values' => [...]], ...]
    The lines are SVG; every number and label is plain HTML so text stays sharp at any width.
--}}
@props(['labels', 'series', 'height' => 'h-60', 'every' => null])

@php
    $count = count($labels);
    $largest = 0;
    foreach ($series as $one) {
        $largest = max($largest, ...($one['values'] ?: [0]));
    }
    $axis = \App\Support\ChartMath::axis($largest);
    $ticks = range(0, 4);
    $every ??= max(1, (int) ceil($count / 7));
    $empty = $largest === 0;
    $id = 'line-'.\Illuminate\Support\Str::random(8);
@endphp

<div {{ $attributes->class('flex gap-2') }}>
    {{-- Left axis --}}
    <div class="relative w-8 shrink-0 text-end text-xs text-zinc-400 tabular-nums {{ $height }}" aria-hidden="true">
        @foreach ($ticks as $tick)
            <span class="absolute end-0 -translate-y-1/2" style="top: {{ 94 - $tick * 22 }}%">{{ $tick * $axis['step'] }}</span>
        @endforeach
    </div>

    <div class="min-w-0 flex-1">
        <div class="relative {{ $height }}">
            <svg class="absolute inset-0 size-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none" role="img" aria-label="{{ __('Line chart') }}">
                <defs>
                    @foreach ($series as $n => $one)
                        <linearGradient id="{{ $id }}-{{ $n }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="{{ $one['color'] }}" stop-opacity="{{ $n === 0 ? 0.28 : 0.14 }}" />
                            <stop offset="1" stop-color="{{ $one['color'] }}" stop-opacity="0" />
                        </linearGradient>
                    @endforeach
                </defs>

                @foreach ($ticks as $tick)
                    <line x1="0" x2="100" y1="{{ 94 - $tick * 22 }}" y2="{{ 94 - $tick * 22 }}" stroke="var(--chart-grid)" stroke-width="1" stroke-dasharray="{{ $tick === 0 ? '0' : '3 4' }}" vector-effect="non-scaling-stroke" />
                @endforeach

                <g class="reveal">
                    @foreach ($series as $n => $one)
                        @php
                            $points = \App\Support\ChartMath::points($one['values'], $axis['max']);
                            $line = \App\Support\ChartMath::smoothPath($points, 6, 94);
                        @endphp
                        @if ($count > 1)
                            <path d="{{ $line }} L100 94 L0 94 Z" fill="url(#{{ $id }}-{{ $n }})" />
                            <path d="{{ $line }}" fill="none" stroke="{{ $one['color'] }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                        @endif
                    @endforeach
                </g>
            </svg>

            {{-- Round markers are HTML, so they stay round while the SVG stretches. --}}
            @foreach ($series as $n => $one)
                @php $points = \App\Support\ChartMath::points($one['values'], $axis['max']); @endphp
                @foreach ($points as $i => [$x, $y])
                    <span class="group/dot absolute z-10 flex size-6 -translate-x-1/2 -translate-y-1/2 items-center justify-center" style="left: {{ $x }}%; top: {{ $y }}%" title="{{ $one['name'] }}, {{ $labels[$i] }}: {{ $one['values'][$i] }}">
                        <span @class(['size-3 rounded-full border-2 border-white bg-[var(--dot)] shadow transition dark:border-zinc-900', 'opacity-0 group-hover/dot:opacity-100' => $i !== $count - 1, 'scale-110' => $i === $count - 1])
                            style="--dot: {{ $one['color'] }}"></span>
                    </span>
                @endforeach
            @endforeach

            @if ($empty)
                <p class="absolute inset-0 flex items-center justify-center text-sm text-zinc-400">{{ __('No games in this time yet') }}</p>
            @endif
        </div>

        {{-- Bottom axis --}}
        <div class="relative mt-2 h-4 text-xs text-zinc-400" aria-hidden="true">
            @foreach ($labels as $i => $label)
                @if ($i % $every === 0 || $i === $count - 1 && ($count - 1) % $every === 0)
                    {{-- On phones every second label is hidden, so they never touch. --}}
                    <span @class(['absolute -translate-x-1/2 whitespace-nowrap', 'max-sm:hidden' => intdiv($i, $every) % 2 === 1]) style="left: {{ $count === 1 ? 50 : $i / ($count - 1) * 100 }}%">{{ $label }}</span>
                @endif
            @endforeach
        </div>
    </div>
</div>

@if (count($series) > 1 || ($series[0]['name'] ?? false))
    <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-zinc-600 dark:text-zinc-300">
        @foreach ($series as $one)
            <span class="inline-flex items-center gap-2">
                <span class="size-2.5 rounded-full" style="background: {{ $one['color'] }}"></span>
                {{ $one['name'] }}
            </span>
        @endforeach
    </div>
@endif
