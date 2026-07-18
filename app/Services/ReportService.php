<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

use App\Models\Transaction;
use App\Models\Expense;
use App\Models\AgentNetworkAccount;
use App\Models\DailyReconciliation;
use App\Models\User;

class ReportService
{
    // Get authenticated user
    private function getUser()
    {
        return Auth::user();
    }
    // Apply date filter
    private function applyDateFilter($query, Request $request)
    {
        if ($request->filled('start_date')) {
            $query->whereDate(
                'transaction_time',
                '>=',
                $request->start_date
            );
        }

        if ($request->filled('end_date')) {
            $query->whereDate(
                'transaction_time',
                '<=',
                $request->end_date
            );
        }

        return $query;
    }
    // Apply network filter
    private function applyNetworkFilter($query, Request $request)
    {
        if ($request->filled('network_id')) {

            $query->whereHas(
                'networkAccount',
                function ($q) use ($request) {

                    $q->where(
                        'network_id',
                        $request->network_id
                    );
                }
            );
        }

        return $query;
    }
    // Apply user filter
    private function applyUserFilter($query, Request $request)
    {
        if ($request->filled('user_id')) {

            $query->where(
                'performed_by',
                $request->user_id
            );
        }

        return $query;
    }
    // // Dashboard summary
    // public function dashboardSummary(Request $request)
    // {
    //     $user = $this->getUser();

    //     if ($user->role == 'agent') {
    //         return $this->agentDashboardSummary($user, $request);
    //     }

    //     if ($user->role == 'assistant') {
    //         return $this->assistantDashboardSummary($user, $request);
    //     }

    //     if ($user->role == 'admin') {
    //         return $this->adminDashboardSummary($request);
    //     }

    //     return [
    //         'message' => 'Unauthorized user.'
    //     ];
    // }
    // Agent dashboard summary
    private function agentDashboardSummary($user, Request $request)
    {
        $agent = $user->agent;

        $networkIds = AgentNetworkAccount::where(
            'agent_id',
            $agent->id
        )->pluck('id');

        $transactions = Transaction::whereIn(
            'network_account_id',
            $networkIds
        );

        $this->applyDateFilter(
            $transactions,
            $request
        );

        $this->applyNetworkFilter(
            $transactions,
            $request
        );

        $this->applyUserFilter(
            $transactions,
            $request
        );
        $transactionCount = (clone $transactions)->count();

        $totalRevenue = (clone $transactions)
            ->sum('amount');

        $totalCommission = (clone $transactions)
            ->sum('commission');

        $totalVat = (clone $transactions)
            ->sum('vat');
        $expenses = Expense::query();

        if ($request->filled('start_date')) {

            $expenses->whereDate(
                'expense_date',
                '>=',
                $request->start_date
            );
        }

        if ($request->filled('end_date')) {

            $expenses->whereDate(
                'expense_date',
                '<=',
                $request->end_date
            );
        }

        if ($request->filled('user_id')) {

            $expenses->where(
                'recorded_by',
                $request->user_id
            );
        }

        $totalExpenses = $expenses->sum('amount');
        $totalFloat = AgentNetworkAccount::where(
            'agent_id',
            $agent->id
        )->sum('current_float_balance');

        $latestReconciliation = DailyReconciliation::where(
            'agent_id',
            $agent->id
        )
            ->latest()
            ->first();

        $cashBalance = $latestReconciliation?->closing_cash_balance ?? 0;
        return [

            'summary' => [

                'transactions' => $transactionCount,

                'revenue' => $totalRevenue,

                'commission' => $totalCommission,

                'vat' => $totalVat,

                'expenses' => $totalExpenses,

                'cash_balance' => $cashBalance,

                'float_balance' => $totalFloat,
            ]
        ];
    }
    // Transaction report
    public function transactionReport(Request $request)
    {
        $user = $this->getUser();

        if ($user->role == 'agent') {
            return $this->agentTransactionReport($user, $request);
        }

        if ($user->role == 'assistant') {
            return $this->assistantTransactionReport($user, $request);
        }

        if ($user->role == 'admin') {
            return $this->adminTransactionReport($request);
        }

        return [
            'message' => 'Unauthorized user.'
        ];
    }
    // Agent transaction report
    private function agentTransactionReport($user, Request $request)
    {
        $agent = $user->agent;

        $networkIds = AgentNetworkAccount::where(
            'agent_id',
            $agent->id
        )->pluck('id');

        $transactions = Transaction::with([
            'networkAccount.network',
            'performer'
        ])
            ->whereIn(
                'network_account_id',
                $networkIds
            );

        $this->applyDateFilter(
            $transactions,
            $request
        );

        $this->applyNetworkFilter(
            $transactions,
            $request
        );

        $this->applyUserFilter(
            $transactions,
            $request
        );
        $transactions = $transactions
            ->latest('transaction_time')
            ->get();
        return $transactions->map(function ($transaction) {

            return [

                'id' => $transaction->id,

                'reference' => $transaction->transaction_reference,

                'customer_name' => $transaction->customer_name,

                'customer_phone' => $transaction->customer_phone,

                'network' => optional(
                    $transaction->networkAccount->network
                )->network_name,

                'agent_code' => optional(
                    $transaction->networkAccount
                )->agent_code,

                'transaction_type' => $transaction->transaction_type,

                'amount' => $transaction->amount,

                'commission' => $transaction->commission,

                'vat' => $transaction->vat,

                'status' => $transaction->transaction_status,

                'performed_by' => optional(
                    $transaction->performer
                )->fullname,

                'transaction_time' => $transaction
                    ->transaction_time,

            ];

        });
    }



