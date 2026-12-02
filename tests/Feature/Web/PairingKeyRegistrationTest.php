<?php

use App\Models\AuditLog;
use App\Models\PoolTable;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->team = institution();
    $this->director = director($this->team);
});

function tables_page(?User $user = null, ?Team $team = null)
{
    return Livewire::actingAs($user ?? test()->director)
        ->test('pages::director.tables', ['current_team' => ($team ?? test()->team)->slug]);
}

test('adding a table makes its pairing key, which the app can then read', function () {
    tables_page()
        ->set('tableId', ' T01 ')
        ->call('create')
        ->assertHasNoErrors()
        ->assertSee('POOLTABLE-T01');

    $table = PoolTable::sole();
    expect($table->institution_id)->toBe($this->team->id)
        ->and($table->table_id)->toBe('T01')
        ->and($table->pairing_key)->toMatch('/^[0-9a-f]{64}$/');

    $phone = attendant($this->team);
    with_token(token_for($phone))->getJson("/api/v1/tables/T01/pairing-key?institution_id={$this->team->id}")
        ->assertOk()->assertJsonPath('pairing_key', $table->pairing_key);

    expect(AuditLog::where('action', 'PAIRING_KEY_REGISTERED')->sole()->table_id)->toBe('T01');
});

test('each table gets a different random key', function () {
    tables_page()->set('tableId', 'T01')->call('create');
    tables_page()->set('tableId', 'T02')->call('create');

    expect(PoolTable::pluck('pairing_key')->unique())->toHaveCount(2);
});

test('the new table shows the line to paste into the controller', function () {
    $page = tables_page()->set('tableId', 'T01')->call('create');
    $key = PoolTable::sole()->pairing_key;

    $page->assertSee("settable T01 {$key}", false);
});

test('the key is not in the page until asked for, and showing it is audited', function () {
    $table = PoolTable::create(['institution_id' => $this->team->id, 'table_id' => 'T01', 'pairing_key' => PoolTable::generatePairingKey()]);

    $page = tables_page()->assertDontSee($table->pairing_key)->assertSet('revealId', null);
    expect(AuditLog::count())->toBe(0);

    $page->call('reveal', $table->id)->assertSee("settable T01 {$table->pairing_key}", false);
    expect(AuditLog::where('action', 'PAIRING_KEY_SHOWN')->sole()->table_id)->toBe('T01');

    $page->call('hide')->assertDontSee($table->pairing_key);
});

test('the key is encrypted in the database', function () {
    tables_page()->set('tableId', 'T01')->call('create');

    $raw = DB::table('pool_tables')->value('pairing_key');
    expect($raw)->not->toMatch('/[0-9a-f]{64}/');
});

test('a new key replaces the old one and the app gets the new one', function () {
    tables_page()->set('tableId', 'T01')->call('create');
    $table = PoolTable::sole();
    $old = $table->pairing_key;

    tables_page()->call('regenerate', $table->id)->assertHasNoErrors();

    $new = $table->fresh()->pairing_key;
    expect($new)->not->toBe($old)->and($new)->toMatch('/^[0-9a-f]{64}$/')
        ->and(AuditLog::where('action', 'PAIRING_KEY_REGENERATED')->count())->toBe(1);

    with_token(token_for(attendant($this->team)))
        ->getJson("/api/v1/tables/T01/pairing-key?institution_id={$this->team->id}")
        ->assertOk()->assertJsonPath('pairing_key', $new);
});

test('bad table ids and duplicates are refused and nothing is stored', function (string $tableId) {
    PoolTable::create(['institution_id' => $this->team->id, 'table_id' => 'T01', 'pairing_key' => PoolTable::generatePairingKey()]);
    $before = PoolTable::sole()->pairing_key;

    tables_page()->set('tableId', $tableId)->call('create')->assertHasErrors(['tableId']);

    expect(PoolTable::count())->toBe(1)->and(PoolTable::sole()->pairing_key)->toBe($before);
})->with([
    'too long' => 'TOOLONGID',
    'with a space' => 'T 1',
    'empty' => '',
    'already added' => 'T01',
]);

test('two institutions can both have a T01', function () {
    $foreign = institution();
    PoolTable::create(['institution_id' => $foreign->id, 'table_id' => 'T01', 'pairing_key' => PoolTable::generatePairingKey()]);

    tables_page()->set('tableId', 'T01')->call('create')->assertHasNoErrors();

    expect(PoolTable::count())->toBe(2);
});

test('a director removes a table and the app can no longer pair it', function () {
    $table = PoolTable::create(['institution_id' => $this->team->id, 'table_id' => 'T01', 'pairing_key' => PoolTable::generatePairingKey()]);

    tables_page()->call('remove', $table->id)->assertHasNoErrors();

    expect(PoolTable::count())->toBe(0)
        ->and(AuditLog::where('action', 'PAIRING_KEY_REMOVED')->count())->toBe(1);

    with_token(token_for(attendant($this->team)))
        ->getJson("/api/v1/tables/T01/pairing-key?institution_id={$this->team->id}")
        ->assertNotFound()->assertJsonPath('code', 'pairing_key_not_registered');
});

test('a director cannot see, replace or remove another institution\'s tables', function () {
    $foreign = institution();
    $theirs = PoolTable::create(['institution_id' => $foreign->id, 'table_id' => 'T01', 'pairing_key' => PoolTable::generatePairingKey()]);
    $theirKey = $theirs->pairing_key;

    tables_page()->call('reveal', $theirs->id)->assertNotFound();
    tables_page()->call('regenerate', $theirs->id)->assertNotFound();
    tables_page()->call('remove', $theirs->id)->assertNotFound();

    expect($theirs->fresh()->pairing_key)->toBe($theirKey)->and(PoolTable::count())->toBe(1)
        ->and(AuditLog::count())->toBe(0);

    // Opening the other institution's page is forbidden.
    Livewire::actingAs($this->director)->test('pages::director.tables', ['current_team' => $foreign->slug])->assertForbidden();
});

test('an attendant cannot open the page', function () {
    $this->actingAs(attendant($this->team))
        ->get(route('institution.tables', ['current_team' => $this->team->slug]))
        ->assertForbidden();
});

test('a director opens the page from the web', function () {
    $this->actingAs($this->director)
        ->get(route('institution.tables', ['current_team' => $this->team->slug]))
        ->assertOk()->assertSee('Add table');
});
