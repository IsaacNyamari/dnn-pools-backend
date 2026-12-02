{{--
    Ranked horizontal bars. $rows: [['label' => 'Jane', 'value' => 12, 'sub' => 'optional text', 'color' => '...'], ...]
--}}
@props(['rows', 'unit' => '', 'empty' => null])

@php
    $max = max(1, ...(array_column($rows, 'value') ?: [0]));
    $fallback = ['var(--chart-cash)', 'var(--chart-cyan)', 'var(--chart-mpesa)'];
@endphp

@if ($rows === [])
    <p class="py-6 text-center text-sm text-zinc-400">{{ $empty ?? __('Nothing to show yet') }}</p>
@else
    <ul {{ $attributes->class('space-y-3.5') }}>
        @foreach ($rows as $i => $row)
            @php $color = $row['color'] ?? $fallback[$i % count($fallback)]; @endphp
            <li class="group" title="{{ $row['label'] }}: {{ $row['value'] }}{{ $unit }}">
                <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                    <span class="flex min-w-0 items-center gap-2 font-medium text-zinc-800 dark:text-zinc-100">
                        @if ($i === 0 && count($rows) > 1 && $row['value'] > 0)
                            <flux:icon name="trophy" variant="mini" class="size-4 shrink-0 text-amber-500" />
                        @endif
                        <span class="truncate">{{ $row['label'] }}</span>
                    </span>
                    <span class="shrink-0 tabular-nums text-zinc-500 dark:text-zinc-400">
                        <span class="font-semibold text-zinc-900 dark:text-white">{{ $row['value'] }}</span>{{ $unit }}
                        @isset($row['sub'])
                            <span class="ms-1 text-xs">{{ $row['sub'] }}</span>
                        @endisset
                    </span>
                </div>
                <div class="h-2.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800/80">
                    <div class="h-full rounded-full transition-[width] duration-700" style="width: {{ max($row['value'] > 0 ? 3 : 0, $row['value'] / $max * 100) }}%; background: linear-gradient(90deg, {{ $color }}, color-mix(in oklab, {{ $color }} 60%, white))"></div>
                </div>
            </li>
        @endforeach
    </ul>
@endif
