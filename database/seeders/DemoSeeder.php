<?php

namespace Database\Seeders;

use App\Actions\Attendants\CreateAttendant;
use App\Actions\Institutions\CreateInstitution;
use App\Enums\GameStatus;
use App\Models\GameRecord;
use App\Models\Shift;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sample data for a developer machine: two institutions with a month of games, so the dashboards
 * have something to draw. The password is random and printed once.
 */
class DemoSeeder extends Seeder
{
    private const DIRECTOR_EMAIL = 'director@demo.test';

    /** Games are likelier in the evening: weight by local hour. */
    private const HOUR_WEIGHTS = [
        10 => 2, 11 => 3, 12 => 5, 13 => 5, 14 => 4, 15 => 4, 16 => 6, 17 => 9,
        18 => 12, 19 => 14, 20 => 15, 21 => 13, 22 => 9, 23 => 5,
    ];

    public function run(CreateInstitution $createInstitution, CreateAttendant $createAttendant): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo data may only be seeded in the local environment.');
        }

        if (User::query()->where('email', self::DIRECTOR_EMAIL)->exists()) {
            $this->command->warn('Demo data is already there.');

            return;
        }

        $password = Str::password(16, symbols: false);

        $main = $createInstitution->handle('Demo Sports Bar', [
            'name' => 'Demo Director',
            'email' => self::DIRECTOR_EMAIL,
            'password' => $password,
        ]);
        $this->fill($main, ['Amina Wanjiru', 'Brian Otieno', 'Grace Mwangi', 'Kevin Mutua'], $createAttendant, $password, 1.0, 'attendant');

        $second = $createInstitution->handle('Lakeside Pool Lounge', [
            'name' => 'Lakeside Director',
            'email' => 'lakeside@demo.test',
            'password' => $password,
        ]);
        $this->fill($second, ['Faith Achieng', 'Peter Kamau'], $createAttendant, $password, 0.5, 'lakeside');

        $this->command->info('Demo accounts: '.self::DIRECTOR_EMAIL.', lakeside@demo.test, attendant-1@demo.test ...');
        $this->command->info("Password for all of them: {$password}");
    }

    /**
     * @param  array<int, string>  $names
     */
    private function fill(Team $institution, array $names, CreateAttendant $createAttendant, string $password, float $busy, string $prefix): void
    {
        $tables = ['T01', 'T02', 'T03', 'T04', 'T05'];
        $attendants = [];

        foreach ($names as $index => $name) {
            $attendants[] = $createAttendant->handle($institution, $name, ($prefix === 'attendant' ? 'attendant' : $prefix).'-'.($index + 1).'@demo.test', $password)->user;
        }

        $hours = [];
        foreach (self::HOUR_WEIGHTS as $hour => $weight) {
            $hours = [...$hours, ...array_fill(0, $weight, $hour)];
        }

        mt_srand(crc32($institution->slug));
        $timezone = config('pool.timezone');
        $rows = [];
        $shifts = [];

        for ($daysAgo = 29; $daysAgo >= 0; $daysAgo--) {
            $day = now($timezone)->startOfDay()->subDays($daysAgo);
            $weekend = $day->isFriday() || $day->isSaturday();
            $games = (int) round((mt_rand(14, 30) + ($weekend ? 22 : 0) + (29 - $daysAgo) * 0.5) * $busy);

            if ($daysAgo === 0) {
                $games = (int) round($games * 0.6); // today is still going
            }

            for ($i = 0; $i < $games; $i++) {
                $hour = $hours[array_rand($hours)];
                $time = $day->setTime($hour, mt_rand(0, 59), mt_rand(0, 59))->utc();

                if ($time->isFuture()) {
                    continue;
                }

                $roll = mt_rand(1, 100);
                $rows[] = [
                    'institution_id' => $institution->id,
                    'attendant_id' => $attendants[array_rand($attendants)]->id,
                    'device_id' => '',
                    'table_id' => $tables[array_rand($tables)],
                    'location_id' => 'MAIN',
                    'code' => $this->code($rows),
                    'payment_method' => mt_rand(1, 100) <= 58 ? 'Cash' : 'M-Pesa',
                    'status' => $roll <= 90 ? GameStatus::Used : ($roll <= 95 ? GameStatus::Failed : GameStatus::Expired),
                    'local_timestamp' => $time,
                ];
            }

            foreach ($attendants as $attendant) {
                if (mt_rand(1, 100) <= 70) {
                    $shifts[] = [
                        'institution_id' => $institution->id,
                        'attendant_id' => $attendant->id,
                        'uploaded_by' => $attendant->id,
                        'device_id' => '',
                        'location_id' => 'MAIN',
                        'start_time' => $day->setTime(12, 0)->utc()->format(GameRecord::STORAGE_FORMAT),
                        'end_time' => $day->setTime(20, 0)->utc()->format(GameRecord::STORAGE_FORMAT),
                        'total_cash' => mt_rand(8, 25),
                        'total_mpesa' => mt_rand(5, 20),
                        'created_at' => $day->setTime(20, 5)->utc()->format(GameRecord::STORAGE_FORMAT),
                    ];
                }
            }
        }

        // One insert per chunk: creating every game through its factory takes minutes.
        foreach (array_chunk($rows, 200) as $chunk) {
            GameRecord::query()->insert(array_map(fn (array $row) => [
                ...$row,
                'status' => $row['status']->value,
                'local_timestamp' => $row['local_timestamp']->format(GameRecord::STORAGE_FORMAT),
                'uploaded_by' => $row['attendant_id'],
                'created_at' => $row['local_timestamp']->addSeconds(mt_rand(5, 600))->format(GameRecord::STORAGE_FORMAT),
            ], $chunk));
        }

        Shift::query()->insert($shifts);

        mt_srand();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function code(array $rows): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        return collect(range(1, 6))->map(fn () => $alphabet[mt_rand(0, strlen($alphabet) - 1)])->implode('');
    }
}
