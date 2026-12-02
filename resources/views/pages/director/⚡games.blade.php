<?php

use App\Livewire\Concerns\FiltersByPeriod;
use App\Livewire\Concerns\InteractsWithInstitution;
use App\Support\Reporting;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Games')] class extends Component {
    use FiltersByPeriod, InteractsWithInstitution;

    #[Computed]
    public function records()
    {
        return $this->applyFilters($this->institution->gameRecords()->getQuery(), 'local_timestamp')
            ->with(['attendant:id,name', 'uploader:id,name'])
            ->latest('local_timestamp')
            ->latest('id')
            ->paginate(25);
    }

    /** Totals for everything the filters match, not just this page. */
    #[Computed]
    public function totals(): array
    {
        return Reporting::totals($this->applyFilters($this->institution->gameRecords()->getQuery(), 'local_timestamp'));
    }
}; ?>

<div class="flex flex-col gap-5">
    <x-page-header :eyebrow="$this->institution->name" :title="__('Games')" :subtitle="__('Every game started in the app. Newest first.')" icon="play-circle" />

    <x-period-filters :people="$this->people" :active="$this->activePreset()" />

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card :label="__('Games')" :value="$this->totals['games']" icon="play-circle" tone="emerald" :delay="40" :hint="__('Used and confirmed')" />
        <x-stat-card :label="__('Cash')" :value="$this->totals['cash']" icon="banknotes" tone="cyan" :delay="80" />
        <x-stat-card :label="__('M-Pesa')" :value="$this->totals['mpesa']" icon="device-phone-mobile" tone="blue" :delay="120" />
        <x-stat-card :label="__('Failed or expired')" :value="$this->totals['failed'] + $this->totals['expired']" icon="exclamation-triangle" tone="rose" :delay="160" :hint="__(':count unconfirmed', ['count' => $this->totals['unconfirmed']])" />
    </div>

    <x-card flush :delay="120">
        <x-games-table :records="$this->records" :paginate="$this->records" class="pt-3" />
    </x-card>
</div>
