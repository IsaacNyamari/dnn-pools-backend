<?php

use App\Actions\Users\RevokeAccess;
use App\Concerns\PasswordValidationRules;
use App\Enums\TeamRole;
use App\Livewire\Concerns\AuthorizesSystemAdmin;
use App\Models\Membership;
use App\Models\Team;
use App\Support\Reporting;
use Flux\Flux;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    use AuthorizesSystemAdmin, PasswordValidationRules;

    #[Locked]
    public int $institutionId;

    public string $password = '';
    public string $password_confirmation = '';
    public bool $showPassword = false;

    #[Locked]
    public ?int $membershipId = null;

    public function mount(int $institutionId): void
    {
        $this->institutionId = Team::withTrashed()->institutions()->findOrFail($institutionId)->id;
    }

    #[Computed]
    public function institution(): Team
    {
        return Team::withTrashed()->institutions()->findOrFail($this->institutionId);
    }

    #[Computed]
    public function memberships()
    {
        return $this->institution->memberships()
            ->with('user')
            ->get()
            ->sortBy(fn ($membership) => [$membership->role->isDirector() ? 0 : 1, Str::lower($membership->user->name)]);
    }

    #[Computed]
    public function today(): array
    {
        $today = Reporting::today();

        return Reporting::totals(Reporting::between($this->institution->gameRecords()->getQuery(), 'local_timestamp', $today, $today));
    }

    #[Computed]
    public function allTime(): array
    {
        return Reporting::totals($this->institution->gameRecords()->getQuery());
    }

    #[Computed]
    public function syncDelay(): array
    {
        return Reporting::syncDelay($this->institution->gameRecords()->getQuery());
    }

    /** The last 14 days of this institution. */
    #[Computed]
    public function daily(): array
    {
        return Reporting::dailySeries($this->institution->gameRecords()->getQuery(), 14);
    }

    #[Computed]
    public function recentGames()
    {
        return $this->institution->gameRecords()
            ->with(['attendant:id,name', 'uploader:id,name'])
            ->latest('local_timestamp')
            ->latest('id')
            ->limit(25)
            ->get();
    }

    #[Computed]
    public function recentShifts()
    {
        return $this->institution->shifts()
            ->with('attendant:id,name')
            ->latest('start_time')
            ->limit(10)
            ->get();
    }

    public function suspend(): void
    {
        if (! $this->institution->trashed()) {
            $this->institution->delete();
            Flux::toast(variant: 'success', text: __('Institution suspended.'));
        }
    }

    public function restore(): void
    {
        if ($this->institution->trashed()) {
            $this->institution->restore();
            Flux::toast(variant: 'success', text: __('Institution restored.'));
        }
    }

    public function startPassword(int $membershipId): void
    {
        $membership = $this->director($membershipId);

        $this->resetPasswordForm();
        $this->membershipId = $membership->id;
        $this->showPassword = true;
    }

    /**
     * No email is needed: the operator hands the new password to the director.
     */
    public function setPassword(RevokeAccess $revokeAccess): void
    {
        $user = $this->director((int) $this->membershipId)->user;

        $validated = $this->validate(['password' => $this->passwordRules()]);

        $user->update(['password' => $validated['password']]);
        $revokeAccess->handle($user);

        $this->resetPasswordForm();

        Flux::toast(variant: 'success', text: __('Password set. The director must sign in again.'));
    }

    /**
     * A director of this institution whose password may be set here. System administrator
     * accounts are changed with the app:system-admin command only.
     */
    private function director(int $membershipId): Membership
    {
        $membership = $this->institution->memberships()
            ->whereIn('role', TeamRole::directorValues())
            ->findOrFail($membershipId);

        abort_if($membership->user->is_system_admin, 403);

        return $membership;
    }

    private function resetPasswordForm(): void
    {
        $this->reset('password', 'password_confirmation', 'showPassword', 'membershipId');
        $this->resetValidation();
    }

    public function render()
    {
        return $this->view()->title($this->institution->name);
    }
}; ?>

@php
    $institution = $this->institution;
    $today = $this->today;
    $all = $this->allTime;
    $daily = $this->daily;
    $delay = $this->syncDelay;
@endphp

