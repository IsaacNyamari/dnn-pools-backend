<?php

use App\Enums\GameStatus;
use App\Models\GameRecord;
use App\Support\ChartMath;
use App\Support\Reporting;
use Carbon\CarbonImmutable;

beforeEach(function () {
    // 12:00 on 26 Nov in Nairobi (UTC+3).
    $this->travelTo(CarbonImmutable::parse('2026-11-26 09:00:00', 'UTC'));
    $this->team = institution();
    $this->user = attendant($this->team);
});

function played_at(string $utc, array $attributes = []): GameRecord
{
    return GameRecord::factory()->create([
        'institution_id' => test()->team->id,
        'attendant_id' => test()->user->id,
        'local_timestamp' => CarbonImmutable::parse($utc, 'UTC'),
        ...$attributes,
    ]);
}

test('daily series has a slot for every day, in the display time zone', function () {
    // 23:30 UTC on the 24th is 02:30 on the 25th in Nairobi; 21:30 UTC on the 25th is 00:30 on the 26th.
    played_at('2026-11-24 23:30:00', ['payment_method' => 'Cash']);
    played_at('2026-11-25 21:30:00', ['payment_method' => 'M-Pesa']);
    played_at('2026-11-26 07:00:00', ['payment_method' => 'Cash']);
    played_at('2026-11-26 07:05:00', ['status' => GameStatus::Failed]);
    played_at('2026-11-26 07:06:00', ['status' => GameStatus::Sent]);
    played_at('2026-11-01 07:00:00'); // outside the window

    $series = Reporting::dailySeries($this->team->gameRecords()->getQuery(), 14);

    expect($series['dates'])->toHaveCount(14)
        ->and($series['dates'][13])->toBe('2026-11-26')
        ->and($series['dates'][0])->toBe('2026-11-13')
        ->and($series['labels'][13])->toBe('26 Nov')
        ->and(array_sum($series['games']))->toBe(3)
        ->and($series['games'][12])->toBe(1)   // the 25th: the 23:30 UTC game
        ->and($series['games'][13])->toBe(2)   // the 26th: 00:30 and 10:00 local
        ->and($series['cash'][13])->toBe(1)
        ->and($series['mpesa'][13])->toBe(1)
        ->and($series['bad'][13])->toBe(1);
});

test('other institutions never appear in a series', function () {
    $foreign = institution();
    GameRecord::factory()->create(['institution_id' => $foreign->id, 'attendant_id' => attendant($foreign)->id, 'local_timestamp' => now()]);
    played_at('2026-11-26 07:00:00');

    expect(array_sum(Reporting::dailySeries($this->team->gameRecords()->getQuery(), 14)['games']))->toBe(1);
});

test('hourly series counts games in the local hour', function () {
    played_at('2026-11-26 06:10:00', ['payment_method' => 'Cash']);    // 09:10
    played_at('2026-11-26 06:50:00', ['payment_method' => 'M-Pesa']);  // 09:50
    played_at('2026-11-26 21:30:00', ['payment_method' => 'Cash']);    // 00:30 next day

    $hours = Reporting::hourlySeries($this->team->gameRecords()->getQuery());

    expect($hours['labels'])->toHaveCount(24)
        ->and($hours['games'][9])->toBe(2)
        ->and($hours['cash'][9])->toBe(1)
        ->and($hours['mpesa'][9])->toBe(1)
        ->and($hours['games'][0])->toBe(1)
        ->and(array_sum($hours['games']))->toBe(3);
});

test('month counts are keyed by local date and only count used games', function () {
    played_at('2026-11-26 07:00:00');
    played_at('2026-11-26 08:00:00');
    played_at('2026-11-26 08:30:00', ['status' => GameStatus::Failed]);
    played_at('2026-11-30 21:30:00'); // 00:30 on 1 December: next month
    played_at('2026-10-31 21:30:00'); // 00:30 on 1 November

    $counts = Reporting::monthCounts($this->team->gameRecords()->getQuery(), CarbonImmutable::parse('2026-11-01'));

    expect($counts)->toBe(['2026-11-01' => 1, '2026-11-26' => 2]);
});

test('success rate and change handle empty cases', function () {
    expect(Reporting::successRate(['games' => 3, 'failed' => 1, 'expired' => 0]))->toBe(75)
        ->and(Reporting::successRate(['games' => 0, 'failed' => 0, 'expired' => 0]))->toBeNull()
        ->and(Reporting::change(15, 10))->toBe(50)
        ->and(Reporting::change(5, 10))->toBe(-50)
        ->and(Reporting::change(5, 0))->toBeNull();
});

test('the chart axis uses whole, tidy steps', function (float $largest, int $step, int $top) {
    expect(ChartMath::axis($largest))->toBe(['max' => $top, 'step' => $step]);
})->with([
    'nothing' => [0, 1, 4],
    'tiny' => [3, 1, 4],
    'small' => [7, 2, 8],
    'round' => [20, 5, 20],
    'large' => [137, 50, 200],
]);

test('a smooth curve stays between its floor and ceiling', function () {
    $path = ChartMath::smoothPath([[0, 90], [25, 10], [50, 90], [75, 10], [100, 90]], 6, 94);

    preg_match_all('/C([\d.]+) ([\d.]+) ([\d.]+) ([\d.]+)/', $path, $matches);

    foreach (array_merge($matches[2], $matches[4]) as $y) {
        expect((float) $y)->toBeGreaterThanOrEqual(6)->toBeLessThanOrEqual(94);
    }

    expect($path)->toStartWith('M0 90')->and(ChartMath::smoothPath([]))->toBe('');
});