    // Assistant transaction report
    private function assistantTransactionReport($user, Request $request)
    {
        $assistant = $user->assistant;

        $networkIds = AgentNetworkAccount::where(
            'agent_id',
            $assistant->assigned_agent_id
        )->pluck('id');

        $transactions = Transaction::with([
            'networkAccount.network',
            'performer'
        ])
            ->where(
                'performed_by',
                $user->id
            )
            ->whereIn(
                'network_account_id',
                $networkIds
            );

        $this->applyDateFilter(
            $transactions,
            $request
        );

        $this->applyNetworkFilter(
            $transactions,
            $request
        );
        $transactions = $transactions
            ->latest('transaction_time')
            ->get();
        return $transactions->map(function ($transaction) {

            return [

                'id' => $transaction->id,

                'reference' => $transaction->transaction_reference,

                'customer_name' => $transaction->customer_name,

                'customer_phone' => $transaction->customer_phone,

                'network' => optional(
                    $transaction->networkAccount->network
                )->network_name,

                'agent_code' => optional(
                    $transaction->networkAccount
                )->agent_code,

                'transaction_type' => $transaction->transaction_type,

                'amount' => $transaction->amount,

                'commission' => $transaction->commission,

                'vat' => $transaction->vat,

                'status' => $transaction->transaction_status,

                'performed_by' => optional(
                    $transaction->performer
                )->fullname,

                'transaction_time' => $transaction->transaction_time,
            ];

        });


    }

    // Admin transaction report
    private function adminTransactionReport(Request $request)
    {
        $transactions = Transaction::with([
            'networkAccount.network',
            'performer'
        ]);

        $this->applyDateFilter(
            $transactions,
            $request
        );

        $this->applyNetworkFilter(
            $transactions,
            $request
        );

        $this->applyUserFilter(
            $transactions,
            $request
        );
        $transactions = $transactions
            ->latest('transaction_time')
            ->get();
        return $transactions->map(function ($transaction) {

            return [

                'id' => $transaction->id,

                'reference' => $transaction->transaction_reference,

                'customer_name' => $transaction->customer_name,

                'customer_phone' => $transaction->customer_phone,

                'network' => optional(
                    $transaction->networkAccount->network
                )->network_name,

                'agent_code' => optional(
                    $transaction->networkAccount
                )->agent_code,

                'transaction_type' => $transaction->transaction_type,

                'amount' => $transaction->amount,

                'commission' => $transaction->commission,

                'vat' => $transaction->vat,

                'status' => $transaction->transaction_status,

                'performed_by' => optional(
                    $transaction->performer
                )->fullname,

                'transaction_time' => $transaction->transaction_time,
            ];

        });
    }

