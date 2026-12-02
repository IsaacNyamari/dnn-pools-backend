<?php

use App\Models\AuditLog;
use App\Models\PoolTable;
use Illuminate\Support\Facades\DB;

const PAIRING_KEY = '000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f';

beforeEach(function () {
    $this->team = institution();
    $this->attendant = attendant($this->team);
    $this->token = token_for($this->attendant);
    $this->table = PoolTable::create([
        'institution_id' => $this->team->id,
        'table_id' => 'T01',
        'pairing_key' => PAIRING_KEY,
    ]);
});

function pairing_key_url(int $institutionId, string $tableId = 'T01'): string
{
    return "/api/v1/tables/{$tableId}/pairing-key?institution_id={$institutionId}";
}

test('an attendant reads the key of a table of their institution', function () {
    with_token($this->token)->getJson(pairing_key_url($this->team->id))
        ->assertOk()
        ->assertExactJson(['table_id' => 'T01', 'pairing_key' => PAIRING_KEY])
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('a director reads it too', function () {
    $director = director($this->team);

    with_token(token_for($director))->getJson(pairing_key_url($this->team->id))
        ->assertOk()->assertJsonPath('pairing_key', PAIRING_KEY);
});

test('every read is audited without writing the key', function () {
    with_token($this->token)->getJson(pairing_key_url($this->team->id))->assertOk();

    $log = AuditLog::sole();
    expect($log->only(['institution_id', 'user_id', 'action', 'table_id']))->toBe([
        'institution_id' => $this->team->id,
        'user_id' => $this->attendant->id,
        'action' => 'PAIRING_KEY_READ',
        'table_id' => 'T01',
    ])->and(json_encode($log->getAttributes()))->not->toContain(PAIRING_KEY);
});

test('the key is encrypted in the database', function () {
    $raw = DB::table('pool_tables')->where('id', $this->table->id)->value('pairing_key');

    expect($raw)->not->toBe(PAIRING_KEY)->and($raw)->not->toContain(PAIRING_KEY)
        ->and($this->table->fresh()->pairing_key)->toBe(PAIRING_KEY);
});

test('a member of another institution cannot read it', function () {
    $foreign = attendant(institution());

    with_token(token_for($foreign))->getJson(pairing_key_url($this->team->id))
        ->assertForbidden()->assertJsonPath('code', 'forbidden_institution');

    expect(AuditLog::count())->toBe(0);
});

test('a deactivated attendant cannot read it', function () {
    $gone = attendant($this->team, active: false);

    with_token(token_for($gone))->getJson(pairing_key_url($this->team->id))
        ->assertForbidden()->assertJsonPath('code', 'forbidden_institution');
});

test('a table id from another institution is not found, even with the right key id elsewhere', function () {
    $other = institution();
    $mine = attendant($other);
    PoolTable::create(['institution_id' => $other->id, 'table_id' => 'T02', 'pairing_key' => str_repeat('ab', 32)]);

    // T02 exists only in the other institution: an attendant of $this->team gets nothing for it.
    with_token($this->token)->getJson(pairing_key_url($this->team->id, 'T02'))
        ->assertNotFound()->assertJsonPath('code', 'pairing_key_not_registered');
    with_token(token_for($mine))->getJson(pairing_key_url($other->id, 'T02'))
        ->assertOk()->assertJsonPath('pairing_key', str_repeat('ab', 32));
});

test('an unknown table, or a table without a key, is pairing_key_not_registered', function () {
    PoolTable::create(['institution_id' => $this->team->id, 'table_id' => 'T03', 'pairing_key' => null]);

    with_token($this->token)->getJson(pairing_key_url($this->team->id, 'T09'))
        ->assertNotFound()->assertJsonPath('code', 'pairing_key_not_registered');
    with_token($this->token)->getJson(pairing_key_url($this->team->id, 'T03'))
        ->assertNotFound()->assertJsonPath('code', 'pairing_key_not_registered');
});

test('the institution id is required', function () {
    with_token($this->token)->getJson('/api/v1/tables/T01/pairing-key')
        ->assertStatus(422)->assertJsonValidationErrors(['institution_id']);
});

test('a table id the controller could not have is not found', function () {
    with_token($this->token)->getJson(pairing_key_url($this->team->id, 'TOOLONGID'))->assertNotFound();
    with_token($this->token)->getJson(pairing_key_url($this->team->id, 'T0%201'))->assertNotFound();
});

test('signing in is required', function () {
    app('auth')->forgetGuards();

    $this->getJson(pairing_key_url($this->team->id))->assertUnauthorized();
});

test('the app key is required like for every API call', function () {
    config(['pool.app_keys' => ['the-real-key']]);

    with_token($this->token)->getJson(pairing_key_url($this->team->id))
        ->assertForbidden()->assertJsonPath('code', 'invalid_app_key');
    with_token($this->token)->withHeader('X-App-Key', 'the-real-key')->getJson(pairing_key_url($this->team->id))
        ->assertOk();
});
