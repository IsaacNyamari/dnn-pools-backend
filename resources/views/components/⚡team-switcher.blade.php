<?php

use App\Models\Team;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    /**
     * The institutions this user directs. There is deliberately no way to create one here.
     */
    #[Computed]
    public function institutions()
    {
        return Auth::user()->directedInstitutions();
    }

    public function switchTeam(string $slug): void
    {
        $user = Auth::user();
        $team = Team::where('slug', $slug)->firstOrFail();

        abort_unless($user->directs($team), 403);

        $user->switchTeam($team);

        $this->redirectRoute('dashboard', ['current_team' => $team->slug], navigate: true);
    }
}; ?>

<div>
    @php($current = $this->institutions->firstWhere('id', auth()->user()->current_team_id) ?? $this->institutions->first())

    @if ($this->institutions->count() > 1)
        <flux:dropdown position="bottom" align="start" class="w-full">
            <button type="button" class="flex w-full items-center gap-3 rounded-xl p-2 text-start transition hover:bg-white/5" data-test="team-switcher-trigger">
                <span class="brand-gradient flex size-9 shrink-0 items-center justify-center rounded-xl text-white"><flux:icon name="building-storefront" class="size-5" /></span>
                <span class="grid min-w-0 flex-1 leading-tight">
                    <span class="text-[0.68rem] font-semibold uppercase tracking-[0.16em] text-zinc-500">{{ __('Institution') }}</span>
                    <span class="truncate text-sm font-semibold text-white">{{ $current->name }}</span>
                </span>
                <flux:icon name="chevrons-up-down" variant="micro" class="size-4 text-zinc-400" />
            </button>

            <flux:menu class="min-w-56">
                <flux:menu.heading>{{ __('Institutions') }}</flux:menu.heading>

                @foreach ($this->institutions as $team)
                    <flux:menu.item wire:click="switchTeam('{{ $team->slug }}')" class="cursor-pointer" data-test="team-switcher-item">
                        <div class="flex w-full items-center justify-between">
                            <span>{{ $team->name }}</span>
                            @if ($team->id === $current->id)
                                <flux:icon name="check" class="size-4" />
                            @endif
                        </div>
                    </flux:menu.item>
                @endforeach
            </flux:menu>
        </flux:dropdown>
    @elseif ($current)
        <div class="flex items-center gap-3 p-2">
            <span class="brand-gradient flex size-9 shrink-0 items-center justify-center rounded-xl text-white"><flux:icon name="building-storefront" class="size-5" /></span>
            <span class="grid min-w-0 leading-tight">
                <span class="text-[0.68rem] font-semibold uppercase tracking-[0.16em] text-zinc-500">{{ __('Institution') }}</span>
                <span class="truncate text-sm font-semibold text-white">{{ $current->name }}</span>
            </span>
        </div>
    @endif
</div>