    // Commission report
    public function commissionReport(Request $request)
    {
        $user = $this->getUser();

        if ($user->role == 'agent') {
            return $this->agentCommissionReport(
                $user,
                $request
            );
        }

        if ($user->role == 'assistant') {
            return $this->assistantCommissionReport(
                $user,
                $request
            );
        }

        if ($user->role == 'admin') {
            return $this->adminCommissionReport(
                $request
            );
        }

        return [
            'message' => 'Unauthorized user.'
        ];
    }
    // Agent commission report
    private function agentCommissionReport($user, Request $request)
    {
        $networkIds = AgentNetworkAccount::where(
            'agent_id',
            $user->agent->id
        )->pluck('id');

        $transactions = Transaction::with([
            'networkAccount.network'
        ])
            ->whereIn(
                'network_account_id',
                $networkIds
            );

        $this->applyDateFilter(
            $transactions,
            $request
        );

        $this->applyNetworkFilter(
            $transactions,
            $request
        );

        $transactions = $transactions->get();
        return [

            'total_commission' => $transactions->sum(
                'commission'
            ),

            'total_vat' => $transactions->sum(
                'vat'
            ),

            'net_commission' => $transactions->sum(
                'commission'
            ) - $transactions->sum(
                        'vat'
                    ),

            'total_transactions' => $transactions->count(),

            'report' => $transactions
                ->groupBy(function ($transaction) {

                    return optional(
                        $transaction->networkAccount->network
                    )->network_name;

                })
                ->map(function ($rows, $network) {

                    return [

                        'network' => $network,

                        'transactions' => $rows->count(),

                        'commission' => $rows->sum(
                            'commission'
                        ),

                        'vat' => $rows->sum(
                            'vat'
                        ),

                        'net_commission' => $rows->sum(
                            'commission'
                        ) - $rows->sum(
                                    'vat'
                                ),

                    ];

                })
                ->values()

        ];
    }


    // Assistant commission report
    private function assistantCommissionReport($user, Request $request)
    {
        $assistant = $user->assistant;

        $networkIds = AgentNetworkAccount::where(
            'agent_id',
            $assistant->assigned_agent_id
        )->pluck('id');

        $transactions = Transaction::with([
            'networkAccount.network'
        ])
            ->where(
                'performed_by',
                $user->id
            )
            ->whereIn(
                'network_account_id',
                $networkIds
            );

        $this->applyDateFilter(
            $transactions,
            $request
        );

        $this->applyNetworkFilter(
            $transactions,
            $request
        );

        $transactions = $transactions->get();
        return [

            'total_commission' => $transactions->sum(
                'commission'
            ),

            'total_vat' => $transactions->sum(
                'vat'
            ),

            'net_commission' => $transactions->sum(
                'commission'
            ) - $transactions->sum(
                        'vat'
                    ),

            'total_transactions' => $transactions->count(),

            'report' => $transactions
                ->groupBy(function ($transaction) {

                    return optional(
                        $transaction->networkAccount->network
                    )->network_name;

                })
                ->map(function ($rows, $network) {

                    return [

                        'network' => $network,

                        'transactions' => $rows->count(),

                        'commission' => $rows->sum(
                            'commission'
                        ),

                        'vat' => $rows->sum(
                            'vat'
                        ),

                        'net_commission' => $rows->sum(
                            'commission'
                        ) - $rows->sum(
                                    'vat'
                                ),

                    ];

                })
                ->values()

        ];

    }

    // Admin commission report
    private function adminCommissionReport(Request $request)
    {
        $transactions = Transaction::with([
            'networkAccount.network',
            'performer'
        ]);

        $this->applyDateFilter(
            $transactions,
            $request
        );

        $this->applyNetworkFilter(
            $transactions,
            $request
        );

        $this->applyUserFilter(
            $transactions,
            $request
        );

        $transactions = $transactions->get();

        return [

            'total_commission' => $transactions->sum(
                'commission'
            ),

            'total_vat' => $transactions->sum(
                'vat'
            ),

            'net_commission' => $transactions->sum(
                'commission'
            ) - $transactions->sum(
                        'vat'
                    ),

            'total_transactions' => $transactions->count(),

            'report' => $transactions
                ->groupBy(function ($transaction) {

                    return optional(
                        $transaction->networkAccount->network
                    )->network_name;

                })
                ->map(function ($rows, $network) {

                    return [

                        'network' => $network,

                        'transactions' => $rows->count(),

                        'commission' => $rows->sum(
                            'commission'
                        ),

                        'vat' => $rows->sum(
                            'vat'
                        ),

                        'net_commission' => $rows->sum(
                            'commission'
                        ) - $rows->sum(
                                    'vat'
                                ),

                    ];

                })
                ->values()

        ];
    }




