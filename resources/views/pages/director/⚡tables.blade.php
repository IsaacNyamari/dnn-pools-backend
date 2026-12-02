<?php

use App\Livewire\Concerns\InteractsWithInstitution;
use App\Models\AuditLog;
use App\Models\PoolTable;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Tables')] class extends Component {
    use InteractsWithInstitution;

    public string $tableId = '';
    public string $pairingKey = '';

    /** The table controllers of this institution. The key itself is never sent to the page. */
    #[Computed]
    public function tables()
    {
        return $this->institution->poolTables()->orderBy('table_id')->get(['id', 'table_id', 'updated_at', 'pairing_key']);
    }

    /** Register a controller's pairing key, or replace the one on file. */
    public function save(): void
    {
        $this->tableId = trim($this->tableId);
        $this->pairingKey = strtolower(trim($this->pairingKey));

        $this->validate([
            'tableId' => ['required', 'regex:'.PoolTable::TABLE_ID_PATTERN],
            'pairingKey' => ['required', 'regex:'.PoolTable::PAIRING_KEY_PATTERN],
        ], [
            'tableId.regex' => __('Use 1 to 8 letters, digits, "_" or "-", as in POOLTABLE-<id>.'),
            'pairingKey.regex' => __('The pairing key is exactly 64 hex characters (0-9, a-f), as printed by the controller.'),
        ]);

        $table = $this->institution->poolTables()->firstOrNew(['table_id' => $this->tableId]);
        $replaced = $table->exists && $table->pairing_key !== null;
        $table->pairing_key = $this->pairingKey;
        $table->save();

        AuditLog::record(AuditLog::PAIRING_KEY_REGISTERED, $this->institution->id, auth()->id(), $table->table_id);

        // Never keep the key in the page after it is saved.
        $this->reset('pairingKey');
        unset($this->tables);

        Flux::toast(variant: 'success', text: $replaced ? __('Pairing key replaced.') : __('Pairing key registered.'));
    }

    /** Put a table back in the form so its key can be replaced. */
    public function startReplace(int $id): void
    {
        $this->tableId = $this->institution->poolTables()->findOrFail($id)->table_id;
        $this->pairingKey = '';
        $this->resetErrorBag();
    }

    /** Remove the key: phones can no longer pair this table until a new key is registered. */
    public function remove(int $id): void
    {
        $table = $this->institution->poolTables()->findOrFail($id);
        $table->delete();

        AuditLog::record(AuditLog::PAIRING_KEY_REMOVED, $this->institution->id, auth()->id(), $table->table_id);
        unset($this->tables);

        Flux::toast(variant: 'success', text: __('Pairing key removed.'));
    }
}; ?>

<div class="flex flex-col gap-5">
    <x-page-header :eyebrow="$this->institution->name" :title="__('Tables')" :subtitle="__('Pairing keys that let attendants pair a table from the app, without touching the controller.')" icon="key" />

    <x-card :delay="60">
        <form wire:submit="save" class="space-y-4" data-test="pairing-key-form">
            <p class="text-sm text-zinc-500">
                {{ __('When a controller is installed, read its key over USB (type "pairkey" in the serial monitor) and register it here. A controller whose flash is erased makes a new key: register that one instead.') }}
            </p>
            <div class="grid gap-4 sm:grid-cols-[10rem_1fr]">
                <flux:input wire:model="tableId" :label="__('Table id')" placeholder="T01" maxlength="8" required autocomplete="off" />
                <flux:input wire:model="pairingKey" :label="__('Pairing key')" placeholder="64 hex characters" maxlength="64" required autocomplete="off" spellcheck="false" />
            </div>
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" icon="key">{{ __('Save pairing key') }}</flux:button>
            </div>
        </form>
    </x-card>

    <x-card flush :delay="120">
        <div class="overflow-x-auto px-2 pb-3 pt-3 sm:px-4">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Table') }}</flux:table.column>
                    <flux:table.column>{{ __('Pairing key') }}</flux:table.column>
                    <flux:table.column>{{ __('Updated') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->tables as $table)
                        <flux:table.row :key="'table-'.$table->id">
                            <flux:table.cell class="font-medium">POOLTABLE-{{ $table->table_id }}</flux:table.cell>
                            <flux:table.cell>
                                <x-chip :tone="$table->pairing_key !== null ? 'green' : 'zinc'">{{ $table->pairing_key !== null ? __('Registered') : __('Missing') }}</x-chip>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap tabular-nums">{{ \App\Support\Reporting::dateTime($table->updated_at) }}</flux:table.cell>
                            <flux:table.cell class="flex justify-end gap-2">
                                <flux:button size="sm" wire:click="startReplace({{ $table->id }})">{{ __('Replace') }}</flux:button>
                                <flux:button size="sm" variant="danger" wire:click="remove({{ $table->id }})" wire:confirm="{{ __('Remove this key? Phones cannot pair this table until a new key is registered.') }}">{{ __('Remove') }}</flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>

            @if ($this->tables->isEmpty())
                <div class="flex flex-col items-center gap-2 py-12 text-center">
                    <span class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 text-zinc-400 dark:bg-white/5"><flux:icon name="key" class="size-7" /></span>
                    <p class="text-sm text-zinc-500">{{ __('No table keys registered yet.') }}</p>
                </div>
            @endif
        </div>
    </x-card>
</div>
