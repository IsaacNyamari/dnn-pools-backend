<?php

use App\Actions\Institutions\CreateInstitution;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Livewire\Concerns\AuthorizesSystemAdmin;
use App\Models\Team;
use App\Models\User;
use App\Rules\TeamName;
use App\Support\InstitutionSummaries;
use Flux\Flux;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Institutions')] class extends Component {
    use AuthorizesSystemAdmin, PasswordValidationRules, ProfileValidationRules;

    public string $institutionName = '';
    public bool $useExistingAccount = false;
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    #[Computed]
    public function institutions()
    {
        return InstitutionSummaries::all();
    }

    public function create(CreateInstitution $createInstitution): void
    {
        $this->email = Str::lower(trim($this->email));
        $institutionRules = ['institutionName' => ['required', 'string', 'max:255', new TeamName]];

        if ($this->useExistingAccount) {
            $this->validate([...$institutionRules, 'email' => ['required', 'string', 'email']]);

            $director = User::query()->where('email', $this->email)->first();

            if ($director === null) {
                throw ValidationException::withMessages(['email' => __('No account has this email.')]);
            }

            if ($director->is_system_admin) {
                throw ValidationException::withMessages(['email' => __('A system administrator cannot be a director.')]);
            }
        } else {
            $validated = $this->validate([
                ...$institutionRules,
                ...$this->profileRules(),
                'password' => $this->passwordRules(),
            ], [
                'email.unique' => __('This email already has an account. Tick "existing account" to make that person the director.'),
            ]);

            $director = ['name' => $validated['name'], 'email' => $validated['email'], 'password' => $validated['password']];
        }

        $createInstitution->handle(trim($this->institutionName), $director);

        $this->reset();
        unset($this->institutions);

        Flux::toast(variant: 'success', text: __('Institution created.'));
    }

    public function suspend(int $institutionId): void
    {
        Team::query()->institutions()->findOrFail($institutionId)->delete();

        unset($this->institutions);
        Flux::toast(variant: 'success', text: __('Institution suspended.'));
    }

    public function restore(int $institutionId): void
    {
        Team::onlyTrashed()->institutions()->findOrFail($institutionId)->restore();

        unset($this->institutions);
        Flux::toast(variant: 'success', text: __('Institution restored.'));
    }
}; ?>

<div class="flex flex-col gap-5">
    <x-page-header :eyebrow="__('System administrator')" :title="__('Institutions')" :subtitle="__('A suspended institution has no app or dashboard access. Its data is kept.')" icon="building-storefront" />

    <div class="grid gap-5 xl:grid-cols-12">
        <div class="grid gap-5 sm:grid-cols-2 xl:col-span-8 xl:content-start">
            @forelse ($this->institutions as $row)
                <x-card :delay="40 + $loop->index * 40" wire:key="institution-{{ $row['team']->id }}" @class(['opacity-75' => $row['team']->trashed()])>
                    <div class="flex items-start gap-4">
                        <x-avatar :name="$row['team']->name" class="size-14 text-base" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('admin.institutions.show', $row['team']->id) }}" wire:navigate class="block truncate text-lg font-semibold hover:text-brand-emerald">{{ $row['team']->name }}</a>
                            <p class="truncate text-sm text-zinc-500">{{ $row['team']->slug }}</p>
                            <x-chip :tone="$row['team']->trashed() ? 'red' : 'green'" class="mt-2">{{ $row['team']->trashed() ? __('Suspended') : __('Active') }}</x-chip>
                        </div>
                    </div>

                    <dl class="mt-5 grid grid-cols-3 gap-2 rounded-2xl bg-zinc-50 p-3 text-center dark:bg-white/5">
                        <div><dt class="text-xs text-zinc-500">{{ __('Directors') }}</dt><dd class="text-xl font-bold tabular-nums">{{ $row['directors'] }}</dd></div>
                        <div><dt class="text-xs text-zinc-500">{{ __('Attendants') }}</dt><dd class="text-xl font-bold tabular-nums">{{ $row['attendants'] }}</dd></div>
                        <div><dt class="text-xs text-zinc-500">{{ __('Games today') }}</dt><dd class="text-xl font-bold tabular-nums">{{ $row['today'] }}</dd></div>
                    </dl>
                    <p class="mt-3 flex items-center justify-between text-xs text-zinc-500">
                        <span>{{ __(':count games in total', ['count' => number_format($row['games'])]) }}</span>
                        <span>{{ __('Last upload :time', ['time' => \App\Support\Reporting::dateTime($row['last_upload'])]) }}</span>
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <flux:button size="sm" icon="arrow-top-right-on-square" :href="route('admin.institutions.show', $row['team']->id)" wire:navigate>{{ __('Open') }}</flux:button>
                        @if ($row['team']->trashed())
                            <flux:button size="sm" variant="primary" class="ms-auto" wire:click="restore({{ $row['team']->id }})">{{ __('Restore') }}</flux:button>
                        @else
                            <flux:button size="sm" variant="danger" class="ms-auto" wire:click="suspend({{ $row['team']->id }})" wire:confirm="{{ __('Suspend this institution? Nobody in it can use the app or dashboard until you restore it.') }}">{{ __('Suspend') }}</flux:button>
                        @endif
                    </div>
                </x-card>
            @empty
                <x-card class="flex flex-col items-center gap-3 py-12 text-center sm:col-span-2">
                    <span class="brand-gradient flex size-16 items-center justify-center rounded-3xl text-white"><flux:icon name="building-storefront" class="size-8" /></span>
                    <p class="text-lg font-semibold">{{ __('No institutions yet.') }}</p>
                    <p class="max-w-sm text-sm text-zinc-500">{{ __('Create the first one with the form. Its director can then add attendants.') }}</p>
                </x-card>
            @endforelse
        </div>

        <x-card :title="__('New institution')" :subtitle="__('Create it together with its director')" :delay="80" class="xl:col-span-4 xl:sticky xl:top-5 xl:self-start">
            <form wire:submit="create" class="flex flex-col gap-4">
                <flux:input wire:model="institutionName" :label="__('Institution name')" required />

                <div class="rounded-2xl bg-zinc-50 p-4 dark:bg-white/5">
                    <p class="mb-3 text-sm font-semibold">{{ __('Its director') }}</p>
                    <div class="flex flex-col gap-4">
                        <flux:checkbox wire:model.live="useExistingAccount" :label="__('The director has an existing account')" :description="__('They keep their name and password.')" />

                        @unless ($useExistingAccount)
                            <flux:input wire:model="name" :label="__('Director name')" required autocomplete="off" />
                        @endunless

                        <flux:input wire:model="email" type="email" :label="__('Director email')" required autocomplete="off" />

                        @unless ($useExistingAccount)
                            <flux:input wire:model="password" type="password" :label="__('Password')" required autocomplete="new-password" viewable />
                            <flux:input wire:model="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" viewable />
                        @endunless
                    </div>
                </div>

                <flux:button type="submit" variant="primary" icon="plus" class="w-full" data-test="create-institution">{{ __('Create institution') }}</flux:button>
            </form>
        </x-card>
    </div>
</div>