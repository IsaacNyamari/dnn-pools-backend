<?php

use App\Enums\GameStatus;
use App\Enums\TeamRole;
use App\Livewire\Concerns\AuthorizesSystemAdmin;
use App\Models\GameRecord;
use App\Support\InstitutionSummaries;
use App\Support\Reporting;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Platform overview')] class extends Component {
    use AuthorizesSystemAdmin;

    #[Computed]
    public function institutions()
    {
        return InstitutionSummaries::all();
    }

    #[Computed]
    public function directors(): int
    {
        return InstitutionSummaries::activePeople(TeamRole::directorValues());
    }

    #[Computed]
    public function attendants(): int
    {
        return InstitutionSummaries::activePeople([TeamRole::Member->value]);
    }

    #[Computed]
    public function today(): array
    {
        $today = Reporting::today();

        return Reporting::totals(Reporting::between(GameRecord::query(), 'local_timestamp', $today, $today));
    }

    #[Computed]
    public function yesterday(): array
    {
        $day = Reporting::day(Reporting::today())->subDay()->toDateString();

        return Reporting::totals(Reporting::between(GameRecord::query(), 'local_timestamp', $day, $day));
    }

    #[Computed]
    public function allTime(): array
    {
        return Reporting::totals(GameRecord::query());
    }

    /** The last 14 days across every institution. */
    #[Computed]
    public function daily(): array
    {
        return Reporting::dailySeries(GameRecord::query(), 14);
    }

    /** Games per institution over the last 7 days, busiest first. */
    #[Computed]
    public function busiest()
    {
        $today = Reporting::day(Reporting::today());

        $games = Reporting::selectTotals(Reporting::between(GameRecord::query(), 'local_timestamp', $today->subDays(6)->toDateString(), $today->toDateString()))
            ->addSelect('institution_id')
            ->groupBy('institution_id')
            ->toBase()
            ->pluck('games', 'institution_id');

        return $this->institutions
            ->map(fn ($row) => ['label' => $row['team']->name, 'value' => (int) ($games[$row['team']->id] ?? 0)])
            ->sortByDesc('value')
            ->values()
            ->take(6);
    }

    #[Computed]
    public function syncDelay(): array
    {
        return Reporting::syncDelay(GameRecord::query());
    }

    #[Computed]
    public function lastUpload(): ?CarbonImmutable
    {
        $last = GameRecord::query()->toBase()->max('created_at');

        return $last ? CarbonImmutable::parse($last, 'UTC') : null;
    }

    /**
     * The latest uploads, whenever the games were played.
     */
    #[Computed]
    public function recentActivity()
    {
        return GameRecord::query()
            ->with(['institution', 'attendant:id,name', 'uploader:id,name'])
            ->latest('created_at')
            ->latest('id')
            ->limit(15)
            ->get();
    }

    #[Computed]
    public function recentProblems()
    {
        return GameRecord::query()
            ->whereIn('status', [GameStatus::Failed, GameStatus::Expired])
            ->with(['institution', 'attendant:id,name', 'uploader:id,name'])
            ->latest('local_timestamp')
            ->latest('id')
            ->limit(10)
            ->get();
    }
}; ?>

@php
    $today = $this->today;
    $daily = $this->daily;
    $all = $this->allTime;
    $delay = $this->syncDelay;
    $active = $this->institutions->reject(fn ($row) => $row['team']->trashed())->count();
    $suspended = $this->institutions->count() - $active;
    $delayTone = $delay['median'] === null ? 'text-zinc-400' : ($delay['median'] > 3600 ? 'text-amber-500' : 'text-emerald-500');
@endphp

