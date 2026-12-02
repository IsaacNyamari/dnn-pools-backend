<?php

namespace App\Support;

use App\Models\GameRecord;
use App\Models\Shift;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Shared figures of the web dashboards. As in the app, only "used" records are games;
 * "failed" and "expired" are problems, and "sent" never got a confirmation.
 */
class Reporting
{
    private const TOTAL_COLUMNS = [
        'games' => "status = 'used'",
        'cash' => "status = 'used' and lower(payment_method) = 'cash'",
        'mpesa' => "status = 'used' and lower(payment_method) in ('m-pesa', 'mpesa')",
        'failed' => "status = 'failed'",
        'expired' => "status = 'expired'",
        'unconfirmed' => "status = 'sent'",
    ];

    /**
     * Add the total columns to a game record query, for use alone or with groupBy().
     *
     * @param  Builder<GameRecord>  $query
     * @return Builder<GameRecord>
     */
    public static function selectTotals(Builder $query): Builder
    {
        foreach (self::TOTAL_COLUMNS as $name => $condition) {
            $query->selectRaw("coalesce(sum(case when {$condition} then 1 else 0 end), 0) as {$name}");
        }

        return $query;
    }

    /**
     * @param  Builder<GameRecord>  $query
     * @return array{games: int, cash: int, mpesa: int, failed: int, expired: int, unconfirmed: int}
     */
    public static function totals(Builder $query): array
    {
        $row = self::selectTotals(clone $query)->toBase()->first();

        return [
            'games' => (int) ($row->games ?? 0),
            'cash' => (int) ($row->cash ?? 0),
            'mpesa' => (int) ($row->mpesa ?? 0),
            'failed' => (int) ($row->failed ?? 0),
            'expired' => (int) ($row->expired ?? 0),
            'unconfirmed' => (int) ($row->unconfirmed ?? 0),
        ];
    }

    /**
     * Restrict a query to whole days in the display time zone. Either end may be empty.
     *
     * @template TModel of GameRecord|Shift
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function between(Builder $query, string $column, ?string $from, ?string $to): Builder
    {
        if ($start = self::day($from)) {
            $query->where($column, '>=', $start->utc());
        }

        if ($end = self::day($to)) {
            $query->where($column, '<', $end->addDay()->utc());
        }

        return $query;
    }

    /**
     * Midnight of a YYYY-MM-DD date in the display time zone, or null when it is not one.
     */
    public static function day(?string $date): ?CarbonImmutable
    {
        if ($date === null || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts) !== 1
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return CarbonImmutable::parse($date, config('pool.timezone'));
    }

    public static function today(): string
    {
        return now()->setTimezone(config('pool.timezone'))->toDateString();
    }

    public static function dateTime(?CarbonInterface $time): string
    {
        return $time ? $time->setTimezone(config('pool.timezone'))->format('d M Y, H:i') : '—';
    }

    /**
     * Seconds between the game on the phone and its arrival here. A phone clock running
     * ahead counts as no delay.
     */
    public static function delaySeconds(GameRecord $record): int
    {
        return (int) max(0, $record->local_timestamp->diffInSeconds($record->created_at, false));
    }

    /**
     * Add the display-time-zone day of a UTC timestamp, as column "day_key", to a query.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    private static function selectLocalDay(Builder $query): Builder
    {
        $offset = self::offsetSeconds();

        return match (DB::connection()->getDriverName()) {
            'sqlite' => $query->selectRaw("date(local_timestamp, ? || ' seconds') as day_key", [sprintf('%+d', $offset)]),
            'pgsql' => $query->selectRaw("((local_timestamp + (? * interval '1 second'))::date) as day_key", [$offset]),
            default => $query->selectRaw('DATE(DATE_ADD(local_timestamp, INTERVAL ? SECOND)) as day_key', [$offset]),
        };
    }

    /**
     * Add the display-time-zone hour (0 to 23) of a UTC timestamp, as column "hour_key", to a query.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    private static function selectLocalHour(Builder $query): Builder
    {
        $offset = self::offsetSeconds();

        return match (DB::connection()->getDriverName()) {
            'sqlite' => $query->selectRaw("CAST(strftime('%H', local_timestamp, ? || ' seconds') AS INTEGER) as hour_key", [sprintf('%+d', $offset)]),
            'pgsql' => $query->selectRaw("EXTRACT(HOUR FROM (local_timestamp + (? * interval '1 second'))) as hour_key", [$offset]),
            default => $query->selectRaw('HOUR(DATE_ADD(local_timestamp, INTERVAL ? SECOND)) as hour_key', [$offset]),
        };
    }

    /**
     * The display time zone's current offset from UTC. Exact for zones without daylight saving.
     */
    private static function offsetSeconds(): int
    {
        return (int) CarbonImmutable::now(config('pool.timezone'))->getOffset();
    }

