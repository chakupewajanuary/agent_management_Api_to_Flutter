<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Agent;
use App\Models\User;
use App\Models\Expense;
use App\Models\DailyReconciliation;
use App\Services\AuditLogService;

class ExpenseController extends Controller
{
    //

    public function addExpense(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'expense_type' => 'required',
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable'
        ]);

        $agentId = null;

        if ($user->role == 'agent') {
            $agentId = $user->agent->id;
        }

        if ($user->role == 'assistant') {
            $agentId = $user->assistant->assigned_agent_id;
        }

        $dailyRecord = DailyReconciliation::where(
            'agent_id',
            $agentId
        )
            ->whereDate(
                'reconciliation_date',
                today()
            )
            ->first();

        if (!$dailyRecord) {
            return response()->json([
                'message' => 'Open day first'
            ], 422);
        }

        $expense = Expense::create([

            'daily_record_id' => $dailyRecord->id,

            'expense_type' => $request->expense_type,

            'amount' => $request->amount,

            'description' => $request->description,

            'recorded_by' => $user->id,

            'approved_by' =>
                $user->role == 'agent'
                ? $user->id
                : null,

            'status' =>
                $user->role == 'agent'
                ? 'approved'
                : 'pending',

            'expense_date' => today()
        ]);

        // auditlog
        AuditLogService::log(
            $user->id,
            'CREATE',
            'Expense',
            'Added ' . $request->expense_type .
            ' expense worth TZS ' . number_format($request->amount, 2),
            $request
        );

        return response()->json([
            'message' => 'Expense saved successfully',
            'data' => $expense
        ]);
    }


    public function getExpenses()
    {
        $user = auth()->user();

        $agentId = null;

        if ($user->role == 'agent') {
            $agentId = $user->agent->id;
        }

        if ($user->role == 'assistant') {
            $agentId = $user->assistant->assigned_agent_id;
        }

        $expenses = Expense::with([
            'recorder',
            'approver'
        ])
            ->whereHas(
                'dailyRecord',
                function ($q) use ($agentId) {
                    $q->where(
                        'agent_id',
                        $agentId
                    );
                }
            )
            ->latest()
            ->get();

        return response()->json([
            'data' => $expenses
        ]);
    }


    public function approveExpense($id)
    {
        $user = auth()->user();

        if ($user->role != 'agent') {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $expense = Expense::findOrFail($id);

        $expense->update([
            'status' => 'approved',
            'approved_by' => $user->id
        ]);
        // auditlog
        AuditLogService::log(
            $user->id,
            'APPROVE',
            'Expense',
            'Approved expense ID ' . $expense->id .
            ' amount TZS ' . number_format($expense->amount, 2),
            request()
        );

        return response()->json([
            'message' => 'Expense approved'
        ]);
    }


    public function rejectExpense($id)
    {
        $user = auth()->user();

        if ($user->role != 'agent') {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $expense = Expense::findOrFail($id);

        $expense->update([
            'status' => 'rejected',
            'approved_by' => $user->id
        ]);

        // auditlog
        AuditLogService::log(
            $user->id,
            'REJECT',
            'Expense',
            'Rejected expense ID ' . $expense->id .
            ' amount TZS ' . number_format($expense->amount, 2),
            request()
        );

        return response()->json([
            'message' => 'Expense rejected'
        ]);
    }
}
