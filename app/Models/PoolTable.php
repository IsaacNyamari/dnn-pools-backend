<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A pool-table controller of an institution.
 *
 * @property int $id
 * @property int $institution_id
 * @property string $table_id
 * @property string|null $pairing_key 64 hex characters; encrypted at rest, never shown on the dashboard
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['institution_id', 'table_id', 'pairing_key'])]
class PoolTable extends Model
{
    /** What the controller advertises and what the app sends: 1-8 letters, digits, "_" or "-". */
    public const TABLE_ID_PATTERN = '/^[A-Za-z0-9_-]{1,8}$/';

    /** 32 bytes as hex, created by the controller on its first boot. */
    public const PAIRING_KEY_PATTERN = '/^[0-9a-f]{64}$/i';

    protected $hidden = ['pairing_key'];

    /**
     * A fresh pairing key: 32 random bytes as 64 lowercase hex characters. The server makes it when a
     * table is added, and the controller is given it once over USB (`setpairkey`).
     */
    public static function generatePairingKey(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'institution_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // The key can pair a controller, so a database dump alone must not reveal it.
            'pairing_key' => 'encrypted',
        ];
    }
}
