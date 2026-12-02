<?php

use App\Actions\Attendants\CreateAttendant;
use App\Actions\Attendants\SetAttendantActive;
use App\Actions\Users\RevokeAccess;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\TeamRole;
use App\Livewire\Concerns\InteractsWithInstitution;
use App\Models\Membership;
use App\Support\Reporting;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Attendants')] class extends Component {
    use InteractsWithInstitution, PasswordValidationRules, ProfileValidationRules;

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    public bool $showCreate = false;
    public bool $showEdit = false;
    public bool $showPassword = false;

    #[Locked]
    public ?int $membershipId = null;

    #[Computed]
    public function attendants()
    {
        return $this->institution->memberships()
            ->where('role', TeamRole::Member)
            ->with('user')
            ->get()
            ->sortBy(fn (Membership $membership) => Str::lower($membership->user->name));
    }

    /**
     * Each attendant's games today and when they last played, for the cards.
     *
     * @return array<int, array{today: int, last: CarbonImmutable|null}>
     */
    #[Computed]
    public function activity(): array
    {
        $today = Reporting::today();

        $todayGames = Reporting::selectTotals(Reporting::between($this->institution->gameRecords()->getQuery(), 'local_timestamp', $today, $today))
            ->addSelect('attendant_id')
            ->groupBy('attendant_id')
            ->toBase()
            ->pluck('games', 'attendant_id');

        $last = $this->institution->gameRecords()->getQuery()
            ->selectRaw('attendant_id, max(local_timestamp) as last_played')
            ->groupBy('attendant_id')
            ->toBase()
            ->pluck('last_played', 'attendant_id');

        return $this->attendants->mapWithKeys(fn (Membership $membership) => [
            $membership->user_id => [
                'today' => (int) ($todayGames[$membership->user_id] ?? 0),
                'last' => isset($last[$membership->user_id]) ? CarbonImmutable::parse($last[$membership->user_id], 'UTC') : null,
            ],
        ])->all();
    }

    public function startCreate(): void
    {
        $this->resetForm();
        $this->showCreate = true;
    }

    public function create(CreateAttendant $createAttendant): void
    {
        $this->email = Str::lower(trim($this->email));

        $validated = $this->validate([
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ], [
            'email.unique' => __('This email already has an account, so it cannot be added here.'),
        ]);

        $createAttendant->handle($this->institution, $validated['name'], $validated['email'], $validated['password']);

        $this->resetForm();
        unset($this->attendants);

        Flux::toast(variant: 'success', text: __('Attendant added.'));
    }

    public function startEdit(int $membershipId): void
    {
        $membership = $this->manageableAttendant($membershipId);

        $this->resetForm();
        $this->membershipId = $membership->id;
        $this->name = $membership->user->name;
        $this->email = $membership->user->email;
        $this->showEdit = true;
    }

    public function update(): void
    {
        $user = $this->manageableAttendant((int) $this->membershipId)->user;
        $this->email = Str::lower(trim($this->email));

        $user->fill($this->validate($this->profileRules($user->id)))->save();

        $this->resetForm();
        unset($this->attendants);

        Flux::toast(variant: 'success', text: __('Attendant updated.'));
    }

    public function startPassword(int $membershipId): void
    {
        $membership = $this->manageableAttendant($membershipId);

        $this->resetForm();
        $this->membershipId = $membership->id;
        $this->showPassword = true;
    }

    public function setPassword(RevokeAccess $revokeAccess): void
    {
        $user = $this->manageableAttendant((int) $this->membershipId)->user;

        $validated = $this->validate(['password' => $this->passwordRules()]);

        $user->update(['password' => $validated['password']]);
        $revokeAccess->handle($user);

        $this->resetForm();

        Flux::toast(variant: 'success', text: __('Password set. The attendant must sign in again.'));
    }

    public function setActive(int $membershipId, bool $active, SetAttendantActive $setActive): void
    {
        $setActive->handle($this->attendant($membershipId), $active);

        unset($this->attendants);

        Flux::toast(variant: 'success', text: $active ? __('Attendant reactivated.') : __('Attendant deactivated.'));
    }

    /**
     * An attendant of this institution. Ids come from the browser, so they are always
     * looked up inside the institution.
     */
    private function attendant(int $membershipId): Membership
    {
        return $this->institution->memberships()
            ->where('role', TeamRole::Member)
            ->findOrFail($membershipId);
    }

    /**
     * An attendant whose account details this director may change.
     */
    private function manageableAttendant(int $membershipId): Membership
    {
        $membership = $this->attendant($membershipId);

        abort_unless($membership->accountBelongsOnlyToThisInstitution(), 403);

        return $membership;
    }

    private function resetForm(): void
    {
        $this->reset('name', 'email', 'password', 'password_confirmation', 'membershipId', 'showCreate', 'showEdit', 'showPassword');
        $this->resetValidation();
    }
}; ?>

