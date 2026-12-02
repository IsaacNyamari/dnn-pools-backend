<?php

use App\Models\AuditLog;
use App\Models\PoolTable;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

const REGISTERED_KEY = '9f2c000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d';

beforeEach(function () {
    $this->team = institution();
    $this->director = director($this->team);
});

function tables_page(?User $user = null, ?Team $team = null)
{
    return Livewire::actingAs($user ?? test()->director)
        ->test('pages::director.tables', ['current_team' => ($team ?? test()->team)->slug]);
}

test('a director registers a key, which the app can then read', function () {
    tables_page()
        ->set('tableId', ' T01 ')
        ->set('pairingKey', '  '.strtoupper(REGISTERED_KEY).'  ')
        ->call('save')
        ->assertHasNoErrors()
        ->set('pairingKey', '')   // nothing to show: the form field is already cleared
        ->assertSee('POOLTABLE-T01');

    $table = PoolTable::sole();
    expect($table->institution_id)->toBe($this->team->id)
        ->and($table->table_id)->toBe('T01')
        ->and($table->pairing_key)->toBe(REGISTERED_KEY);   // normalised to lowercase

    $phone = attendant($this->team);
    with_token(token_for($phone))->getJson("/api/v1/tables/T01/pairing-key?institution_id={$this->team->id}")
        ->assertOk()->assertJsonPath('pairing_key', REGISTERED_KEY);

    expect(AuditLog::where('action', 'PAIRING_KEY_REGISTERED')->sole()->table_id)->toBe('T01');
});

test('the key is never put back into the page after saving, and is encrypted at rest', function () {
    $page = tables_page()->set('tableId', 'T01')->set('pairingKey', REGISTERED_KEY)->call('save');

    $page->assertSet('pairingKey', '')->assertDontSee(REGISTERED_KEY);
    expect(DB::table('pool_tables')->value('pairing_key'))->not->toContain(REGISTERED_KEY);
});

test('registering again replaces the key of the same table', function () {
    tables_page()->set('tableId', 'T01')->set('pairingKey', REGISTERED_KEY)->call('save');
    tables_page()->set('tableId', 'T01')->set('pairingKey', str_repeat('ab', 32))->call('save')->assertHasNoErrors();

    expect(PoolTable::count())->toBe(1)->and(PoolTable::sole()->pairing_key)->toBe(str_repeat('ab', 32));
});

test('bad input is refused and nothing is stored', function (string $tableId, string $key, string $field) {
    tables_page()->set('tableId', $tableId)->set('pairingKey', $key)->call('save')->assertHasErrors([$field]);

    expect(PoolTable::count())->toBe(0)->and(AuditLog::count())->toBe(0);
})->with([
    'key too short' => ['T01', str_repeat('a', 63), 'pairingKey'],
    'key too long' => ['T01', str_repeat('a', 65), 'pairingKey'],
    'key not hex' => ['T01', str_repeat('g', 64), 'pairingKey'],
    'empty key' => ['T01', '', 'pairingKey'],
    'table id too long' => ['TOOLONGID', REGISTERED_KEY, 'tableId'],
    'table id with a space' => ['T 1', REGISTERED_KEY, 'tableId'],
    'empty table id' => ['', REGISTERED_KEY, 'tableId'],
]);

test('a director removes a key and the app can no longer pair that table', function () {
    $table = PoolTable::create(['institution_id' => $this->team->id, 'table_id' => 'T01', 'pairing_key' => REGISTERED_KEY]);

    tables_page()->call('remove', $table->id)->assertHasNoErrors();

    expect(PoolTable::count())->toBe(0)
        ->and(AuditLog::where('action', 'PAIRING_KEY_REMOVED')->count())->toBe(1);

    with_token(token_for(attendant($this->team)))
        ->getJson("/api/v1/tables/T01/pairing-key?institution_id={$this->team->id}")
        ->assertNotFound()->assertJsonPath('code', 'pairing_key_not_registered');
});

test('a director cannot touch another institution\'s tables', function () {
    $foreign = institution();
    $theirs = PoolTable::create(['institution_id' => $foreign->id, 'table_id' => 'T01', 'pairing_key' => REGISTERED_KEY]);

    // Their own T01 is a different row from the foreign T01.
    tables_page()->set('tableId', 'T01')->set('pairingKey', str_repeat('cd', 32))->call('save');
    expect($theirs->fresh()->pairing_key)->toBe(REGISTERED_KEY)->and(PoolTable::count())->toBe(2);

    tables_page()->call('remove', $theirs->id)->assertNotFound();
    expect(PoolTable::count())->toBe(2);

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
        ->assertOk()->assertSee('Pairing key');
});
