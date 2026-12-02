<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PoolTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PairingKeyController extends Controller
{
    /**
     * GET /tables/pairable?institution_id=
     *
     * The tables the app offers on its pairing screen. Never includes a key.
     */
    public function index(Request $request): JsonResponse
    {
        $institutionId = $this->authorizedInstitution($request);

        $tables = PoolTable::query()
            ->where('institution_id', $institutionId)
            ->orderBy('table_id')
            ->get()
            ->map(fn (PoolTable $table) => [
                'table_id' => $table->table_id,
                'name' => 'POOLTABLE-'.$table->table_id,
                'key_ready' => $table->pairing_key !== null,
            ])
            ->values();

        return new JsonResponse(['tables' => $tables]);
    }

    /**
     * GET /tables/{table_id}/pairing-key?institution_id=
     *
     * Any active member of the institution (directors and attendants both pair tables). The key
     * lets the phone prove to the controller that it may pair; it is read only when an attendant
     * pairs a table, never stored on the phone, and every read is audited.
     */
    public function show(Request $request, string $tableId): JsonResponse
    {
        $institutionId = $this->authorizedInstitution($request);
        $user = $request->user();

        $table = PoolTable::query()
            ->where('institution_id', $institutionId)
            ->where('table_id', $tableId)
            ->first();

        if ($table === null || $table->pairing_key === null) {
            throw ApiException::pairingKeyNotRegistered();
        }

        AuditLog::record(AuditLog::PAIRING_KEY_READ, $institutionId, $user->id, $table->table_id);

        return (new JsonResponse([
            'table_id' => $table->table_id,
            'pairing_key' => strtolower($table->pairing_key),
        ]))->header('Cache-Control', 'no-store, private');
    }

    /**
     * The institution_id of the request, once the user is known to be an active member of it.
     */
    private function authorizedInstitution(Request $request): int
    {
        $institutionId = (int) $request->validate([
            'institution_id' => ['required', 'integer', 'min:1'],
        ])['institution_id'];

        $isMember = $request->user()->activeInstitutionMemberships()
            ->where('team_id', $institutionId)
            ->exists();

        if (! $isMember) {
            throw ApiException::forbiddenInstitution('You cannot pair tables for this institution.');
        }

        return $institutionId;
    }
}