<div class="flex flex-col gap-5">
    <x-page-header :eyebrow="$this->institution->name" :title="__('Attendants')" :subtitle="__('People who sign in to the mobile app to start games.')" icon="user-group">
        <flux:button variant="primary" icon="user-plus" wire:click="startCreate" data-test="add-attendant">{{ __('Add attendant') }}</flux:button>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card :label="__('Attendants')" :value="$this->attendants->count()" icon="user-group" tone="emerald" :delay="40" :hint="__(':count active', ['count' => $this->attendants->where('is_active', true)->count()])" />
        <x-stat-card :label="__('Played today')" :value="collect($this->activity)->filter(fn ($a) => $a['today'] > 0)->count()" icon="play-circle" tone="cyan" :delay="80" :hint="__('Attendants with a game today')" />
        <x-stat-card :label="__('Games today')" :value="collect($this->activity)->sum('today')" icon="chart-bar" tone="blue" :delay="120" />
    </div>

    @if ($this->attendants->isEmpty())
        <x-card :delay="80" class="flex flex-col items-center gap-3 py-12 text-center">
            <span class="brand-gradient flex size-16 items-center justify-center rounded-3xl text-white"><flux:icon name="user-plus" class="size-8" /></span>
            <p class="text-lg font-semibold">{{ __('No attendants yet') }}</p>
            <p class="max-w-sm text-sm text-zinc-500">{{ __('Add the people who run your tables. They sign in to the mobile app with the email and password you set.') }}</p>
            <flux:button variant="primary" icon="user-plus" wire:click="startCreate">{{ __('Add attendant') }}</flux:button>
        </x-card>
    @else
        <div class="grid gap-5 sm:grid-cols-2 2xl:grid-cols-3">
            @foreach ($this->attendants as $membership)
                @php
                    $manageable = $membership->accountBelongsOnlyToThisInstitution();
                    $info = $this->activity[$membership->user_id];
                @endphp
                <x-card :delay="60 + $loop->index * 40" wire:key="membership-{{ $membership->id }}" @class(['opacity-75' => ! $membership->is_active])>
                    <div class="flex items-start gap-4">
                        <x-avatar :name="$membership->user->name" class="size-14 text-base" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-lg font-semibold">{{ $membership->user->name }}</p>
                            <p class="truncate text-sm text-zinc-500">{{ $membership->user->email }}</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <x-chip :tone="$membership->is_active ? 'green' : 'zinc'">{{ $membership->is_active ? __('Active') : __('Deactivated') }}</x-chip>
                                @unless ($manageable)
                                    <x-chip tone="blue" :dot="false">{{ __('Shared account') }}</x-chip>
                                @endunless
                            </div>
                        </div>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-3 rounded-2xl bg-zinc-50 p-3 dark:bg-white/5">
                        <div>
                            <dt class="text-xs text-zinc-500">{{ __('Games today') }}</dt>
                            <dd class="text-2xl font-bold tabular-nums">{{ $info['today'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-zinc-500">{{ __('Last game') }}</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $info['last'] ? Reporting::dateTime($info['last']) : __('None yet') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($manageable)
                            <flux:button size="sm" icon="pencil" wire:click="startEdit({{ $membership->id }})">{{ __('Edit') }}</flux:button>
                            <flux:button size="sm" icon="key" wire:click="startPassword({{ $membership->id }})">{{ __('Set password') }}</flux:button>
                        @endif

                        @if ($membership->is_active)
                            <flux:button size="sm" variant="danger" class="ms-auto" wire:click="setActive({{ $membership->id }}, false)" wire:confirm="{{ __('Deactivate this attendant? They lose app access.') }}">{{ __('Deactivate') }}</flux:button>
                        @else
                            <flux:button size="sm" variant="primary" class="ms-auto" wire:click="setActive({{ $membership->id }}, true)">{{ __('Reactivate') }}</flux:button>
                        @endif
                    </div>
                </x-card>
            @endforeach
        </div>
    @endif
    <flux:modal wire:model.self="showCreate" class="w-full max-w-lg">
        <form wire:submit="create" class="space-y-5">
            <flux:heading size="lg">{{ __('Add attendant') }}</flux:heading>
            <flux:input wire:model="name" :label="__('Name')" required />
            <flux:input wire:model="email" type="email" :label="__('Email')" required autocomplete="off" />
            <flux:input wire:model="password" type="password" :label="__('Password')" required autocomplete="new-password" viewable />
            <flux:input wire:model="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" viewable />
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">{{ __('Add') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model.self="showEdit" class="w-full max-w-lg">
        <form wire:submit="update" class="space-y-5">
            <flux:heading size="lg">{{ __('Edit attendant') }}</flux:heading>
            <flux:input wire:model="name" :label="__('Name')" required />
            <flux:input wire:model="email" type="email" :label="__('Email')" required autocomplete="off" />
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model.self="showPassword" class="w-full max-w-lg">
        <form wire:submit="setPassword" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Set password') }}</flux:heading>
                <flux:subheading>{{ __('This signs the attendant out of the app and the website.') }}</flux:subheading>
            </div>
            <flux:input wire:model="password" type="password" :label="__('New password')" required autocomplete="new-password" viewable />
            <flux:input wire:model="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" viewable />
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">{{ __('Set password') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