    public function vatReport(Request $request)
    {
        $user = $request->user();

        switch ($user->role) {

            case 'agent':
                return $this->agentVatReport($request);

            case 'assistant':
                return $this->assistantVatReport($request);

            case 'admin':
                return $this->adminVatReport($request);
        }
    }


    private function agentVatReport($user, Request $request)
    {
        $networkIds = AgentNetworkAccount::where(
            'agent_id',
            $user->agent->id
        )->pluck('id');

        $transactions = Transaction::with([
            'networkAccount.network'
        ])
            ->whereIn(
                'network_account_id',
                $networkIds
            );

        $this->applyDateFilter(
            $transactions,
            $request
        );

        $this->applyNetworkFilter(
            $transactions,
            $request
        );

        $transactions = $transactions->get();

        return [

            'total_vat' => $transactions->sum(
                'vat'
            ),

            'total_transactions' => $transactions->count(),

            'report' => $transactions
                ->groupBy(function ($transaction) {

                    return optional(
                        $transaction->networkAccount->network
                    )->network_name;

                })
                ->map(function ($rows, $network) {

                    return [

                        'network' => $network,

                        'transactions' => $rows->count(),

                        'vat' => $rows->sum(
                            'vat'
                        ),

                    ];

                })
                ->values()

        ];
    }
    private function assistantVatReport($user, Request $request)
    {
        $assistant = $user->assistant;

        $networkIds = AgentNetworkAccount::where(
            'agent_id',
            $assistant->assigned_agent_id
        )->pluck('id');

        $transactions = Transaction::with([
            'networkAccount.network'
        ])
            ->where(
                'performed_by',
                $user->id
            )
            ->whereIn(
                'network_account_id',
                $networkIds
            );

        $this->applyDateFilter(
            $transactions,
            $request
        );

        $this->applyNetworkFilter(
            $transactions,
            $request
        );

        $transactions = $transactions->get();

        return [

            'total_vat' => $transactions->sum(
                'vat'
            ),

            'total_transactions' => $transactions->count(),

            'report' => $transactions
                ->groupBy(function ($transaction) {

                    return optional(
                        $transaction->networkAccount->network
                    )->network_name;

                })
                ->map(function ($rows, $network) {

                    return [

                        'network' => $network,

                        'transactions' => $rows->count(),

                        'vat' => $rows->sum(
                            'vat'
                        ),

                    ];

                })
                ->values()

        ];
    }
    private function adminVatReport(Request $request)
    {
        $transactions = Transaction::with([
            'networkAccount.network',
            'performer'
        ]);

        $this->applyDateFilter(
            $transactions,
            $request
        );

        $this->applyNetworkFilter(
            $transactions,
            $request
        );

        $this->applyUserFilter(
            $transactions,
            $request
        );

        $transactions = $transactions->get();

        return [

            'total_vat' => $transactions->sum(
                'vat'
            ),

            'total_transactions' => $transactions->count(),

            'report' => $transactions
                ->groupBy(function ($transaction) {

                    return optional(
                        $transaction->networkAccount->network
                    )->network_name;

                })
                ->map(function ($rows, $network) {

                    return [

                        'network' => $network,

                        'transactions' => $rows->count(),

                        'vat' => $rows->sum(
                            'vat'
                        ),

                    ];

                })
                ->values()

        ];
    }


    public function cashFloatReport(Request $request)
    {
        $user = $request->user();

        switch ($user->role) {

            case 'agent':
                return $this->agentCashFloatReport($request);

            case 'assistant':
                return $this->assistantCashFloatReport($request);

            case 'admin':
                return $this->adminCashFloatReport($request);
        }
    }


