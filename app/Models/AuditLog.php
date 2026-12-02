<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $institution_id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $table_id
 * @property Carbon $created_at
 */
#[Fillable(['institution_id', 'user_id', 'action', 'table_id', 'created_at'])]
class AuditLog extends Model
{
    public const PAIRING_KEY_READ = 'PAIRING_KEY_READ';

    /** A table was added and its key made. */
    public const PAIRING_KEY_REGISTERED = 'PAIRING_KEY_REGISTERED';

    /** A director opened the "setpairkey" line on the dashboard. */
    public const PAIRING_KEY_SHOWN = 'PAIRING_KEY_SHOWN';

    public const PAIRING_KEY_REGENERATED = 'PAIRING_KEY_REGENERATED';

    public const PAIRING_KEY_REMOVED = 'PAIRING_KEY_REMOVED';

    public $timestamps = false;

    /**
     * Record one action. Pass ids and names only: never a key or a password.
     */
    public static function record(string $action, ?int $institutionId, ?int $userId, ?string $tableId = null): self
    {
        return static::query()->create([
            'institution_id' => $institutionId,
            'user_id' => $userId,
            'action' => $action,
            'table_id' => $tableId,
            'created_at' => now()->utc(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
