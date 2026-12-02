{{--
    Vertical (optionally stacked) bars made of plain HTML boxes. $series like the line chart's:
    [['name' => 'Cash', 'color' => 'var(--chart-cash)', 'values' => [...]], ...]. Several series stack.
    $highlight is the index of one column to draw in full colour while the others are softened.
--}}
@props(['labels', 'series', 'height' => 'h-56', 'highlight' => null, 'every' => null, 'unit' => ''])

@php
    $count = count($labels);
    $totals = [];
    foreach ($labels as $i => $label) {
        $totals[$i] = array_sum(array_map(fn ($one) => $one['values'][$i] ?? 0, $series));
    }
    $largest = max(0, ...($totals ?: [0]));
    $axis = \App\Support\ChartMath::axis($largest);
    $every ??= max(1, (int) ceil($count / 12));
    $ticks = range(0, 4);
@endphp

<div {{ $attributes->class('flex gap-2') }}>
    <div class="relative w-8 shrink-0 text-end text-xs text-zinc-400 tabular-nums {{ $height }}" aria-hidden="true">
        @foreach ($ticks as $tick)
            <span class="absolute end-0 -translate-y-1/2" style="top: {{ 100 - $tick * 25 }}%">{{ $tick * $axis['step'] }}</span>
        @endforeach
    </div>

    <div class="min-w-0 flex-1">
        <div class="relative {{ $height }}">
            @foreach ($ticks as $tick)
                <div class="absolute inset-x-0 border-t {{ $tick === 0 ? 'border-solid' : 'border-dashed' }}" style="top: {{ 100 - $tick * 25 }}%; border-color: var(--chart-grid)"></div>
            @endforeach

            <div class="absolute inset-0 flex items-end gap-[3px] sm:gap-1.5">
                @foreach ($labels as $i => $label)
                    <div class="group/col relative flex h-full min-w-0 flex-1 flex-col justify-end" title="{{ $label }}: {{ $totals[$i] }}{{ $unit }}">
                        <div @class(['flex w-full flex-col-reverse overflow-hidden rounded-t-lg transition-opacity', 'opacity-45 group-hover/col:opacity-100' => $highlight !== null && $highlight !== $i]) style="height: {{ $axis['max'] > 0 ? $totals[$i] / $axis['max'] * 100 : 0 }}%">
                            @foreach ($series as $n => $one)
                                @php $value = $one['values'][$i] ?? 0; @endphp
                                @if ($value > 0)
                                    <div class="grow-up w-full" style="height: {{ $totals[$i] > 0 ? $value / $totals[$i] * 100 : 0 }}%; background: {{ $one['color'] }}; animation-delay: {{ $i * 25 }}ms"></div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($largest === 0)
                <p class="absolute inset-0 flex items-center justify-center text-sm text-zinc-400">{{ __('No games in this time yet') }}</p>
            @endif
        </div>

        <div class="mt-2 flex gap-[3px] text-xs text-zinc-400 sm:gap-1.5" aria-hidden="true">
            @foreach ($labels as $i => $label)
                <span class="min-w-0 flex-1 overflow-visible whitespace-nowrap text-center">{{ $i % $every === 0 ? $label : '' }}</span>
            @endforeach
        </div>
    </div>
</div>

@if (count($series) > 1)
    <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-zinc-600 dark:text-zinc-300">
        @foreach ($series as $one)
            <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-full" style="background: {{ $one['color'] }}"></span>{{ $one['name'] }}</span>
        @endforeach
    </div>
@endif