    private function agentCashFloatReport($user, Request $request)
    {
        $records = DailyReconciliation::where(
            'agent_id',
            $user->agent->id
        );

        $this->applyDateFilter(
            $records,
            $request
        );

        $records = $records->get();

        $float = AgentNetworkAccount::where(
            'agent_id',
            $user->agent->id
        )->sum(
                'current_float_balance'
            );

        return [

            'opening_cash' => $records->sum(
                'opening_cash_balance'
            ),

            'closing_cash' => $records->sum(
                'closing_cash_balance'
            ),

            'opening_float' => $records->sum(
                'opening_float_balance'
            ),

            'closing_float' => $records->sum(
                'closing_float_balance'
            ),

            'available_float' => $float,

            'expenses' => Expense::whereHas(
                'dailyRecord',
                function ($query) use ($user) {

                    $query->where(
                        'agent_id',
                        $user->agent->id
                    );

                }
            )->sum(
                    'amount'
                ),

            'records' => $records

        ];
    }
    private function assistantCashFloatReport($user, Request $request)
    {
        $assistant = $user->assistant;

        $records = DailyReconciliation::where(
            'agent_id',
            $assistant->assigned_agent_id
        );

        $this->applyDateFilter(
            $records,
            $request
        );

        $records = $records->get();

        $float = AgentNetworkAccount::where(
            'agent_id',
            $assistant->assigned_agent_id
        )->sum(
                'current_float_balance'
            );

        return [

            'opening_cash' => $records->sum(
                'opening_cash_balance'
            ),

            'closing_cash' => $records->sum(
                'closing_cash_balance'
            ),

            'opening_float' => $records->sum(
                'opening_float_balance'
            ),

            'closing_float' => $records->sum(
                'closing_float_balance'
            ),

            'available_float' => $float,

            'expenses' => Expense::where(
                'recorded_by',
                $user->id
            )->sum(
                    'amount'
                ),

            'records' => $records

        ];
    }
    private function adminCashFloatReport(Request $request)
    {
        $records = DailyReconciliation::query();

        $this->applyDateFilter(
            $records,
            $request
        );

        $records = $records->get();

        $float = AgentNetworkAccount::sum(
            'current_float_balance'
        );

        return [

            'opening_cash' => $records->sum(
                'opening_cash_balance'
            ),

            'closing_cash' => $records->sum(
                'closing_cash_balance'
            ),

            'opening_float' => $records->sum(
                'opening_float_balance'
            ),

            'closing_float' => $records->sum(
                'closing_float_balance'
            ),

            'available_float' => $float,

            'expenses' => Expense::sum(
                'amount'
            ),

            'records' => $records

        ];
    }

    public function expenseReport(Request $request)
    {
        $user = $request->user();

        switch ($user->role) {

            case 'agent':
                return $this->agentExpenseReport($request);

            case 'assistant':
                return $this->assistantExpenseReport($request);

            case 'admin':
                return $this->adminExpenseReport($request);
        }
    }



    private function agentExpenseReport($user, Request $request)
    {
        $expenses = Expense::with([
            'recorder',
            'approver',
            'dailyRecord'
        ])
            ->whereHas(
                'dailyRecord',
                function ($query) use ($user) {

                    $query->where(
                        'agent_id',
                        $user->agent->id
                    );

                }
            );

        $this->applyDateFilter(
            $expenses,
            $request,
            'expense_date'
        );

        $expenses = $expenses->get();

        return [

            'total_expenses' => $expenses->sum(
                'amount'
            ),

            'pending_amount' => $expenses
                ->where(
                    'status',
                    'pending'
                )
                ->sum(
                    'amount'
                ),

            'approved_amount' => $expenses
                ->where(
                    'status',
                    'approved'
                )
                ->sum(
                    'amount'
                ),

            'rejected_amount' => $expenses
                ->where(
                    'status',
                    'rejected'
                )
                ->sum(
                    'amount'
                ),

            'total_records' => $expenses->count(),

            'report' => $expenses

        ];
    }
    private function assistantExpenseReport($user, Request $request)
    {
        $expenses = Expense::with([
            'recorder',
            'approver',
            'dailyRecord'
        ])
            ->where(
                'recorded_by',
                $user->id
            );

        $this->applyDateFilter(
            $expenses,
            $request,
            'expense_date'
        );

        $expenses = $expenses->get();

        return [

            'total_expenses' => $expenses->sum(
                'amount'
            ),

            'pending_amount' => $expenses
                ->where(
                    'status',
                    'pending'
                )
                ->sum(
                    'amount'
                ),

            'approved_amount' => $expenses
                ->where(
                    'status',
                    'approved'
                )
                ->sum(
                    'amount'
                ),

            'rejected_amount' => $expenses
                ->where(
                    'status',
                    'rejected'
                )
                ->sum(
                    'amount'
                ),

            'total_records' => $expenses->count(),

            'report' => $expenses

        ];
    }

