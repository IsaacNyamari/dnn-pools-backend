@props(['people' => null, 'active' => null])

<x-card {{ $attributes->class('!p-4 sm:!p-5') }}>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('Quick ranges') }}">
            @foreach (['today' => __('Today'), 'week' => __('7 days'), 'month' => __('30 days'), 'this-month' => __('This month'), 'all' => __('All time')] as $name => $label)
                <button type="button" wire:click="preset('{{ $name }}')" @class([
                    'rounded-full px-4 py-2 text-sm font-semibold transition',
                    'brand-gradient text-white shadow-md shadow-cyan-500/25' => $active === $name,
                    'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 dark:bg-white/5 dark:text-zinc-300 dark:hover:bg-white/10' => $active !== $name,
                ]) @if ($active === $name) aria-pressed="true" @endif>{{ $label }}</button>
            @endforeach
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <flux:input wire:model.live="from" type="date" :label="__('From')" class="w-40" />
            <flux:input wire:model.live="to" type="date" :label="__('To')" class="w-40" />

            @if ($people)
                <flux:select wire:model.live="attendant" :label="__('Attendant')" class="w-48">
                    <flux:select.option value="">{{ __('Everyone') }}</flux:select.option>
                    @foreach ($people as $id => $name)
                        <flux:select.option :value="$id">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif

            <flux:button variant="ghost" icon="x-mark" wire:click="clearFilters">{{ __('Clear') }}</flux:button>
        </div>
    </div>
</x-card>
