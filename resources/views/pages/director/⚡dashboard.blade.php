<?php

use App\Livewire\Concerns\FiltersByPeriod;
use App\Livewire\Concerns\InteractsWithInstitution;
use App\Support\Reporting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component {
    use FiltersByPeriod, InteractsWithInstitution;

    /** The month shown in the calendar, as YYYY-MM. Empty means the current month. */
    public string $month = '';

    #[Computed]
    public function today(): array
    {
        $today = Reporting::today();

        return Reporting::totals(Reporting::between($this->institution->gameRecords()->getQuery(), 'local_timestamp', $today, $today));
    }

    #[Computed]
    public function yesterday(): array
    {
        $day = Reporting::day(Reporting::today())->subDay()->toDateString();

        return Reporting::totals(Reporting::between($this->institution->gameRecords()->getQuery(), 'local_timestamp', $day, $day));
    }

    /** The last 14 days, for the trend chart and the small trend lines. */
    #[Computed]
    public function daily(): array
    {
        return Reporting::dailySeries($this->institution->gameRecords()->getQuery(), 14);
    }

    #[Computed]
    public function periodTotals(): array
    {
        return Reporting::totals($this->applyFilters($this->institution->gameRecords()->getQuery(), 'local_timestamp'));
    }

    #[Computed]
    public function hours(): array
    {
        return Reporting::hourlySeries($this->applyFilters($this->institution->gameRecords()->getQuery(), 'local_timestamp'));
    }

    /**
     * Totals per attendant for the filtered period, including their closed shifts.
     */
    #[Computed]
    public function perAttendant()
    {
        $games = Reporting::selectTotals($this->applyFilters($this->institution->gameRecords()->getQuery(), 'local_timestamp'))
            ->addSelect('attendant_id')
            ->groupBy('attendant_id')
            ->toBase()
            ->get()
            ->keyBy('attendant_id');

        $shifts = $this->applyFilters($this->institution->shifts()->getQuery(), 'start_time')
            ->selectRaw('attendant_id, count(*) as shifts, sum(total_cash) as shift_cash, sum(total_mpesa) as shift_mpesa')
            ->groupBy('attendant_id')
            ->toBase()
            ->get()
            ->keyBy('attendant_id');

        return $games->keys()->merge($shifts->keys())->unique()
            ->map(fn ($id) => [
                'id' => $id,
                'name' => $this->people[$id] ?? __('Unknown'),
                'games' => (int) ($games[$id]->games ?? 0),
                'cash' => (int) ($games[$id]->cash ?? 0),
                'mpesa' => (int) ($games[$id]->mpesa ?? 0),
                'failed' => (int) ($games[$id]->failed ?? 0) + (int) ($games[$id]->expired ?? 0),
                'shifts' => (int) ($shifts[$id]->shifts ?? 0),
                'shift_cash' => (int) ($shifts[$id]->shift_cash ?? 0),
                'shift_mpesa' => (int) ($shifts[$id]->shift_mpesa ?? 0),
            ])
            ->sortByDesc('games')
            ->values();
    }

    #[Computed]
    public function perTable()
    {
        return Reporting::selectTotals($this->applyFilters($this->institution->gameRecords()->getQuery(), 'local_timestamp'))
            ->addSelect('location_id', 'table_id')
            ->groupBy('location_id', 'table_id')
            ->orderBy('location_id')
            ->orderBy('table_id')
            ->toBase()
            ->get();
    }

    #[Computed]
    public function monthStart(): CarbonImmutable
    {
        $current = Reporting::day(Reporting::today())->startOfMonth();

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $this->month) === 1) {
            return min($current, CarbonImmutable::createFromFormat('!Y-m', $this->month, config('pool.timezone')));
        }

        return $current;
    }

    #[Computed]
    public function calendar(): array
    {
        return Reporting::monthCounts($this->institution->gameRecords()->getQuery(), $this->monthStart);
    }

    public function previousMonth(): void
    {
        $this->month = $this->monthStart->subMonth()->format('Y-m');

        // Computed values are kept for the rest of the request, and the page is drawn after this.
        unset($this->monthStart, $this->calendar);
    }

    public function nextMonth(): void
    {
        $this->month = $this->monthStart->addMonth()->format('Y-m');

        unset($this->monthStart, $this->calendar);
    }

    public function greeting(): string
    {
        $hour = (int) now()->setTimezone(config('pool.timezone'))->format('G');

        return match (true) {
            $hour < 12 => __('Good morning'),
            $hour < 17 => __('Good afternoon'),
            default => __('Good evening'),
        };
    }
}; ?>

