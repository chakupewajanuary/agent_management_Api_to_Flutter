<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\DailyReconciliation;
use App\Models\AgentNetworkAccount;
use Illuminate\Support\Facades\DB;


class DailyReconciliationController extends Controller
{
    //
    // public function openDay(Request $request)
    // {
    //     $user = auth()->user();

    //     // Get business owner(agent) id
    //     $agentId = $this->getAgentId($user);

    //     if (!$agentId) {
    //         return response()->json([
    //             'message' => 'Agent account not found'
    //         ], 422);
    //     }

    //     // Check if today is already opened
    //     $todayRecord = DailyReconciliation::where('agent_id', $agentId)
    //         ->whereDate('reconciliation_date', today())
    //         ->first();

    //     if ($todayRecord) {
    //         return response()->json([
    //             'message' => 'Day already opened',
    //             'data' => $todayRecord
    //         ], 422);
    //     }

    //     // Get previous reconciliation
    //     $lastRecord = DailyReconciliation::where('agent_id', $agentId)
    //         ->latest('reconciliation_date')
    //         ->first();

    //     // Carry forward previous closing cash
    //     $openingCash = $lastRecord?->closing_cash_balance ?? 0;

    //     // Allow manual opening cash if provided
    //     if ($request->filled('opening_cash_balance')) {
    //         $openingCash = (float) $request->opening_cash_balance;
    //     }

    //     // Sum current float from all network accounts
    //     $openingFloat = AgentNetworkAccount::where('agent_id', $agentId)
    //         ->sum('current_float_balance');

    //     // Calculate opening total
    //     $totalOpening = $openingCash + $openingFloat;

    //     // Save opening record
    //     $reconciliation = DailyReconciliation::create([
    //         'agent_id' => $agentId,

    //         // User who opened the day
    //         'recorded_by' => $user->id,

    //         'approved_by' => null,

    //         'opening_cash_balance' => $openingCash,
    //         'opening_float_balance' => $openingFloat,

    //         'closing_cash_balance' => null,
    //         'closing_float_balance' => null,

    //         'total_opening_balance' => $totalOpening,

    //         'total_expenses' => 0,

    //         'total_closing_balance' => null,

    //         'discrepancy' => null,
    //         'discrepancy_reason' => null,

    //         'type_status' => 'open',

    //         'reconciliation_status' => 'pending',

    //         'reconciliation_date' => today(),
    //     ]);

    //     return response()->json([
    //         'message' => 'Day opened successfully',
    //         'role' => $user->role,
    //         'data' => $reconciliation

    //     ], 200);
    // }
    public function openDay(Request $request)
    {
        $user = auth()->user();

        $agentId = $this->getAgentId($user);


        if (!$agentId) {
            return response()->json([
                'message' => 'Agent not found'
            ], 422);
        }


        // check today
        $today = DailyReconciliation::where('agent_id', $agentId)
            ->whereDate('reconciliation_date', today())
            ->first();


        if ($today) {
            return response()->json([
                'message' => 'Day already opened'
            ], 422);
        }



        // last closed day
        $lastRecord = DailyReconciliation::where('agent_id', $agentId)
            ->where('type_status', 'close')
            ->latest('reconciliation_date')
            ->first();



        /*
        previous closing becomes today's initial
        */

        $previousCash = $lastRecord
            ? $lastRecord->closing_cash_balance
            : 0;


        $previousFloat = $lastRecord ? $lastRecord->closing_float_balance : 0;



        // current float from networks
        $currentFloat = AgentNetworkAccount::where('agent_id', $agentId)
            ->sum('current_float_balance');



        /*
          User enters physical cash
        */

        $openingCash = $request->opening_cash_balance;



        if ($openingCash === null) {

            return response()->json([
                'message' => 'Enter opening cash balance'
            ], 422);

        }



        $totalOpening = $openingCash + $currentFloat;



        $record = DailyReconciliation::create([


            'agent_id' => $agentId,


            'recorded_by' => $user->id,


            'opening_cash_balance' => $openingCash,


            // float at start of day
            'opening_float_balance' => $currentFloat,



            'closing_cash_balance' => null,


            'closing_float_balance' => null,



            'total_opening_balance' => $totalOpening,


            'total_expenses' => 0,


            'total_closing_balance' => null,


            'discrepancy' => null,


            'discrepancy_reason' => null,


            'type_status' => 'open',


            'reconciliation_status' => 'pending',


            'reconciliation_date' => today()

        ]);



        return response()->json([

            'message' => 'Day opened successfully',

            'role' => $user->role,

            'data' => $record

        ]);

    }


    // get agent id based on user role for daily reconciliation
    private function getAgentId($user)
    {
        if ($user->role === 'agent' && $user->agent) {
            return $user->agent->id;
        }

        if ($user->role === 'assistant' && $user->assistant) {
            return $user->assistant->assigned_agent_id;
        }

        return null;
    }