    /**
     * Totals for each of the last $days days in the display time zone, oldest first. Days
     * without games are present with zeros, so charts have no gaps.
     *
     * @param  Builder<GameRecord>  $query
     * @return array{dates: array<int, string>, labels: array<int, string>, games: array<int, int>, cash: array<int, int>, mpesa: array<int, int>, bad: array<int, int>}
     */
    public static function dailySeries(Builder $query, int $days = 14): array
    {
        $end = self::day(self::today());
        $start = $end->subDays($days - 1);

        $rows = self::selectLocalDay(self::selectTotals(self::between($query, 'local_timestamp', $start->toDateString(), $end->toDateString())))
            ->groupBy('day_key')
            ->toBase()
            ->get()
            ->keyBy(fn ($row) => (string) $row->day_key);

        $series = ['dates' => [], 'labels' => [], 'games' => [], 'cash' => [], 'mpesa' => [], 'bad' => []];

        for ($i = 0; $i < $days; $i++) {
            $day = $start->addDays($i);
            $row = $rows->get($day->toDateString());

            $series['dates'][] = $day->toDateString();
            $series['labels'][] = $day->format('d M');
            $series['games'][] = (int) ($row->games ?? 0);
            $series['cash'][] = (int) ($row->cash ?? 0);
            $series['mpesa'][] = (int) ($row->mpesa ?? 0);
            $series['bad'][] = (int) ($row->failed ?? 0) + (int) ($row->expired ?? 0);
        }

        return $series;
    }

    /**
     * Games for each hour of the day (0 to 23) in the display time zone.
     *
     * @param  Builder<GameRecord>  $query
     * @return array{labels: array<int, string>, cash: array<int, int>, mpesa: array<int, int>, games: array<int, int>}
     */
    public static function hourlySeries(Builder $query): array
    {
        $rows = self::selectLocalHour(self::selectTotals($query))
            ->groupBy('hour_key')
            ->toBase()
            ->get()
            ->keyBy(fn ($row) => (int) $row->hour_key);

        $series = ['labels' => [], 'cash' => [], 'mpesa' => [], 'games' => []];

        foreach (range(0, 23) as $hour) {
            $row = $rows->get($hour);
            $series['labels'][] = sprintf('%02d', $hour);
            $series['cash'][] = (int) ($row->cash ?? 0);
            $series['mpesa'][] = (int) ($row->mpesa ?? 0);
            $series['games'][] = (int) ($row->games ?? 0);
        }

        return $series;
    }

    /**
     * Games for each day of one month, keyed by date. $monthStart is the first day of the month.
     *
     * @param  Builder<GameRecord>  $query
     * @return array<string, int>
     */
    public static function monthCounts(Builder $query, CarbonImmutable $monthStart): array
    {
        return self::selectLocalDay(self::selectTotals(self::between($query, 'local_timestamp', $monthStart->toDateString(), $monthStart->endOfMonth()->toDateString())))
            ->groupBy('day_key')
            ->toBase()
            ->get()
            ->mapWithKeys(fn ($row) => [(string) $row->day_key => (int) $row->games])
            ->filter()
            ->all();
    }

    /**
     * The share of games that worked, among those that were decided (used, failed or expired).
     * Null when nothing was decided yet.
     *
     * @param  array{games: int, failed: int, expired: int}  $totals
     */
    public static function successRate(array $totals): ?int
    {
        $decided = $totals['games'] + $totals['failed'] + $totals['expired'];

        return $decided > 0 ? (int) round($totals['games'] / $decided * 100) : null;
    }

    /**
     * The percentage change from $before to $now. Null when there is nothing to compare with.
     */
    public static function change(int $now, int $before): ?int
    {
        return $before > 0 ? (int) round(($now - $before) / $before * 100) : null;
    }

    /**
     * Sync delay of the most recent uploads of the last few days.
     *
     * @param  Builder<GameRecord>  $query
     * @return array{count: int, median: int|null, p95: int|null, max: int|null}
     */
    public static function syncDelay(Builder $query, int $days = 7, int $limit = 5000): array
    {
        $delays = (clone $query)
            ->where('created_at', '>=', now()->subDays($days))
            ->latest('created_at')
            ->limit($limit)
            ->get(['local_timestamp', 'created_at'])
            ->map(fn (GameRecord $record) => self::delaySeconds($record))
            ->sort()
            ->values();

        $count = $delays->count();
        $at = fn (float $quantile) => $count ? $delays[(int) ceil($quantile * $count) - 1] : null;

        return ['count' => $count, 'median' => $at(0.5), 'p95' => $at(0.95), 'max' => $count ? $delays->last() : null];
    }

    public static function duration(?int $seconds): string
    {
        return match (true) {
            $seconds === null => '—',
            $seconds < 60 => $seconds.' s',
            $seconds < 3600 => intdiv($seconds, 60).' min',
            $seconds < 86400 => intdiv($seconds, 3600).' h '.intdiv($seconds % 3600, 60).' min',
            default => intdiv($seconds, 86400).' d '.intdiv($seconds % 86400, 3600).' h',
        };
    }
}
