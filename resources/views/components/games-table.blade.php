@props(['records', 'showInstitution' => false, 'paginate' => null, 'empty' => __('No games found.')])

<div {{ $attributes->class('overflow-x-auto px-2 pb-3 sm:px-4') }}>
    <flux:table :paginate="$paginate">
        <flux:table.columns>
            <flux:table.column>{{ __('Played') }}</flux:table.column>
            @if ($showInstitution)
                <flux:table.column>{{ __('Institution') }}</flux:table.column>
            @endif
            <flux:table.column>{{ __('Attendant') }}</flux:table.column>
            <flux:table.column>{{ __('Table') }}</flux:table.column>
            <flux:table.column>{{ __('Code') }}</flux:table.column>
            <flux:table.column>{{ __('Payment') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column>{{ __('Sync delay') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($records as $record)
                <flux:table.row :key="'game-'.$record->id">
                    <flux:table.cell class="whitespace-nowrap tabular-nums">{{ \App\Support\Reporting::dateTime($record->local_timestamp) }}</flux:table.cell>
                    @if ($showInstitution)
                        <flux:table.cell class="font-medium">{{ $record->institution->name }}</flux:table.cell>
                    @endif
                    <flux:table.cell>
                        <span class="flex items-center gap-3">
                            <x-avatar :name="$record->attendant->name" class="size-8" />
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ $record->attendant->name }}</span>
                                @if ($record->uploaded_by !== $record->attendant_id)
                                    <x-chip tone="amber" class="mt-0.5" data-test="uploaded-by">{{ __('Uploaded by :name', ['name' => $record->uploader->name]) }}</x-chip>
                                @endif
                            </span>
                        </span>
                    </flux:table.cell>
                    <flux:table.cell class="whitespace-nowrap font-medium">{{ $record->table_id }} <span class="text-zinc-400">{{ $record->location_id }}</span></flux:table.cell>
                    <flux:table.cell>
                        <code class="rounded-lg bg-zinc-100 px-2 py-1 font-mono text-xs font-semibold tracking-wider dark:bg-white/10">{{ $record->code }}</code>
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($record->payment_method)
                            <x-chip :tone="strtolower($record->payment_method) === 'cash' ? 'green' : 'blue'">{{ $record->payment_method }}</x-chip>
                        @else
                            <span class="text-zinc-400">—</span>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell>
                        <x-chip :tone="['green' => 'green', 'red' => 'red', 'amber' => 'amber', 'zinc' => 'zinc'][$record->status->color()]">{{ $record->status->label() }}</x-chip>
                    </flux:table.cell>
                    <flux:table.cell class="whitespace-nowrap text-zinc-500 tabular-nums">{{ \App\Support\Reporting::duration(\App\Support\Reporting::delaySeconds($record)) }}</flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>

    @if (count($records) === 0)
        <div class="flex flex-col items-center gap-2 py-12 text-center">
            <span class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 text-zinc-400 dark:bg-white/5"><flux:icon name="inbox" class="size-7" /></span>
            <p class="text-sm text-zinc-500">{{ $empty }}</p>
        </div>
    @endif
</div>
