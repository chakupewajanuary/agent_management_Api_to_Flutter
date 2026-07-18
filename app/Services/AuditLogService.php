<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogService
{
    /**
     * Record audit log
     */
    public static function log(
        int $userId,
        string $action,
        string $module,
        string $description,
        ?Request $request = null
    ): void {

        AuditLog::create([
            'user_id'      => $userId,
            'action'       => strtoupper($action),
            'module_name'  => $module,
            'description'  => $description,
            'ip_address'   => $request ? $request->ip() : null,
        ]);
    }
}