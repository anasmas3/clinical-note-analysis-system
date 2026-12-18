<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Writes one row to audit_logs (FR-12): user, action, record, IP address, time.
 *
 * Usage: $audit->log('approve', $user);  or  $audit->log('login_failed', userId: null);
 */
class AuditLogger
{
    public function __construct(private Request $request) {}

    /**
     * @param  string  $action  login, login_failed, logout, view, create, update, delete, approve, reject, suspend, reactivate, link, ...
     * @param  Model|null  $record  The record the action touched, if any.
     * @param  int|null|false  $userId  Who did it. Leave out to use the logged-in user; pass null when nobody is known.
     */
    public function log(string $action, ?Model $record = null, int|null|false $userId = false): AuditLog
    {
        return AuditLog::create([
            'user_id' => $userId === false ? Auth::id() : $userId,
            'action' => $action,
            'table_name' => $record?->getTable(),
            'record_id' => $record?->getKey(),
            'ip_address' => $this->request->ip(),
        ]);
    }
}
