<?php

use App\Livewire\Concerns\FiltersByPeriod;
use App\Livewire\Concerns\InteractsWithInstitution;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Shifts')] class extends Component {
    use FiltersByPeriod, InteractsWithInstitution;

    #[Computed]
    public function shifts()
    {
        return $this->applyFilters($this->institution->shifts()->getQuery(), 'start_time')
            ->with(['attendant:id,name', 'uploader:id,name'])
            ->latest('start_time')
            ->latest('id')
            ->paginate(25);
    }

    /** Totals for everything the filters match, not just this page. */
    #[Computed]
    public function totals(): array
    {
        $row = $this->applyFilters($this->institution->shifts()->getQuery(), 'start_time')
            ->selectRaw('count(*) as shifts, coalesce(sum(total_cash), 0) as cash, coalesce(sum(total_mpesa), 0) as mpesa')
            ->toBase()
            ->first();

        return ['shifts' => (int) $row->shifts, 'cash' => (int) $row->cash, 'mpesa' => (int) $row->mpesa];
    }
}; ?>

<div class="flex flex-col gap-5">
    <x-page-header :eyebrow="$this->institution->name" :title="__('Shifts')" :subtitle="__('Closed shifts and the totals each attendant ended with.')" icon="clock" />

    <x-period-filters :people="$this->people" :active="$this->activePreset()" />

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card :label="__('Shifts')" :value="$this->totals['shifts']" icon="clock" tone="emerald" :delay="40" />
        <x-stat-card :label="__('Cash')" :value="$this->totals['cash']" icon="banknotes" tone="cyan" :delay="80" :hint="__('Games, as closed by attendants')" />
        <x-stat-card :label="__('M-Pesa')" :value="$this->totals['mpesa']" icon="device-phone-mobile" tone="blue" :delay="120" :hint="__('Games, as closed by attendants')" />
        <x-stat-card :label="__('Games per shift')" :value="$this->totals['shifts'] > 0 ? round(($this->totals['cash'] + $this->totals['mpesa']) / $this->totals['shifts'], 1) : '—'" icon="chart-bar" tone="amber" :delay="160" />
    </div>

    <x-card flush :delay="120">
        <div class="overflow-x-auto px-2 pb-3 pt-3 sm:px-4">
            <flux:table :paginate="$this->shifts">
                <flux:table.columns>
                    <flux:table.column>{{ __('Started') }}</flux:table.column>
                    <flux:table.column>{{ __('Ended') }}</flux:table.column>
                    <flux:table.column>{{ __('Attendant') }}</flux:table.column>
                    <flux:table.column>{{ __('Location') }}</flux:table.column>
                    <flux:table.column>{{ __('Cash') }}</flux:table.column>
                    <flux:table.column>{{ __('M-Pesa') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->shifts as $shift)
                        <flux:table.row :key="'shift-'.$shift->id">
                            <flux:table.cell class="whitespace-nowrap tabular-nums">{{ \App\Support\Reporting::dateTime($shift->start_time) }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap tabular-nums">{{ \App\Support\Reporting::dateTime($shift->end_time) }}</flux:table.cell>
                            <flux:table.cell>
                                <span class="flex items-center gap-3">
                                    <x-avatar :name="$shift->attendant->name" class="size-8" />
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium">{{ $shift->attendant->name }}</span>
                                        @if ($shift->uploaded_by !== $shift->attendant_id)
                                            <x-chip tone="amber" class="mt-0.5" data-test="uploaded-by">{{ __('Uploaded by :name', ['name' => $shift->uploader->name]) }}</x-chip>
                                        @endif
                                    </span>
                                </span>
                            </flux:table.cell>
                            <flux:table.cell class="text-zinc-500">{{ $shift->location_id }}</flux:table.cell>
                            <flux:table.cell><x-chip tone="green" :dot="false">{{ $shift->total_cash }}</x-chip></flux:table.cell>
                            <flux:table.cell><x-chip tone="blue" :dot="false">{{ $shift->total_mpesa }}</x-chip></flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>

            @if ($this->shifts->isEmpty())
                <div class="flex flex-col items-center gap-2 py-12 text-center">
                    <span class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 text-zinc-400 dark:bg-white/5"><flux:icon name="inbox" class="size-7" /></span>
                    <p class="text-sm text-zinc-500">{{ __('No shifts found.') }}</p>
                </div>
            @endif
        </div>
    </x-card>
</div>
