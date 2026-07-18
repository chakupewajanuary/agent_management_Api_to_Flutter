<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\User;
use App\Models\Agent;
use App\Models\Assistant;
use App\Models\Transaction;
use App\Models\Expense;
use App\Models\AuditLog;
use App\Models\DailyReconciliation;
use App\Models\AgentNetworkAccount;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        if ($user->role == 'admin') {
            return response()->json([
                // 'success' => true,
                $this->adminDashboard()
            ]);
        }

        if ($user->role == 'agent') {

            if (!$user->agent) {
                return response()->json([
                    'success' => false,
                    'message' => 'Agent profile not found.'
                ], 404);
            }

            return response()->json(
                $this->agentDashboard($user)
            );
        }

        if ($user->role == 'assistant') {

            if (!$user->assistant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Assistant profile not found.'
                ], 404);
            }

            return response()->json(
                // 'success' => true,
                $this->assistantDashboard($user)
            );
        }

        return response()->json([
            'success' => false,
            'message' => 'Unauthorized.'
        ], 403);
    }
    private function adminDashboard()
    {
        $today = now()->toDateString();

        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        // Today's statistics
        $todayTransactions = Transaction::whereDate('transaction_time', $today)->count();

        $todayTransactionVolume = Transaction::whereDate('transaction_time', $today)->sum('amount');

        $todayCommission = Transaction::whereDate('transaction_time', $today)->sum('commission');

        $todayVat = Transaction::whereDate('transaction_time', $today)->sum('vat');

        $todayRevenue = $todayCommission + $todayVat;

        $todayExpenses = Expense::whereDate('expense_date', $today)->sum('amount');

        $todayProfit = $todayCommission - $todayExpenses;

        // Business status
        $totalUsers = User::count();

        $totalAgents = Agent::count();

        $totalAssistants = Assistant::count();

        $notifications = Notification::where('is_deleted', false)->count();

        $totalFloat = AgentNetworkAccount::sum('current_float_balance');

        // Weekly statistics
        $weeklyTransactions = Transaction::whereBetween(
            'transaction_time',
            [$weekStart, $weekEnd]
        )->count();

        $weeklyCommission = Transaction::whereBetween(
            'transaction_time',
            [$weekStart, $weekEnd]
        )->sum('commission');

        $weeklyVat = Transaction::whereBetween(
            'transaction_time',
            [$weekStart, $weekEnd]
        )->sum('vat');

        $weeklyRevenue = $weeklyCommission + $weeklyVat;

        $weeklyExpenses = Expense::whereBetween(
            'expense_date',
            [$weekStart->toDateString(), $weekEnd->toDateString()]
        )->sum('amount');

        $weeklyProfit = $weeklyCommission - $weeklyExpenses;

        // Monthly statistics
        $monthlyTransactions = Transaction::whereBetween(
            'transaction_time',
            [$monthStart, $monthEnd]
        )->count();

        $monthlyCommission = Transaction::whereBetween(
            'transaction_time',
            [$monthStart, $monthEnd]
        )->sum('commission');

        $monthlyVat = Transaction::whereBetween(
            'transaction_time',
            [$monthStart, $monthEnd]
        )->sum('vat');

        $monthlyRevenue = $monthlyCommission + $monthlyVat;

        $monthlyExpenses = Expense::whereBetween(
            'expense_date',
            [$monthStart->toDateString(), $monthEnd->toDateString()]
        )->sum('amount');

        $monthlyProfit = $monthlyCommission - $monthlyExpenses;

        // Float by network
        $networkFloat = AgentNetworkAccount::with('network')
            ->selectRaw('network_id, SUM(current_float_balance) as total_float')
            ->groupBy('network_id')
            ->get()
            ->map(function ($item) {
                return [
                    'network' => optional($item->network)->network_name,
                    'float' => (double) $item->total_float,
                ];
            });

        // Recent activities
        $activities = AuditLog::with('user')
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'title' => $log->action,
                    'description' => $log->description,
                    'module' => $log->module_name,
                    'user' => optional($log->user)->fullname,
                    'role' => optional($log->user)->role,
                    'created_at' => $log->created_at->diffForHumans(),
                    'icon' => $this->activityIcon($log->action),
                    'color' => $this->activityColor($log->action),
                ];
            });

        return [

            'today_performance' => [
                'transactions' => $todayTransactions,
                'transaction_volume' => $todayTransactionVolume,
                'revenue' => $todayRevenue,
                'commission' => $todayCommission,
                'today_vat' => $todayVat,
                'expenses' => $todayExpenses,
                'profit' => $todayProfit,
            ],

            'business_status' => [
                'users' => $totalUsers,
                'agents' => $totalAgents,
                'assistants' => $totalAssistants,
                'notifications' => $notifications,
                'total_float' => $totalFloat,
            ],

            'weekly_performance' => [
                'transactions' => $weeklyTransactions,
                'revenue' => $weeklyRevenue,
                'commission' => $weeklyCommission,
                'vat' => $weeklyVat,
                'expenses' => $weeklyExpenses,
                'profit' => $weeklyProfit,
            ],

            'monthly_performance' => [
                'transactions' => $monthlyTransactions,
                'revenue' => $monthlyRevenue,
                'commission' => $monthlyCommission,
                'vat' => $monthlyVat,
                'expenses' => $monthlyExpenses,
                'profit' => $monthlyProfit,
            ],

            'network_float' => $networkFloat,

            'recent_activities' => $activities,
        ];
    }
    private function agentDashboard($user)
    {


        $today = now()->toDateString();

        $agent = $user->agent;

        // Agent network accounts
        $networkIds = AgentNetworkAccount::where(
            'agent_id',
            $agent->id
        )->pluck('id');

        // Log::info('Network IDs', $networkIds->toArray());


        // TODAY PERFORMANCE


        $todayTransactions = Transaction::whereIn(
            'network_account_id',
            $networkIds
        )
            ->whereDate('transaction_time', $today)
            ->count();


        $todayTransactionsamount = Transaction::whereIn(
            'network_account_id',
            $networkIds
        )
            ->whereDate('transaction_time', $today)
            ->sum('amount');

        $todayRevenue = Transaction::whereIn(
            'network_account_id',
            $networkIds
        )
            ->whereDate('transaction_time', $today)
            ->get()
            ->sum(function ($transaction) {
                return $transaction->commission + $transaction->vat;
            });

        // vat
        $todayVat = Transaction::whereIn(
            'network_account_id',
            $networkIds
        )
            ->whereDate('transaction_time', $today)
            ->sum('vat');

        $todayCommission = Transaction::whereIn(
            'network_account_id',
            $networkIds
        )
            ->whereDate('transaction_time', $today)
            ->sum('commission');

        $todayExpenseAmount = Expense::whereHas(
            'dailyRecord',
            function ($query) use ($agent, $today) {
                $query->where('agent_id', $agent->id)
                    ->whereDate('reconciliation_date', $today);
            }
        )->sum('amount');

        $todayProfit = $todayCommission - $todayExpenseAmount;

        // BUSINESS STATUS


        $assistants = Assistant::where(
            'assigned_agent_id',
            $agent->id
        )->count();

        $latest = DailyReconciliation::where(
            'agent_id',
            $agent->id
        )
            ->latest()
            ->first();

        $cash = $latest?->opening_cash_balance ?? 0;

        $float = $latest?->opening_float_balance ?? 0;

        $capital = $cash + $float;

        $notifications = Notification::where(
            'user_id',
            $user->id
        )
            ->where('is_deleted', false)
            ->count();


        // WEEKLY PERFORMANCE


        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();

        $weeklyTransactions = Transaction::whereIn(
            'network_account_id',
            $networkIds
        )
            ->whereBetween(
                'transaction_time',
                [$weekStart, $weekEnd]
            )
            ->count();

        $weeklyRevenue = Transaction::whereIn(
            'network_account_id',
            $networkIds
        )
            ->whereBetween(
                'transaction_time',
                [$weekStart, $weekEnd]
            )
            ->selectRaw('SUM(commission + vat) as total')
            ->value('total') ?? 0;

        $weeklyCommission = Transaction::whereIn(
            'network_account_id',
            $networkIds
        )
            ->whereBetween(
                'transaction_time',
                [$weekStart, $weekEnd]
            )
            ->sum('commission');

        $weeklyExpenses = Expense::whereHas(
            'dailyRecord',
            function ($query) use ($agent, $weekStart, $weekEnd) {
                $query->where('agent_id', $agent->id)
                    ->whereBetween(
                        'reconciliation_date',
                        [
                            $weekStart->toDateString(),
                            $weekEnd->toDateString()
                        ]
                    );
            }
        )->sum('amount');

        $weeklyProfit = $weeklyCommission - $weeklyExpenses;


        // RECENT ACTIVITIES


        $assistantUserIds = Assistant::where(
            'assigned_agent_id',
            $agent->id
        )->pluck('user_id');

        $activities = AuditLog::with('user')
            ->where(function ($query) use ($user, $assistantUserIds) {

                $query->where('user_id', $user->id)
                    ->orWhereIn('user_id', $assistantUserIds);

            })
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($log) {

                return [

                    'id' => $log->id,

                    'title' => $log->action,

                    'description' => $log->description,

                    'module' => $log->module_name,

                    'user' => optional($log->user)->fullname,

                    'role' => optional($log->user)->role,

                    'created_at' => $log->created_at->diffForHumans(),

                    'icon' => $this->activityIcon($log->action),

                    'color' => $this->activityColor($log->action),
                ];
            });

        return [

            'today_performance' => [

                'transactions' => $todayTransactions,

                'transactionVolume' => $todayTransactionsamount,

                'revenue' => $todayRevenue,

                'todayVat' => $todayVat,

                'commission' => $todayCommission,

                'expenses' => $todayExpenseAmount,

                'profit' => $todayProfit,
            ],

            'business_status' => [

                'cash' => $cash,

                'float' => $float,

                'capital' => $capital,

                'assistants' => $assistants,

                'notifications' => $notifications,
            ],

            'weekly_performance' => [

                'transactions' => $weeklyTransactions,

                'revenue' => $weeklyRevenue,

                'commission' => $weeklyCommission,

                'expenses' => $weeklyExpenses,

                'profit' => $weeklyProfit,
            ],

            'financial_summary' => [

                'cash' => $cash,

                'float' => $float,

                'capital' => $capital,

                'revenue' => $todayRevenue,

                'commission' => $todayCommission,

                'vat' => Transaction::whereIn(
                    'network_account_id',
                    $networkIds
                )
                    ->whereDate('transaction_time', $today)
                    ->sum('vat'),

                'expenses' => $todayExpenseAmount,

                'profit' => $todayProfit,
            ],

            'recent_activities' => $activities

        ];
    }
    private function assistantDashboard($user)
    {
        $today = now()->toDateString();

        $assistant = $user->assistant;

        $agentId = $assistant->assigned_agent_id;

        // Network accounts za agent
        $networkIds = AgentNetworkAccount::where(
            'agent_id',
            $agentId
        )->pluck('id');

        // Today's Transactions
        $todayTransactions = Transaction::where(
            'performed_by',
            $user->id
        )
            ->whereIn(
                'network_account_id',
                $networkIds
            )
            ->whereDate(
                'transaction_time',
                $today
            )
            ->count();

        // Today's Revenue
        $todayRevenue = Transaction::where(
            'performed_by',
            $user->id
        )
            ->whereDate(
                'transaction_time',
                $today
            )
            ->sum('amount');

        // Today's Commission
        $todayCommission = Transaction::where(
            'performed_by',
            $user->id
        )
            ->whereDate(
                'transaction_time',
                $today
            )
            ->sum('commission');

        // Today's Expenses
        $todayExpenseCount = Expense::where(
            'recorded_by',
            $user->id
        )
            ->whereDate(
                'expense_date',
                $today
            )
            ->count();

        $todayExpenseAmount = Expense::where(
            'recorded_by',
            $user->id
        )
            ->whereDate(
                'expense_date',
                $today
            )
            ->sum('amount');

        // Today's Profit
        $todayProfit = $todayCommission - $todayExpenseAmount;

        // Current Float ya Agent
        $availableFloat = AgentNetworkAccount::where(
            'agent_id',
            $agentId
        )->sum('current_float_balance');

        // Notifications
        $notifications = Notification::where(
            'user_id',
            $user->id
        )
            ->where(
                'is_deleted',
                false
            )
            ->count();

        // Expense Status
        $pendingExpenses = Expense::where(
            'recorded_by',
            $user->id
        )
            ->where('status', 'pending')
            ->count();

        $approvedExpenses = Expense::where(
            'recorded_by',
            $user->id
        )
            ->where('status', 'approved')
            ->count();

        $rejectedExpenses = Expense::where(
            'recorded_by',
            $user->id
        )
            ->where('status', 'rejected')
            ->count();

        // Expense Amounts
        $pendingAmount = Expense::where(
            'recorded_by',
            $user->id
        )
            ->where('status', 'pending')
            ->sum('amount');

        $approvedAmount = Expense::where(
            'recorded_by',
            $user->id
        )
            ->where('status', 'approved')
            ->sum('amount');

        $rejectedAmount = Expense::where(
            'recorded_by',
            $user->id
        )
            ->where('status', 'rejected')
            ->sum('amount');

        // Weekly Performance
        $weeklyTransactions = Transaction::where(
            'performed_by',
            $user->id
        )
            ->whereBetween(
                'transaction_time',
                [
                    now()->startOfWeek(),
                    now()->endOfWeek()
                ]
            )
            ->count();

        $weeklyRevenue = Transaction::where(
            'performed_by',
            $user->id
        )
            ->whereBetween(
                'transaction_time',
                [
                    now()->startOfWeek(),
                    now()->endOfWeek()
                ]
            )
            ->sum('amount');

        $weeklyCommission = Transaction::where(
            'performed_by',
            $user->id
        )
            ->whereBetween(
                'transaction_time',
                [
                    now()->startOfWeek(),
                    now()->endOfWeek()
                ]
            )
            ->sum('commission');

        // Recent Activities
        $activities = AuditLog::with('user')
            ->where(
                'user_id',
                $user->id
            )
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($log) {

                return [

                    'id' => $log->id,

                    'title' => $log->action,

                    'description' => $log->description,

                    'module' => $log->module_name,

                    'user' => optional($log->user)->fullname,

                    'role' => optional($log->user)->role,

                    'created_at' => $log->created_at->diffForHumans(),

                    'icon' => $this->activityIcon($log->action),

                    'color' => $this->activityColor($log->action),
                ];
            });

        return [

            'today_performance' => [

                'transactions' => $todayTransactions,

                'revenue' => $todayRevenue,

                'commission' => $todayCommission,

                'expenses' => $todayExpenseCount,

                'profit' => $todayProfit,
            ],

            'work_status' => [

                'available_float' => $availableFloat,

                'pending_expenses' => $pendingExpenses,

                'approved_expenses' => $approvedExpenses,

                'rejected_expenses' => $rejectedExpenses,

                'notifications' => $notifications,
            ],

            'expense_summary' => [

                'pending_amount' => $pendingAmount,

                'approved_amount' => $approvedAmount,

                'rejected_amount' => $rejectedAmount,

                'today_amount' => $todayExpenseAmount,
            ],

            'weekly_performance' => [

                'transactions' => $weeklyTransactions,

                'revenue' => $weeklyRevenue,

                'commission' => $weeklyCommission,
            ],

            'recent_activities' => $activities,
        ];
    }
    private function activityIcon($action)
    {
        return match (strtoupper($action)) {

            'LOGIN' => 'login',

            'LOGOUT' => 'logout',

            'CREATE' => 'add_circle',

            'UPDATE' => 'edit',

            'DELETE' => 'delete',

            'APPROVE' => 'verified',

            'REJECT' => 'cancel',

            'EXPENSE' => 'receipt_long',

            'TRANSACTION' => 'swap_horiz',

            'FLOAT' => 'account_balance_wallet',

            'ASSISTANT' => 'people',

            default => 'history',
        };
    }

    private function activityColor($action)
    {
        return match (strtoupper($action)) {

            'LOGIN' => '#4CAF50',

            'LOGOUT' => '#FF9800',

            'CREATE' => '#009688',

            'UPDATE' => '#2196F3',

            'DELETE' => '#F44336',

            'APPROVE' => '#4CAF50',

            'REJECT' => '#F44336',

            'EXPENSE' => '#FF5722',

            'TRANSACTION' => '#3F51B5',

            'FLOAT' => '#9C27B0',

            'ASSISTANT' => '#00BCD4',

            default => '#607D8B',
        };
    }
}