<div class="flex flex-col gap-5">
    <x-page-header :eyebrow="__('System administrator')" :title="__('Platform overview')" :subtitle="__('Every institution, live. Times are in :zone.', ['zone' => config('pool.timezone')])" icon="chart-pie">
        <flux:button :href="route('admin.institutions.index')" wire:navigate variant="primary" icon="plus">{{ __('New institution') }}</flux:button>
    </x-page-header>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card :label="__('Games today')" :value="$today['games']" icon="play-circle" tone="emerald" :delay="40"
            :change="\App\Support\Reporting::change($today['games'], $this->yesterday['games'])" :spark="$daily['games']"
            :hint="__('Cash :cash · M-Pesa :mpesa', ['cash' => $today['cash'], 'mpesa' => $today['mpesa']])" />
        <x-stat-card :label="__('Active institutions')" :value="$active" icon="building-storefront" tone="cyan" :delay="80"
            :hint="__(':count suspended', ['count' => $suspended])" />
        <x-stat-card :label="__('People')" :value="$this->directors + $this->attendants" icon="user-group" tone="blue" :delay="120"
            :hint="__(':directors directors · :attendants attendants', ['directors' => $this->directors, 'attendants' => $this->attendants])" />
        <x-stat-card :label="__('Games all time')" :value="number_format($all['games'])" icon="trophy" tone="amber" :delay="160"
            :hint="__('Cash :cash · M-Pesa :mpesa', ['cash' => number_format($all['cash']), 'mpesa' => number_format($all['mpesa'])])" />
    </div>

    <div class="grid gap-5 xl:grid-cols-12">
        <x-card :title="__('Games, last 14 days')" :subtitle="__('All institutions together')" :delay="100" class="xl:col-span-8">
            <x-chart.line :labels="$daily['labels']" height="h-64" :series="[
                ['name' => __('Cash'), 'color' => 'var(--chart-cash)', 'values' => $daily['cash']],
                ['name' => __('M-Pesa'), 'color' => 'var(--chart-mpesa)', 'values' => $daily['mpesa']],
            ]" />
        </x-card>

        <x-card :title="__('Payment split')" :subtitle="__('All time')" :delay="160" class="xl:col-span-4">
            <x-chart.donut :segments="[
                ['label' => __('Cash'), 'value' => $all['cash'], 'color' => 'var(--chart-cash)'],
                ['label' => __('M-Pesa'), 'value' => $all['mpesa'], 'color' => 'var(--chart-mpesa)'],
            ]">
                <span class="text-3xl font-bold tracking-tight tabular-nums">{{ number_format($all['games']) }}</span>
                <span class="text-xs text-zinc-500">{{ __('games') }}</span>
            </x-chart.donut>
        </x-card>
    </div>

    <div class="grid gap-5 xl:grid-cols-12">
        <x-card :title="__('Busiest institutions')" :subtitle="__('Games in the last 7 days')" :delay="60" class="xl:col-span-5">
            <x-chart.hbars :rows="$this->busiest->all()" :empty="__('No institutions yet.')" />
        </x-card>

        <x-card :title="__('Success rate')" :subtitle="__('All time')" :delay="120" class="flex flex-col items-center text-center xl:col-span-3">
            <x-chart.ring :value="\App\Support\Reporting::successRate($all)" :label="__('worked')" size="size-40" />
            <dl class="mt-5 grid w-full grid-cols-3 gap-2">
                <div><dt class="text-xs text-zinc-500">{{ __('Used') }}</dt><dd class="text-lg font-bold tabular-nums">{{ number_format($all['games']) }}</dd></div>
                <div><dt class="text-xs text-zinc-500">{{ __('Failed') }}</dt><dd class="text-lg font-bold tabular-nums text-rose-500">{{ $all['failed'] }}</dd></div>
                <div><dt class="text-xs text-zinc-500">{{ __('Expired') }}</dt><dd class="text-lg font-bold tabular-nums text-amber-500">{{ $all['expired'] }}</dd></div>
            </dl>
            <p class="mt-3 text-xs text-zinc-500">{{ __('Today: :failed failed, :expired expired', ['failed' => $today['failed'], 'expired' => $today['expired']]) }}</p>
        </x-card>

        <x-card :title="__('Sync health')" :subtitle="__('How soon games reach the server')" :delay="180" class="xl:col-span-4">
            <div class="flex items-end gap-3">
                <p class="whitespace-nowrap text-4xl font-bold tracking-tight tabular-nums {{ $delayTone }}">{{ \App\Support\Reporting::duration($delay['median']) }}</p>
                <p class="pb-2 text-sm text-zinc-500">{{ __('typical, last 7 days') }}</p>
            </div>
            <dl class="mt-5 grid grid-cols-3 gap-3 rounded-2xl bg-zinc-50 p-3 text-center dark:bg-white/5">
                <div><dt class="text-xs text-zinc-500">{{ __('95% within') }}</dt><dd class="text-sm font-bold">{{ \App\Support\Reporting::duration($delay['p95']) }}</dd></div>
                <div><dt class="text-xs text-zinc-500">{{ __('Worst') }}</dt><dd class="text-sm font-bold">{{ \App\Support\Reporting::duration($delay['max']) }}</dd></div>
                <div><dt class="text-xs text-zinc-500">{{ __('Uploads') }}</dt><dd class="text-sm font-bold">{{ $delay['count'] }}</dd></div>
            </dl>
            <p class="mt-4 flex items-center gap-2 text-sm text-zinc-500">
                <flux:icon name="signal" class="size-4 text-brand-emerald" />
                {{ __('Last upload :time', ['time' => \App\Support\Reporting::dateTime($this->lastUpload)]) }}
            </p>
        </x-card>
    </div>

    <x-card :title="__('Institutions')" :subtitle="__('Select one to look inside it')" :delay="60" flush>
        <div class="overflow-x-auto px-2 pb-3 sm:px-4">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Institution') }}</flux:table.column>
                    <flux:table.column>{{ __('Status') }}</flux:table.column>
                    <flux:table.column>{{ __('Directors') }}</flux:table.column>
                    <flux:table.column>{{ __('Attendants') }}</flux:table.column>
                    <flux:table.column>{{ __('Games today') }}</flux:table.column>
                    <flux:table.column>{{ __('Games all time') }}</flux:table.column>
                    <flux:table.column>{{ __('Last upload') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->institutions as $row)
                        <flux:table.row :key="'institution-'.$row['team']->id">
                            <flux:table.cell>
                                <a href="{{ route('admin.institutions.show', $row['team']->id) }}" wire:navigate class="flex items-center gap-3 font-semibold hover:text-brand-emerald">
                                    <x-avatar :name="$row['team']->name" class="size-9" />{{ $row['team']->name }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell><x-chip :tone="$row['team']->trashed() ? 'red' : 'green'">{{ $row['team']->trashed() ? __('Suspended') : __('Active') }}</x-chip></flux:table.cell>
                            <flux:table.cell class="tabular-nums">{{ $row['directors'] }}</flux:table.cell>
                            <flux:table.cell class="tabular-nums">{{ $row['attendants'] }}</flux:table.cell>
                            <flux:table.cell class="font-semibold tabular-nums">{{ $row['today'] }}</flux:table.cell>
                            <flux:table.cell class="tabular-nums">{{ number_format($row['games']) }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap text-zinc-500">{{ \App\Support\Reporting::dateTime($row['last_upload']) }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
            @if ($this->institutions->isEmpty())
                <p class="py-8 text-center text-sm text-zinc-400">{{ __('No institutions yet.') }}</p>
            @endif
        </div>
    </x-card>

    <x-card :title="__('Recent activity')" :subtitle="__('The latest uploads from the phones')" :delay="60" flush>
        <x-games-table :records="$this->recentActivity" show-institution :empty="__('No uploads yet.')" />
    </x-card>

    <x-card :title="__('Recent failed and expired games')" :subtitle="__('Worth a look if the same table keeps appearing')" :delay="60" flush>
        <x-games-table :records="$this->recentProblems" show-institution :empty="__('None. Everything that was decided worked.')" />
    </x-card>
</div>
