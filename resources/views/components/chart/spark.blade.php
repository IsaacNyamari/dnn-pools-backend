@props(['values', 'color' => 'var(--chart-cash)'])

@php
    $values = array_values($values);
    $axis = \App\Support\ChartMath::axis(max(1, ...$values), 1);
    $max = max(1, ...$values) * 1.15;
    $points = \App\Support\ChartMath::points($values, $max, 8, 92);
    $line = \App\Support\ChartMath::smoothPath($points, 0, 100);
    $area = $line.' L100 100 L0 100 Z';
    $id = 'spark-'.\Illuminate\Support\Str::random(8);
@endphp

<svg {{ $attributes }} viewBox="0 0 100 100" preserveAspectRatio="none" role="img" aria-label="{{ __('Trend') }}">
    <defs>
        <linearGradient id="{{ $id }}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="{{ $color }}" stop-opacity="0.35" />
            <stop offset="1" stop-color="{{ $color }}" stop-opacity="0" />
        </linearGradient>
    </defs>
    <path d="{{ $area }}" fill="url(#{{ $id }})" />
    <path d="{{ $line }}" fill="none" stroke="{{ $color }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
</svg>