    private function adminExpenseReport(Request $request)
    {
        $expenses = Expense::with([
            'recorder',
            'approver',
            'dailyRecord'
        ]);

        $this->applyDateFilter(
            $expenses,
            $request,
            'expense_date'
        );

        $expenses = $expenses->get();

        return [

            'total_expenses' => $expenses->sum(
                'amount'
            ),

            'pending_amount' => $expenses
                ->where(
                    'status',
                    'pending'
                )
                ->sum(
                    'amount'
                ),

            'approved_amount' => $expenses
                ->where(
                    'status',
                    'approved'
                )
                ->sum(
                    'amount'
                ),

            'rejected_amount' => $expenses
                ->where(
                    'status',
                    'rejected'
                )
                ->sum(
                    'amount'
                ),

            'total_records' => $expenses->count(),

            'report' => $expenses

        ];
    }



    // Dashboard summary report
    public function dashboardSummary(Request $request)
    {
        $user = $request->user();

        $today = now()->toDateString();

        if ($user->role == 'admin') {

            return [

                'total_transactions' => Transaction::count(),

                'total_revenue' => Transaction::sum('amount'),

                'total_commission' => Transaction::sum('commission'),

                'total_vat' => Transaction::sum('vat'),

                'total_expenses' => Expense::sum('amount'),

                'today_transactions' => Transaction::whereDate(
                    'transaction_time',
                    $today
                )->count(),
            ];
        }

        if ($user->role == 'agent') {

            $networkIds = AgentNetworkAccount::where(
                'agent_id',
                $user->agent->id
            )->pluck('id');

            return [

                'total_transactions' => Transaction::whereIn(
                    'network_account_id',
                    $networkIds
                )->count(),

                'total_revenue' => Transaction::whereIn(
                    'network_account_id',
                    $networkIds
                )->sum('amount'),

                'total_commission' => Transaction::whereIn(
                    'network_account_id',
                    $networkIds
                )->sum('commission'),

                'total_vat' => Transaction::whereIn(
                    'network_account_id',
                    $networkIds
                )->sum('vat'),

                'total_expenses' => Expense::where(
                    'recorded_by',
                    $user->id
                )->sum('amount'),

                'today_transactions' => Transaction::whereIn(
                    'network_account_id',
                    $networkIds
                )
                    ->whereDate(
                        'transaction_time',
                        $today
                    )
                    ->count(),
            ];
        }

        $assistant = $user->assistant;

        $networkIds = AgentNetworkAccount::where(
            'agent_id',
            $assistant->assigned_agent_id
        )->pluck('id');

        return [

            'total_transactions' => Transaction::where(
                'performed_by',
                $user->id
            )->count(),

            'total_revenue' => Transaction::where(
                'performed_by',
                $user->id
            )->sum('amount'),

            'total_commission' => Transaction::where(
                'performed_by',
                $user->id
            )->sum('commission'),

            'total_vat' => Transaction::where(
                'performed_by',
                $user->id
            )->sum('vat'),

            'total_expenses' => Expense::where(
                'recorded_by',
                $user->id
            )->sum('amount'),

            'today_transactions' => Transaction::where(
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
                ->count(),
        ];
    }

    // Transaction report
    // public function transactionReport(Request $request)
    // {
    //     $user = $request->user();

    //     $query = Transaction::query();

    //     // Filter by role
    //     if ($user->role == 'agent') {

    //         $networkIds = AgentNetworkAccount::where(
    //             'agent_id',
    //             $user->agent->id
    //         )->pluck('id');

    //         $query->whereIn(
    //             'network_account_id',
    //             $networkIds
    //         );
    //     }

    //     if ($user->role == 'assistant') {

    //         $query->where(
    //             'performed_by',
    //             $user->id
    //         );
    //     }

    //     // Filter by date
    //     if ($request->filled('from_date')) {

    //         $query->whereDate(
    //             'transaction_time',
    //             '>=',
    //             $request->from_date
    //         );
    //     }

    //     if ($request->filled('to_date')) {

    //         $query->whereDate(
    //             'transaction_time',
    //             '<=',
    //             $request->to_date
    //         );
    //     }

    //     // Filter by network
    //     if ($request->filled('network_account_id')) {

    //         $query->where(
    //             'network_account_id',
    //             $request->network_account_id
    //         );
    //     }

    //     // Filter by user
    //     if ($request->filled('performed_by')) {

    //         $query->where(
    //             'performed_by',
    //             $request->performed_by
    //         );
    //     }

    //     return [

    //         'summary' => [

    //             'total_transactions' => $query->count(),

    //             'total_amount' => $query->sum('amount'),

    //             'total_commission' => $query->sum('commission'),

    //             'total_vat' => $query->sum('vat'),
    //         ],

    //         'transactions' => $query
    //             ->with([
    //                 'networkAccount.network',
    //                 'performer'
    //             ])
    //             ->latest('transaction_time')
    //             ->get(),
    //     ];
    // }
    // Commission report
    // public function commissionReport(Request $request)
    // {
    //     $user = $request->user();

    //     $query = Transaction::query();

    //     // Filter by role
    //     if ($user->role == 'agent') {

    //         $networkIds = AgentNetworkAccount::where(
    //             'agent_id',
    //             $user->agent->id
    //         )->pluck('id');

    //         $query->whereIn(
    //             'network_account_id',
    //             $networkIds
    //         );
    //     }

    //     if ($user->role == 'assistant') {

    //         $query->where(
    //             'performed_by',
    //             $user->id
    //         );
    //     }

    //     // Filter by date
    //     if ($request->filled('from_date')) {

    //         $query->whereDate(
    //             'transaction_time',
    //             '>=',
    //             $request->from_date
    //         );
    //     }

    //     if ($request->filled('to_date')) {

    //         $query->whereDate(
    //             'transaction_time',
    //             '<=',
    //             $request->to_date
    //         );
    //     }

    //     // Filter by network
    //     if ($request->filled('network_account_id')) {

    //         $query->where(
    //             'network_account_id',
    //             $request->network_account_id
    //         );
    //     }

    //     // Filter by user
    //     if ($request->filled('performed_by')) {

    //         $query->where(
    //             'performed_by',
    //             $request->performed_by
    //         );
    //     }

    //     return [

    //         'summary' => [

    //             'total_commission' => $query->sum('commission'),

    //             'total_transactions' => $query->count(),

    //             'average_commission' => $query->count() > 0
    //                 ? round(
    //                     $query->sum('commission') /
    //                     $query->count(),
    //                     2
    //                 )
    //                 : 0,
    //         ],

    //         'commissions' => $query
    //             ->with([
    //                 'networkAccount.network',
    //                 'performer'
    //             ])
    //             ->latest('transaction_time')
    //             ->get([
    //                 'id',
    //                 'transaction_reference',
    //                 'transaction_type',
    //                 'amount',
    //                 'commission',
    //                 'transaction_time',
    //                 'network_account_id',
    //                 'performed_by'
    //             ]),
    //     ];
    // }
    // VAT report
//     public function vatReport(Request $request)
//     {
//         $user = $request->user();

//         $query = Transaction::query();

//         // Filter by role
//         if ($user->role == 'agent') {

//             $networkIds = AgentNetworkAccount::where(
//                 'agent_id',
//                 $user->agent->id
//             )->pluck('id');

//             $query->whereIn(
//                 'network_account_id',
//                 $networkIds
//             );
//         }

//         if ($user->role == 'assistant') {

//             $query->where(
//                 'performed_by',
//                 $user->id
//             );
//         }

//         // Filter by date
//         if ($request->filled('from_date')) {

//             $query->whereDate(
//                 'transaction_time',
//                 '>=',
//                 $request->from_date
//             );
//         }

//         if ($request->filled('to_date')) {

//             $query->whereDate(
//                 'transaction_time',
//                 '<=',
//                 $request->to_date
//             );
//         }

//         // Filter by network
//         if ($request->filled('network_account_id')) {

//             $query->where(
//                 'network_account_id',
//                 $request->network_account_id
//             );
//         }

//         // Filter by user
//         if ($request->filled('performed_by')) {

//             $query->where(
//                 'performed_by',
//                 $request->performed_by
//             );
//         }

//         return [

//             'summary' => [

//                 'total_vat' => $query->sum('vat'),

//                 'total_transactions' => $query->count(),

//                 'average_vat' => $query->count() > 0
//                     ? round(
//                         $query->sum('vat') /
//                         $query->count(),
//                         2
//                     )
//                     : 0,
//             ],

//             'vat_records' => $query
//                 ->with([
//                     'networkAccount.network',
//                     'performer'
//                 ])
//                 ->latest('transaction_time')
//                 ->get([
//                     'id',
//                     'transaction_reference',
//                     'transaction_type',
//                     'amount',
//                     'commission',
//                     'vat',
//                     'transaction_time',
//                     'network_account_id',
//                     'performed_by'
//                 ]),
//         ];
//     }


//     // Cash and float report
//     // public function cashFloatReport(Request $request)
//     // {
//     //     $user = $request->user();

//     //     // Agent
//     //     if ($user->role == 'agent') {

//     //         $agentId = $user->agent->id;
//     //     }

//     //     // Assistant
//     //     elseif ($user->role == 'assistant') {

//     //         $agentId = $user->assistant->assigned_agent_id;
//     //     }

//     //     // Admin
//     //     else {

//     //         $agentId = $request->agent_id;
//     //     }

//     //     $networkAccounts = AgentNetworkAccount::with('network')
//     //         ->when(
//     //             $agentId,
//     //             fn($q) =>
//     //             $q->where('agent_id', $agentId)
//     //         )
//     //         ->get();

//     //     $totalFloat = $networkAccounts->sum(
//     //         'current_float_balance'
//     //     );

//     //     $latestReconciliation = DailyReconciliation::when(
//     //         $agentId,
//     //         fn($q) =>
//     //         $q->where('agent_id', $agentId)
//     //     )
//     //         ->latest('reconciliation_date')
//     //         ->first();

//     //     $cashBalance = $latestReconciliation?->closing_cash_balance ?? 0;

//     //     return [

//     //         'summary' => [

//     //             'cash_balance' => $cashBalance,

//     //             'float_balance' => $totalFloat,

//     //             'total_capital' => $cashBalance + $totalFloat,
//     //         ],

//     //         'networks' => $networkAccounts->map(function ($account) {

//     //             return [

//     //                 'network' => optional(
//     //                     $account->network
//     //                 )->network_name,

//     //                 'agent_code' => $account->agent_code,

//     //                 'phone' => $account->registered_phone,

//     //                 'float_balance' => $account->current_float_balance,
//     //             ];
//     //         }),
//     //     ];
//     // }
//     // Expense report
// //     public function expenseReport(Request $request)
//     {
//         $user = $request->user();

//         // Agent
//         if ($user->role == 'agent') {

//             $agentId = $user->agent->id;
//         }

//         // Assistant
//         elseif ($user->role == 'assistant') {

//             $agentId = $user->assistant->assigned_agent_id;
//         }

//         // Admin
//         else {

//             $agentId = $request->agent_id;
//         }

//         $query = Expense::query();

//         // Filter by agent kupitia daily reconciliation
//         if ($agentId) {

//             $query->whereHas(
//                 'dailyRecord',
//                 function ($q) use ($agentId) {

//                     $q->where(
//                         'agent_id',
//                         $agentId
//                     );
//                 }
//             );
//         }

//         // Filter by date
//         if ($request->filled('start_date')) {

//             $query->whereDate(
//                 'expense_date',
//                 '>=',
//                 $request->start_date
//             );
//         }

//         if ($request->filled('end_date')) {

//             $query->whereDate(
//                 'expense_date',
//                 '<=',
//                 $request->end_date
//             );
//         }

//         // Filter by status
//         if ($request->filled('status')) {

//             $query->where(
//                 'status',
//                 $request->status
//             );
//         }

//         $expenses = $query
//             ->with([
//                 'recorder',
//                 'approver'
//             ])
//             ->latest('expense_date')
//             ->get();

//         return [

//             'summary' => [

//                 'total_expenses' => $expenses->count(),

//                 'total_amount' => $expenses->sum('amount'),

//                 'pending' => $expenses
//                     ->where('status', 'pending')
//                     ->count(),

//                 'approved' => $expenses
//                     ->where('status', 'approved')
//                     ->count(),

//                 'rejected' => $expenses
//                     ->where('status', 'rejected')
//                     ->count(),
//             ],

//             'expenses' => $expenses->map(function ($expense) {

//                 return [

//                     'id' => $expense->id,

//                     'expense_type' => $expense->expense_type,

//                     'amount' => $expense->amount,

//                     'description' => $expense->description,

//                     'status' => $expense->status,

//                     'expense_date' => $expense->expense_date,

//                     'recorded_by' => optional(
//                         $expense->recorder
//                     )->fullname,

//                     'approved_by' => optional(
//                         $expense->approver
//                     )->fullname,
//                 ];
//             }),
//         ];
//     }

// 
}
