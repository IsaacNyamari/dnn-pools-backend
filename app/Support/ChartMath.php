<?php

namespace App\Support;

/**
 * Small geometry helpers for the hand-drawn SVG charts in resources/views/components/chart.
 */
class ChartMath
{
    /**
     * A tidy axis for counts: whole-number steps, and a top that is a multiple of the step.
     *
     * @return array{max: int, step: int}
     */
    public static function axis(float $largest, int $ticks = 4): array
    {
        $rough = max(1.0, $largest / $ticks);
        $power = 10 ** floor(log10($rough));
        $step = 10 * $power;

        foreach ([1, 2, 5, 10] as $multiple) {
            if ($multiple * $power >= $rough) {
                $step = $multiple * $power;

                break;
            }
        }

        $step = max(1, (int) round($step));

        return ['max' => $step * $ticks, 'step' => $step];
    }

    /**
     * A smooth curve through the points (Catmull-Rom turned into Bezier segments). The curve
     * never leaves the band between $floor and $ceiling, so it cannot dip under the baseline.
     *
     * @param  array<int, array{0: float, 1: float}>  $points
     */
    public static function smoothPath(array $points, float $floor = 0, float $ceiling = 100): string
    {
        $count = count($points);

        if ($count === 0) {
            return '';
        }

        $format = fn (float $number) => rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
        $path = 'M'.$format($points[0][0]).' '.$format($points[0][1]);

        if ($count === 1) {
            return $path;
        }

        for ($i = 0; $i < $count - 1; $i++) {
            $before = $points[max(0, $i - 1)];
            $from = $points[$i];
            $to = $points[$i + 1];
            $after = $points[min($count - 1, $i + 2)];

            $y1 = min($ceiling, max($floor, $from[1] + ($to[1] - $before[1]) / 6));
            $y2 = min($ceiling, max($floor, $to[1] - ($after[1] - $from[1]) / 6));

            $path .= ' C'.$format($from[0] + ($to[0] - $before[0]) / 6).' '.$format($y1)
                .' '.$format($to[0] - ($after[0] - $from[0]) / 6).' '.$format($y2)
                .' '.$format($to[0]).' '.$format($to[1]);
        }

        return $path;
    }

    /**
     * @param  array<int, int|float>  $values
     * @return array<int, array{0: float, 1: float}> x and y in percent, y counted from the top
     */
    public static function points(array $values, float $max, float $top = 6, float $bottom = 94): array
    {
        $count = count($values);
        $points = [];

        foreach (array_values($values) as $i => $value) {
            $x = $count === 1 ? 50 : $i / ($count - 1) * 100;
            $y = $bottom - ($max > 0 ? min(1, max(0, $value / $max)) : 0) * ($bottom - $top);
            $points[] = [$x, $y];
        }

        return $points;
    }
}