@php
    $firstName = \Illuminate\Support\Str::of(Auth::user()->name)->before(' ')->value();
    $today = $this->today;
    $yesterday = $this->yesterday;
    $daily = $this->daily;
    $period = $this->periodTotals;
    $hours = $this->hours;
    $busiest = array_search(max($hours['games']), $hours['games'], true);
    $slug = $this->institution->slug;
    $currentHour = (int) now()->setTimezone(config('pool.timezone'))->format('G');
    $isCurrentMonth = $this->monthStart->format('Y-m') === \App\Support\Reporting::day(\App\Support\Reporting::today())->format('Y-m');
@endphp

<div class="flex flex-col gap-5">
    <x-page-header :eyebrow="$this->institution->name" :title="__('Dashboard')" :subtitle="__('How your tables are doing, live from the app.')" icon="squares-2x2">
        <flux:button :href="route('institution.games', ['current_team' => $slug])" wire:navigate icon="play-circle">{{ __('All games') }}</flux:button>
        <flux:button :href="route('institution.attendants', ['current_team' => $slug])" wire:navigate icon="user-plus" variant="primary">{{ __('Attendants') }}</flux:button>
    </x-page-header>

    {{-- Today: a welcome card and four headline numbers --}}
    <div class="grid gap-5 xl:grid-cols-12" data-test="today-stats">
        <section class="brand-panel rise relative overflow-hidden rounded-[1.75rem] p-6 text-white xl:col-span-4">
            <img src="{{ asset('logo.svg') }}" alt="" class="pointer-events-none absolute -end-12 -top-12 size-56 opacity-20">
            <div class="relative flex h-full flex-col justify-between gap-6">
                <div>
                    <p class="text-sm font-medium text-cyan-200/80">{{ $this->greeting() }},</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight">{{ $firstName }}</p>
                    <p class="mt-3 max-w-xs text-sm leading-relaxed text-zinc-300">
                        @if ($today['games'] > 0)
                            {{ trans_choice('{1} One game has been played today.|[2,*] :count games have been played today.', $today['games'], ['count' => $today['games']]) }}
                            @if ($busiest !== false && max($hours['games']) > 0)
                                {{ __('Your busiest hour is :hour:00.', ['hour' => sprintf('%02d', $busiest)]) }}
                            @endif
                        @else
                            {{ __('No games yet today. They appear here as soon as the phones sync.') }}
                        @endif
                    </p>
                </div>
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs uppercase tracking-[0.18em] text-zinc-400">{{ __('Success rate today') }}</p>
                        <p class="brand-gradient-text !bg-clip-text text-4xl font-bold" style="background-image: linear-gradient(135deg, #34d399, #22d3ee, #60a5fa)">
                            {{ ($rate = \App\Support\Reporting::successRate($today)) === null ? '—' : $rate.'%' }}
                        </p>
                    </div>
                    <p class="text-end text-xs text-zinc-400">{{ \App\Support\Reporting::dateTime(now()) }}</p>
                </div>
            </div>
        </section>

        <div class="grid gap-5 sm:grid-cols-2 xl:col-span-8">
            <x-stat-card :label="__('Games today')" :value="$today['games']" icon="play-circle" tone="emerald" :delay="60"
                :change="\App\Support\Reporting::change($today['games'], $yesterday['games'])" :spark="$daily['games']" :hint="__(':count in the last 14 days', ['count' => array_sum($daily['games'])])" />
            <x-stat-card :label="__('Cash today')" :value="$today['cash']" icon="banknotes" tone="cyan" :delay="120"
                :change="\App\Support\Reporting::change($today['cash'], $yesterday['cash'])" :spark="$daily['cash']" :hint="__('Games paid in cash')" />
            <x-stat-card :label="__('M-Pesa today')" :value="$today['mpesa']" icon="device-phone-mobile" tone="blue" :delay="180"
                :change="\App\Support\Reporting::change($today['mpesa'], $yesterday['mpesa'])" :spark="$daily['mpesa']" :hint="__('Games paid by M-Pesa')" />
            <x-stat-card :label="__('Failed or expired today')" :value="$today['failed'] + $today['expired']" icon="exclamation-triangle" tone="rose" :delay="240" :invert="true"
                :change="\App\Support\Reporting::change($today['failed'] + $today['expired'], $yesterday['failed'] + $yesterday['expired'])" :spark="$daily['bad']"
                :hint="__(':count still unconfirmed', ['count' => $today['unconfirmed']])" />
        </div>
    </div>

    {{-- Trend and calendar --}}
    <div class="grid gap-5 xl:grid-cols-12">
        <x-card :title="__('Games, last 14 days')" :subtitle="__('Paid in cash and by M-Pesa')" :delay="120" class="xl:col-span-8">
            <x-chart.line :labels="$daily['labels']" :height="'h-64'" :series="[
                ['name' => __('Cash'), 'color' => 'var(--chart-cash)', 'values' => $daily['cash']],
                ['name' => __('M-Pesa'), 'color' => 'var(--chart-mpesa)', 'values' => $daily['mpesa']],
            ]" />
        </x-card>

        <x-card :title="$this->monthStart->format('F Y')" :subtitle="__('Pick a day to see its games')" :delay="180" class="xl:col-span-4">
            <x-slot:action>
                <button type="button" wire:click="previousMonth" class="rounded-xl p-2 text-zinc-500 transition hover:bg-zinc-100 dark:hover:bg-white/10" aria-label="{{ __('Previous month') }}"><flux:icon name="chevron-left" class="size-4" /></button>
                <button type="button" wire:click="nextMonth" @disabled($isCurrentMonth) class="rounded-xl p-2 text-zinc-500 transition hover:bg-zinc-100 disabled:opacity-30 disabled:hover:bg-transparent dark:hover:bg-white/10" aria-label="{{ __('Next month') }}"><flux:icon name="chevron-right" class="size-4" /></button>
            </x-slot:action>
            <x-chart.calendar :month="$this->monthStart" :counts="$this->calendar" :today="\App\Support\Reporting::today()"
                :href="fn ($date) => route('institution.games', ['current_team' => $slug, 'from' => $date, 'to' => $date])" />
        </x-card>
    </div>

    <x-period-filters :people="$this->people" :active="$this->activePreset()" />

    {{-- The chosen period --}}
    <div class="grid gap-5 xl:grid-cols-12">
        <x-card :title="__('Payment split')" :subtitle="$this->from === '' && $this->to === '' ? __('All time') : __('Chosen period')" :delay="60" class="md:col-span-6 xl:col-span-4">
            <x-chart.donut :segments="[
                ['label' => __('Cash'), 'value' => $period['cash'], 'color' => 'var(--chart-cash)'],
                ['label' => __('M-Pesa'), 'value' => $period['mpesa'], 'color' => 'var(--chart-mpesa)'],
            ]">
                <span class="text-3xl font-bold tracking-tight tabular-nums">{{ $period['games'] }}</span>
                <span class="text-xs text-zinc-500">{{ __('games') }}</span>
            </x-chart.donut>
        </x-card>

        <x-card :title="__('Busiest hours')" :subtitle="__('Games by hour of the day')" :delay="120" class="xl:col-span-5">
            <x-chart.columns :labels="$hours['labels']" :height="'h-48'" :every="3" :highlight="$busiest !== false && max($hours['games']) > 0 ? $busiest : null" :series="[
                ['name' => __('Cash'), 'color' => 'var(--chart-cash)', 'values' => $hours['cash']],
                ['name' => __('M-Pesa'), 'color' => 'var(--chart-mpesa)', 'values' => $hours['mpesa']],
            ]" />
        </x-card>

        <x-card :title="__('Success rate')" :subtitle="__('Games that worked')" :delay="180" class="flex flex-col items-center text-center md:col-span-6 xl:col-span-3">
            <x-chart.ring :value="\App\Support\Reporting::successRate($period)" :label="__('worked')" size="size-40" />
            <dl class="mt-5 grid w-full grid-cols-3 gap-2 text-center">
                <div><dt class="text-xs text-zinc-500">{{ __('Used') }}</dt><dd class="text-lg font-bold tabular-nums">{{ $period['games'] }}</dd></div>
                <div><dt class="text-xs text-zinc-500">{{ __('Failed') }}</dt><dd class="text-lg font-bold tabular-nums text-rose-500">{{ $period['failed'] }}</dd></div>
                <div><dt class="text-xs text-zinc-500">{{ __('Expired') }}</dt><dd class="text-lg font-bold tabular-nums text-amber-500">{{ $period['expired'] }}</dd></div>
            </dl>
            <p class="mt-3 text-xs text-zinc-500">{{ __(':count still unconfirmed', ['count' => $period['unconfirmed']]) }}</p>
        </x-card>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <x-card :title="__('Top attendants')" :subtitle="__('Games in the chosen period')" :delay="60">
            <x-chart.hbars :rows="$this->perAttendant->take(6)->map(fn ($row) => ['label' => $row['name'], 'value' => $row['games'], 'sub' => $row['failed'] > 0 ? trans_choice('{1} 1 problem|[2,*] :count problems', $row['failed'], ['count' => $row['failed']]) : null])->all()" :empty="__('No games in this period.')" />
        </x-card>

        <x-card :title="__('Tables')" :subtitle="__('Games per table in the chosen period')" :delay="120">
            <x-chart.hbars :rows="$this->perTable->map(fn ($row) => ['label' => $row->table_id.' · '.$row->location_id, 'value' => (int) $row->games, 'color' => 'var(--chart-cyan)'])->sortByDesc('value')->values()->take(8)->all()" :empty="__('No games in this period.')" />
        </x-card>
    </div>

    <x-card :title="__('Attendant details')" :subtitle="__('Games from the app, and the totals attendants closed their shifts with')" :delay="60" flush>
        <div class="overflow-x-auto px-2 pb-3 sm:px-4">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Attendant') }}</flux:table.column>
                    <flux:table.column>{{ __('Games') }}</flux:table.column>
                    <flux:table.column>{{ __('Cash') }}</flux:table.column>
                    <flux:table.column>{{ __('M-Pesa') }}</flux:table.column>
                    <flux:table.column>{{ __('Failed or expired') }}</flux:table.column>
                    <flux:table.column>{{ __('Shifts') }}</flux:table.column>
                    <flux:table.column>{{ __('Shift cash / M-Pesa') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->perAttendant as $row)
                        <flux:table.row :key="'attendant-'.$row['id']">
                            <flux:table.cell>
                                <span class="flex items-center gap-3 font-medium"><x-avatar :name="$row['name']" class="size-8" />{{ $row['name'] }}</span>
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold tabular-nums">{{ $row['games'] }}</flux:table.cell>
                            <flux:table.cell class="tabular-nums">{{ $row['cash'] }}</flux:table.cell>
                            <flux:table.cell class="tabular-nums">{{ $row['mpesa'] }}</flux:table.cell>
                            <flux:table.cell class="tabular-nums">{{ $row['failed'] }}</flux:table.cell>
                            <flux:table.cell class="tabular-nums">{{ $row['shifts'] }}</flux:table.cell>
                            <flux:table.cell class="tabular-nums">{{ $row['shift_cash'] }} / {{ $row['shift_mpesa'] }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
            @if ($this->perAttendant->isEmpty())
                <p class="py-8 text-center text-sm text-zinc-400">{{ __('Nothing in this period.') }}</p>
            @endif
        </div>
    </x-card>
</div>