<div class="flex flex-col gap-5">
    <a href="{{ route('admin.institutions.index') }}" wire:navigate class="inline-flex w-fit items-center gap-1.5 text-sm font-medium text-zinc-500 transition hover:text-brand-emerald">
        <flux:icon name="arrow-left" variant="mini" class="size-4" />{{ __('All institutions') }}
    </a>

    <section class="brand-panel rise relative overflow-hidden rounded-[1.75rem] p-6 text-white sm:p-8">
        <img src="{{ asset('logo.svg') }}" alt="" class="pointer-events-none absolute -end-10 -top-10 size-56 opacity-15">
        <div class="relative flex flex-wrap items-center justify-between gap-5">
            <div class="flex min-w-0 items-center gap-5">
                <x-avatar :name="$institution->name" class="size-16 text-xl" />
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-cyan-300/80">{{ __('Institution') }}</p>
                    <h1 class="truncate text-3xl font-bold tracking-tight">{{ $institution->name }}</h1>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <x-chip :tone="$institution->trashed() ? 'red' : 'green'">{{ $institution->trashed() ? __('Suspended') : __('Active') }}</x-chip>
                        <span class="text-sm text-zinc-400">{{ __('Since :date', ['date' => $institution->created_at->setTimezone(config('pool.timezone'))->format('d M Y')]) }}</span>
                    </div>
                </div>
            </div>

            @if ($institution->trashed())
                <flux:button variant="primary" icon="arrow-uturn-left" wire:click="restore">{{ __('Restore') }}</flux:button>
            @else
                <flux:button variant="danger" icon="pause-circle" wire:click="suspend" wire:confirm="{{ __('Suspend this institution? Nobody in it can use the app or dashboard until you restore it.') }}">{{ __('Suspend') }}</flux:button>
            @endif
        </div>
    </section>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card :label="__('Games today')" :value="$today['games']" icon="play-circle" tone="emerald" :delay="40" :spark="$daily['games']"
            :hint="__('Cash :cash · M-Pesa :mpesa', ['cash' => $today['cash'], 'mpesa' => $today['mpesa']])" />
        <x-stat-card :label="__('Games all time')" :value="number_format($all['games'])" icon="trophy" tone="amber" :delay="80"
            :hint="__('Cash :cash · M-Pesa :mpesa', ['cash' => $all['cash'], 'mpesa' => $all['mpesa']])" />
        <x-stat-card :label="__('Failed / expired')" :value="$all['failed'].' / '.$all['expired']" icon="exclamation-triangle" tone="rose" :delay="120" :hint="__('All time')" />
        <x-stat-card :label="__('Typical sync delay')" :value="\App\Support\Reporting::duration($delay['median'])" icon="signal" tone="cyan" :delay="160"
            :hint="__('Worst :max · :count uploads', ['max' => \App\Support\Reporting::duration($delay['max']), 'count' => $delay['count']])" />
    </div>

    <div class="grid gap-5 xl:grid-cols-12">
        <x-card :title="__('Games, last 14 days')" :delay="60" class="xl:col-span-8">
            <x-chart.line :labels="$daily['labels']" height="h-60" :series="[
                ['name' => __('Cash'), 'color' => 'var(--chart-cash)', 'values' => $daily['cash']],
                ['name' => __('M-Pesa'), 'color' => 'var(--chart-mpesa)', 'values' => $daily['mpesa']],
            ]" />
        </x-card>

        <x-card :title="__('Payment split')" :subtitle="__('All time')" :delay="120" class="xl:col-span-4">
            <x-chart.donut :segments="[
                ['label' => __('Cash'), 'value' => $all['cash'], 'color' => 'var(--chart-cash)'],
                ['label' => __('M-Pesa'), 'value' => $all['mpesa'], 'color' => 'var(--chart-mpesa)'],
            ]">
                <span class="text-3xl font-bold tracking-tight tabular-nums">{{ number_format($all['games']) }}</span>
                <span class="text-xs text-zinc-500">{{ __('games') }}</span>
            </x-chart.donut>
        </x-card>
    </div>

    <x-card :title="__('People')" :subtitle="__('Directors run the institution; attendants start games in the app')" :delay="60" flush>
        <div class="overflow-x-auto px-2 pb-3 sm:px-4">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Name') }}</flux:table.column>
                    <flux:table.column>{{ __('Email') }}</flux:table.column>
                    <flux:table.column>{{ __('Role') }}</flux:table.column>
                    <flux:table.column>{{ __('Status') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->memberships as $membership)
                        <flux:table.row :key="'membership-'.$membership->id">
                            <flux:table.cell><span class="flex items-center gap-3 font-medium"><x-avatar :name="$membership->user->name" class="size-8" />{{ $membership->user->name }}</span></flux:table.cell>
                            <flux:table.cell class="text-zinc-500">{{ $membership->user->email }}</flux:table.cell>
                            <flux:table.cell><x-chip :tone="$membership->role->isDirector() ? 'cyan' : 'zinc'" :dot="false">{{ $membership->role->label() }}</x-chip></flux:table.cell>
                            <flux:table.cell><x-chip :tone="$membership->is_active ? 'green' : 'zinc'">{{ $membership->is_active ? __('Active') : __('Deactivated') }}</x-chip></flux:table.cell>
                            <flux:table.cell>
                                @if ($membership->role->isDirector() && ! $membership->user->is_system_admin)
                                    <flux:button size="sm" variant="ghost" icon="key" wire:click="startPassword({{ $membership->id }})">{{ __('Set password') }}</flux:button>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    </x-card>

    <x-card :title="__('Latest games')" :delay="60" flush>
        <x-games-table :records="$this->recentGames" />
    </x-card>

    <x-card :title="__('Latest shifts')" :delay="60" flush>
        <div class="overflow-x-auto px-2 pb-3 sm:px-4">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Started') }}</flux:table.column>
                    <flux:table.column>{{ __('Ended') }}</flux:table.column>
                    <flux:table.column>{{ __('Attendant') }}</flux:table.column>
                    <flux:table.column>{{ __('Cash') }}</flux:table.column>
                    <flux:table.column>{{ __('M-Pesa') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->recentShifts as $shift)
                        <flux:table.row :key="'shift-'.$shift->id">
                            <flux:table.cell class="whitespace-nowrap tabular-nums">{{ \App\Support\Reporting::dateTime($shift->start_time) }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap tabular-nums">{{ \App\Support\Reporting::dateTime($shift->end_time) }}</flux:table.cell>
                            <flux:table.cell><span class="flex items-center gap-3 font-medium"><x-avatar :name="$shift->attendant->name" class="size-8" />{{ $shift->attendant->name }}</span></flux:table.cell>
                            <flux:table.cell><x-chip tone="green" :dot="false">{{ $shift->total_cash }}</x-chip></flux:table.cell>
                            <flux:table.cell><x-chip tone="blue" :dot="false">{{ $shift->total_mpesa }}</x-chip></flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
            @if ($this->recentShifts->isEmpty())
                <p class="py-8 text-center text-sm text-zinc-400">{{ __('No shifts yet.') }}</p>
            @endif
        </div>
    </x-card>
    <flux:modal wire:model.self="showPassword" class="w-full max-w-lg">
        <form wire:submit="setPassword" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Set director password') }}</flux:heading>
                <flux:subheading>{{ __('This signs the director out of the app and the website. It also applies to any other institution they belong to.') }}</flux:subheading>
            </div>
            <flux:input wire:model="password" type="password" :label="__('New password')" required autocomplete="new-password" viewable />
            <flux:input wire:model="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" viewable />
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">{{ __('Set password') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <div>
        <flux:heading size="lg" class="mb-2">{{ __('Latest games') }}</flux:heading>
        <x-games-table :records="$this->recentGames" />
    </div>

    <div class="overflow-x-auto">
        <flux:heading size="lg" class="mb-2">{{ __('Latest shifts') }}</flux:heading>
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Started') }}</flux:table.column>
                <flux:table.column>{{ __('Ended') }}</flux:table.column>
                <flux:table.column>{{ __('Attendant') }}</flux:table.column>
                <flux:table.column>{{ __('Cash') }}</flux:table.column>
                <flux:table.column>{{ __('M-Pesa') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($this->recentShifts as $shift)
                    <flux:table.row :key="'shift-'.$shift->id">
                        <flux:table.cell>{{ \App\Support\Reporting::dateTime($shift->start_time) }}</flux:table.cell>
                        <flux:table.cell>{{ \App\Support\Reporting::dateTime($shift->end_time) }}</flux:table.cell>
                        <flux:table.cell>{{ $shift->attendant->name }}</flux:table.cell>
                        <flux:table.cell>{{ $shift->total_cash }}</flux:table.cell>
                        <flux:table.cell>{{ $shift->total_mpesa }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
        @if ($this->recentShifts->isEmpty())
            <flux:text class="py-6 text-center">{{ __('No shifts yet.') }}</flux:text>
        @endif
    </div>
</div>