    public function closeDay(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'closing_cash_balance' => 'required|numeric|min:0',
            'discrepancy_reason' => 'nullable'
        ]);

        $agentId = $this->getAgentId($user);

        // Find latest open day

        $dailyRecord = DailyReconciliation::where(
            'agent_id',
            $agentId
        )
            ->where(
                'type_status',
                'open'
            )
            ->latest('reconciliation_date')
            ->first();

        if (!$dailyRecord) {

            return response()->json([
                'message' => 'No open day found'
            ], 422);
        }

        // Today can only be closed after 5 PM

        if (
            $dailyRecord->reconciliation_date == today()->toDateString()
        ) {

            if (now()->hour < 13) {

                return response()->json([
                    'message' =>
                        'Business day can only be closed after 01:00 PM'
                ], 422);
            }
        }

        // Current float balance

        $closingFloat = AgentNetworkAccount::where(
            'agent_id',
            $agentId
        )->sum('current_float_balance');

        // Approved expenses

        $totalExpenses = $dailyRecord->expenses()
            ->where('status', 'approved')
            ->sum('amount');

        // Actual closing balance

        $totalClosingBalance =
            $request->closing_cash_balance +
            $closingFloat;

        // Expected balance

        $expectedBalance =
            $dailyRecord->total_opening_balance -
            $totalExpenses;

        // Difference

        $discrepancy =
            $totalClosingBalance -
            $expectedBalance;

        // Discrepancy reason required

        if (
            $discrepancy != 0 &&
            !$request->filled('discrepancy_reason')
        ) {

            if ($discrepancy > 0) {

                return response()->json([
                    'message' =>
                        'An excess amount of TZS ' .
                        number_format(abs($discrepancy), 2) .
                        ' has been detected. Please explain the source of this additional cash.'
                ], 422);
            }

            return response()->json([
                'message' =>
                    'A shortage of TZS ' .
                    number_format(abs($discrepancy), 2) .
                    ' has been detected. Please explain the reason for the missing cash.'
            ], 422);
        }

        // Close day

        $dailyRecord->update([

            'closing_cash_balance' =>
                $request->closing_cash_balance,

            'closing_float_balance' =>
                $closingFloat,

            'total_expenses' =>
                $totalExpenses,

            'total_closing_balance' =>
                $totalClosingBalance,

            'discrepancy' =>
                $discrepancy,

            'discrepancy_reason' =>
                $request->discrepancy_reason,

            'type_status' =>
                'close',

            'reconciliation_status' =>
                $user->role == 'agent'
                ? 'approved'
                : 'pending',

            'approved_by' =>
                $user->role == 'agent'
                ? $user->id
                : null,
        ]);

        // Automatically open today if old day was closed

        if (
            $dailyRecord->reconciliation_date !=
            today()->toDateString()
        ) {

            DailyReconciliation::create([

                'agent_id' =>
                    $agentId,

                'recorded_by' =>
                    $user->id,

                'approved_by' =>
                    null,

                'opening_cash_balance' =>
                    $request->closing_cash_balance,

                'opening_float_balance' =>
                    $closingFloat,

                'closing_cash_balance' =>
                    null,

                'closing_float_balance' =>
                    null,

                'total_opening_balance' =>
                    $request->closing_cash_balance +
                    $closingFloat,

                'total_expenses' =>
                    0,

                'total_closing_balance' =>
                    null,

                'discrepancy' =>
                    null,

                'discrepancy_reason' =>
                    null,

                'type_status' =>
                    'open',

                'reconciliation_status' =>
                    'pending',

                'reconciliation_date' =>
                    today(),
            ]);
        }

        return response()->json([

            'message' =>
                $user->role == 'agent'
                ? 'Business day has been closed successfully. All balances have been reconciled.'
                : 'Your day closing has been submitted successfully and is awaiting approval from your agent.',

            'role' =>
                $user->role,

            'data' =>
                $dailyRecord

        ], 200);
    }

    public function pendingCloseDays()
    {
        $user = auth()->user();

        if ($user->role != 'agent') {

            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $records =
            DailyReconciliation::with([
                'recordedBy'
            ])
                ->where(
                    'agent_id',
                    $user->agent->id
                )
                ->where(
                    'reconciliation_status',
                    'pending'
                )
                ->where(
                    'type_status',
                    'closed'
                )
                ->latest()
                ->get();

        return response()->json([
            'data' => $records
        ]);
    }




    public function approveCloseDay($id)
    {
        $user = auth()->user();

        if ($user->role != 'agent') {

            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $record =
            DailyReconciliation::findOrFail($id);

        $record->update([
            'reconciliation_status' =>
                'approved',

            'approved_by' =>
                $user->id
        ]);

        return response()->json([
            'message' => 'Day approved'
        ]);
    }

    public function rejectCloseDay($id)
    {
        $user = auth()->user();

        if ($user->role != 'agent') {

            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $record =
            DailyReconciliation::findOrFail($id);

        $record->update([
            'reconciliation_status' =>
                'rejected',

            'approved_by' =>
                $user->id
        ]);

        return response()->json([
            'message' => 'Day rejected'
        ]);
    }
}
