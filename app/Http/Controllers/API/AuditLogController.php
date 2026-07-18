<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Assistant;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    // Show logs depending on logged user
    public function indexAudit()
    {
        $user = auth()->user();

        // System admin sees everything
        if ($user->role == 'admin') {

            $logs = AuditLog::with('user')
                ->latest()
                ->paginate(50);

            return response()->json([
                'success' => true,
                'data' => $logs
            ]);
        }

        // Agent sees own logs and assistant logs
        if ($user->role == 'agent') {

            $assistantIds = Assistant::where(
                'assigned_agent_id',
                $user->agent->id
            )->pluck('user_id');

            $logs = AuditLog::with('user')
                ->where(function ($query) use ($user, $assistantIds) {

                    $query->where('user_id', $user->id)
                        ->orWhereIn('user_id', $assistantIds);

                })
                ->latest()
                ->paginate(50);

            return response()->json([
                'success' => true,
                'data' => $logs
            ]);
        }

        // Assistant sees only own logs
        $logs = AuditLog::with('user')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(50);

        return response()->json([
            'success' => true,
            'data' => $logs
        ]);
    }

    // Show one audit log
    public function showAudit($id)
    {
        $user = auth()->user();

        $log = AuditLog::with('user')->findOrFail($id);

        // Admin can view every log
        if ($user->role == 'admin') {

            return response()->json([
                'success' => true,
                'data' => $log
            ]);
        }

        // Agent can view own and assistants logs
        if ($user->role == 'agent') {

            $assistantIds = Assistant::where(
                'assigned_agent_id',
                $user->agent->id
            )->pluck('user_id');

            if (
                $log->user_id != $user->id &&
                !$assistantIds->contains($log->user_id)
            ) {

                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            return response()->json([
                'success' => true,
                'data' => $log
            ]);
        }

        // Assistant can only view own log
        if ($log->user_id != $user->id) {

            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $log
        ]);
    }

    // Delete audit log
    public function destroyAudit($id)
    {
        $user = auth()->user();

        if ($user->role != 'admin') {

            return response()->json([
                'success' => false,
                'message' => 'Only admin can delete audit logs.'
            ], 403);
        }

        $log = AuditLog::findOrFail($id);

        $log->delete();

        return response()->json([
            'success' => true,
            'message' => 'Audit log deleted successfully.'
        ]);
    }

    // Remove all audit logs
    public function clearAuditLogs()
    {
        $user = auth()->user();

        if ($user->role != 'admin') {

            return response()->json([
                'success' => false,
                'message' => 'Only admin can clear audit logs.'
            ], 403);
        }

        AuditLog::truncate();

        return response()->json([
            'success' => true,
            'message' => 'All audit logs deleted successfully.'
        ]);
    }
}