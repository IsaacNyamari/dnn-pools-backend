<?php

use App\Livewire\Concerns\InteractsWithInstitution;
use App\Models\AuditLog;
use App\Models\PoolTable;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Tables')] class extends Component {
    use InteractsWithInstitution;

    public string $tableId = '';

    /** The table whose "settable" line is on screen. Only its id is kept in the page, never the key. */
    #[Locked]
    public ?int $revealId = null;

    #[Computed]
    public function tables()
    {
        return $this->institution->poolTables()->orderBy('table_id')->get();
    }

    /** Add a table: the server makes its pairing key, so nobody has to invent or type one. */
    public function create(): void
    {
        $this->tableId = trim($this->tableId);

        $this->validate([
            'tableId' => [
                'required',
                'regex:'.PoolTable::TABLE_ID_PATTERN,
                Rule::unique('pool_tables', 'table_id')->where('institution_id', $this->institution->id),
            ],
        ], [
            'tableId.regex' => __('Use 1 to 8 letters, digits, "_" or "-", as in POOLTABLE-<id>.'),
            'tableId.unique' => __('This table already exists. Use "Show key" or "New key" on its row.'),
        ]);

        $table = $this->institution->poolTables()->create([
            'table_id' => $this->tableId,
            'pairing_key' => PoolTable::generatePairingKey(),
        ]);

        AuditLog::record(AuditLog::PAIRING_KEY_REGISTERED, $this->institution->id, auth()->id(), $table->table_id);

        $this->reset('tableId');
        $this->revealId = $table->id;
        unset($this->tables);

        Flux::toast(variant: 'success', text: __('Table added. Give its key to the controller, as shown below.'));
    }

    /** Show the line to paste into the controller's serial console. */
    public function reveal(int $id): void
    {
        $table = $this->institution->poolTables()->findOrFail($id);
        $this->revealId = $table->id;

        AuditLog::record(AuditLog::PAIRING_KEY_SHOWN, $this->institution->id, auth()->id(), $table->table_id);
    }

    public function hide(): void
    {
        $this->revealId = null;
    }

    /** A new key: the controller must be given it again, and the old one stops working. */
    public function regenerate(int $id): void
    {
        $table = $this->institution->poolTables()->findOrFail($id);
        $table->pairing_key = PoolTable::generatePairingKey();
        $table->save();

        AuditLog::record(AuditLog::PAIRING_KEY_REGENERATED, $this->institution->id, auth()->id(), $table->table_id);

        $this->revealId = $table->id;
        unset($this->tables);

        Flux::toast(variant: 'success', text: __('New pairing key made. Give it to the controller.'));
    }

    /** Remove the table: phones can no longer pair it until it is added again. */
    public function remove(int $id): void
    {
        $table = $this->institution->poolTables()->findOrFail($id);
        $table->delete();

        AuditLog::record(AuditLog::PAIRING_KEY_REMOVED, $this->institution->id, auth()->id(), $table->table_id);

        if ($this->revealId === $id) {
            $this->revealId = null;
        }
        unset($this->tables);

        Flux::toast(variant: 'success', text: __('Table removed.'));
    }
}; ?>

<div class="flex flex-col gap-5">
    <x-page-header :eyebrow="$this->institution->name" :title="__('Tables')" :subtitle="__('Add each table here. The server makes its pairing key; the controller is given its id and key once over USB. After that attendants pick the table in the app and pair it without touching the controller.')" icon="key" />

    <x-card :delay="60">
        <form wire:submit="create" class="flex flex-col gap-4 sm:flex-row sm:items-end" data-test="add-table-form">
            <div class="sm:w-56">
                <flux:input wire:model="tableId" :label="__('Table id')" placeholder="T01" maxlength="8" required autocomplete="off" :description="__('The id on the controller: POOLTABLE-<id>.')" />
            </div>
            <flux:button type="submit" variant="primary" icon="plus">{{ __('Add table') }}</flux:button>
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
                                <x-chip :tone="$table->pairing_key !== null ? 'green' : 'zinc'">{{ $table->pairing_key !== null ? __('Ready') : __('Missing') }}</x-chip>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap tabular-nums">{{ \App\Support\Reporting::dateTime($table->updated_at) }}</flux:table.cell>
                            <flux:table.cell class="flex justify-end gap-2">
                                <flux:button size="sm" wire:click="reveal({{ $table->id }})">{{ __('Show key') }}</flux:button>
                                <flux:button size="sm" wire:click="regenerate({{ $table->id }})" wire:confirm="{{ __('Make a new key? The controller must be given it again before phones can pair it.') }}">{{ __('New key') }}</flux:button>
                                <flux:button size="sm" variant="danger" wire:click="remove({{ $table->id }})" wire:confirm="{{ __('Remove this table? Phones cannot pair it until it is added again.') }}">{{ __('Remove') }}</flux:button>
                            </flux:table.cell>
                        </flux:table.row>

                        @if ($this->revealId === $table->id && $table->pairing_key !== null)
                            <flux:table.row :key="'reveal-'.$table->id" data-test="key-reveal">
                                <flux:table.cell colspan="4">
                                    <div class="flex flex-col gap-2 py-2">
                                        <p class="text-sm text-zinc-500">
                                            {{ __('Connect the controller by USB, open its serial monitor (115200 baud) and paste this line once. The controller stores its table id and key, restarts, and then advertises as POOLTABLE-:id.', ['id' => $table->table_id]) }}
                                        </p>
                                        <flux:input readonly copyable value="settable {{ $table->table_id }} {{ $table->pairing_key }}" class="font-mono text-xs" />
                                        <div>
                                            <flux:button size="sm" variant="ghost" wire:click="hide">{{ __('Hide') }}</flux:button>
                                        </div>
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endif
                    @endforeach
                </flux:table.rows>
            </flux:table>

            @if ($this->tables->isEmpty())
                <div class="flex flex-col items-center gap-2 py-12 text-center">
                    <span class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 text-zinc-400 dark:bg-white/5"><flux:icon name="key" class="size-7" /></span>
                    <p class="text-sm text-zinc-500">{{ __('No tables yet. Add the first one above.') }}</p>
                </div>
            @endif
        </div>
    </x-card>
</div>
