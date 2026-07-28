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
    private function applyDateFilter($query, Request $request, string $column = 'transaction_time')
    {
        if ($request->filled('start_date')) {
            $query->whereDate($column, '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate($column, '<=', $request->end_date);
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


    // Agent dashboard summary
    // private function agentDashboardSummary($user, Request $request)
    // {
    //     $agent = $user->agent;

    //     $networkIds = AgentNetworkAccount::where(
    //         'agent_id',
    //         $agent->id
    //     )->pluck('id');

    //     $transactions = Transaction::whereIn(
    //         'network_account_id',
    //         $networkIds
    //     );

    //     $this->applyDateFilter(
    //         $transactions,
    //         $request
    //     );

    //     $this->applyNetworkFilter(
    //         $transactions,
    //         $request
    //     );

    //     $this->applyUserFilter(
    //         $transactions,
    //         $request
    //     );
    //     $transactionCount = (clone $transactions)->count();

    //     $totalRevenue = (clone $transactions)
    //         ->sum('amount');

    //     $totalCommission = (clone $transactions)
    //         ->sum('commission');

    //     $totalVat = (clone $transactions)
    //         ->sum('vat');
    //     $expenses = Expense::query();

    //     if ($request->filled('start_date')) {

    //         $expenses->whereDate(
    //             'expense_date',
    //             '>=',
    //             $request->start_date
    //         );
    //     }

    //     if ($request->filled('end_date')) {

    //         $expenses->whereDate(
    //             'expense_date',
    //             '<=',
    //             $request->end_date
    //         );
    //     }

    //     if ($request->filled('user_id')) {

    //         $expenses->where(
    //             'recorded_by',
    //             $request->user_id
    //         );
    //     }

    //     $totalExpenses = $expenses->sum('amount');
    //     $totalFloat = AgentNetworkAccount::where(
    //         'agent_id',
    //         $agent->id
    //     )->sum('current_float_balance');

    //     $latestReconciliation = DailyReconciliation::where(
    //         'agent_id',
    //         $agent->id
    //     )
    //         ->latest()
    //         ->first();

    //     $cashBalance = $latestReconciliation?->closing_cash_balance ?? 0;
    //     return [

    //         'summary' => [

    //             'transactions' => $transactionCount,

    //             'revenue' => $totalRevenue,

    //             'commission' => $totalCommission,

    //             'vat' => $totalVat,

    //             'expenses' => $totalExpenses,

    //             'cash_balance' => $cashBalance,

    //             'float_balance' => $totalFloat,
    //         ]
    //     ];
    // }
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
                return $this->agentVatReport($user, $request);

            case 'assistant':
                return $this->assistantVatReport($user, $request);

            case 'admin':
                return $this->adminVatReport($user, $request);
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
    private function adminVatReport($user, Request $request)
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
                return $this->agentCashFloatReport($user, $request);

            case 'assistant':
                return $this->assistantCashFloatReport($user, $request);

            case 'admin':
                return $this->adminCashFloatReport($user, $request);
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
    private function adminCashFloatReport($user, Request $request)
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
                return $this->agentExpenseReport($user, $request);

            case 'assistant':
                return $this->assistantExpenseReport($user, $request);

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
// BADILISHA method nzima ya dashboardSummary() ndani ya
// App\Services\ReportService na hii - imesahihishwa kabisa ili
// 'total_revenue' iwe SAWA na jinsi DashboardController.php
// (uliyonipa) inavyofafanua "revenue": commission + vat, KAMWE si
// Transaction::sum('amount') (hiyo ni jumla ya fedha za wateja
// zinazopita, si mapato ya biashara yako).

    public function dashboardSummary(Request $request)
    {
        $user = $request->user();

        $today = now()->toDateString();

        if ($user->role == 'admin') {

            $totalCommission = Transaction::sum('commission');
            $totalVat = Transaction::sum('vat');

            return [
                'total_transactions' => Transaction::count(),

                // FIX: revenue = commission + vat, si sum('amount')
                'total_revenue' => $totalCommission + $totalVat,

                'total_commission' => $totalCommission,
                'total_vat' => $totalVat,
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

            $totalCommission = Transaction::whereIn(
                'network_account_id',
                $networkIds
            )->sum('commission');

            $totalVat = Transaction::whereIn(
                'network_account_id',
                $networkIds
            )->sum('vat');

            return [
                'total_transactions' => Transaction::whereIn(
                    'network_account_id',
                    $networkIds
                )->count(),

                // FIX: revenue = commission + vat, si sum('amount')
                'total_revenue' => $totalCommission + $totalVat,

                'total_commission' => $totalCommission,
                'total_vat' => $totalVat,

                'total_expenses' => Expense::where(
                    'recorded_by',
                    $user->id
                )->sum('amount'),

                'today_transactions' => Transaction::whereIn(
                    'network_account_id',
                    $networkIds
                )
                    ->whereDate('transaction_time', $today)
                    ->count(),
            ];
        }

        // Assistant
        $assistant = $user->assistant;

        $networkIds = AgentNetworkAccount::where(
            'agent_id',
            $assistant->assigned_agent_id
        )->pluck('id');

        $totalCommission = Transaction::where(
            'performed_by',
            $user->id
        )->sum('commission');

        $totalVat = Transaction::where(
            'performed_by',
            $user->id
        )->sum('vat');

        return [
            'total_transactions' => Transaction::where(
                'performed_by',
                $user->id
            )->count(),

            // FIX: revenue = commission + vat, si sum('amount')
            'total_revenue' => $totalCommission + $totalVat,

            'total_commission' => $totalCommission,
            'total_vat' => $totalVat,

            'total_expenses' => Expense::where(
                'recorded_by',
                $user->id
            )->sum('amount'),

            'today_transactions' => Transaction::where(
                'performed_by',
                $user->id
            )
                ->whereIn('network_account_id', $networkIds)
                ->whereDate('transaction_time', $today)
                ->count(),
        ];
    }



    // ONGEZA methods hizi ndani ya App\Services\ReportService (class iliyopo
    // tayari). Haziondoi chochote kilichopo - ni addition tu.

    // Business Summary Report - inasaidia period=daily|weekly|monthly
    public function businessSummaryReport(Request $request)
    {
        $user = $this->getUser();

        $period = $request->input('period', 'daily'); // daily|weekly|monthly
        $date = $request->filled('date')
            ? Carbon::parse($request->input('date'))
            : now();

        [$startDate, $endDate] = $this->resolvePeriodRange($period, $date);

        if ($user->role == 'agent') {
            return $this->agentBusinessSummary($user, $startDate, $endDate, $period);
        }

        if ($user->role == 'assistant') {
            return $this->assistantBusinessSummary($user, $startDate, $endDate, $period);
        }

        if ($user->role == 'admin') {
            return $this->adminBusinessSummary($startDate, $endDate, $period);
        }

        return ['message' => 'Unauthorized user.'];
    }

    // Inabadilisha 'daily'/'weekly'/'monthly' kuwa [$start, $end] Carbon dates
    private function resolvePeriodRange(string $period, Carbon $date): array
    {
        switch ($period) {
            case 'weekly':
                return [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()];

            case 'monthly':
                return [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()];

            case 'daily':
            default:
                return [$date->copy()->startOfDay(), $date->copy()->endOfDay()];
        }
    }

    private function agentBusinessSummary($user, $startDate, $endDate, $period)
    {
        $agent = $user->agent;

        $networkIds = AgentNetworkAccount::where('agent_id', $agent->id)->pluck('id');

        $transactions = Transaction::whereIn('network_account_id', $networkIds)
            ->whereBetween('transaction_time', [$startDate, $endDate]);

        $totalTransactions = (clone $transactions)->count();
        $totalAmount = (clone $transactions)->sum('amount');
        $totalCommission = (clone $transactions)->sum('commission');
        $totalVat = (clone $transactions)->sum('vat');

        $totalExpenses = Expense::whereHas('dailyRecord', function ($q) use ($agent) {
            $q->where('agent_id', $agent->id);
        })
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $totalProfit = $totalCommission - $totalExpenses;

        // Cash/Float ni hali ya SASA (live), si ya kipindi
        $latestReconciliation = DailyReconciliation::where('agent_id', $agent->id)
            ->latest('reconciliation_date')
            ->first();

        $currentCash = $latestReconciliation?->closing_cash_balance
            ?? $latestReconciliation?->opening_cash_balance
            ?? 0;

        $currentFloat = AgentNetworkAccount::where('agent_id', $agent->id)
            ->sum('current_float_balance');

        $totalCapital = $currentFloat + $currentCash + $totalProfit;

        return [
            'period' => $period,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'total_transactions' => $totalTransactions,
            'total_amount' => $totalAmount,
            'total_commission' => $totalCommission,
            'total_vat' => $totalVat,
            'total_expenses' => $totalExpenses,
            'total_profit' => $totalProfit,
            'current_cash' => $currentCash,
            'current_float' => $currentFloat,
            'total_capital' => $totalCapital,
        ];
    }

    private function assistantBusinessSummary($user, $startDate, $endDate, $period)
    {
        $assistant = $user->assistant;
        $agentId = $assistant->assigned_agent_id;

        $networkIds = AgentNetworkAccount::where('agent_id', $agentId)->pluck('id');

        $transactions = Transaction::where('performed_by', $user->id)
            ->whereIn('network_account_id', $networkIds)
            ->whereBetween('transaction_time', [$startDate, $endDate]);

        $totalTransactions = (clone $transactions)->count();
        $totalAmount = (clone $transactions)->sum('amount');
        $totalCommission = (clone $transactions)->sum('commission');
        $totalVat = (clone $transactions)->sum('vat');

        $totalExpenses = Expense::where('recorded_by', $user->id)
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $totalProfit = $totalCommission - $totalExpenses;

        $latestReconciliation = DailyReconciliation::where('agent_id', $agentId)
            ->latest('reconciliation_date')
            ->first();

        $currentCash = $latestReconciliation?->closing_cash_balance
            ?? $latestReconciliation?->opening_cash_balance
            ?? 0;

        $currentFloat = AgentNetworkAccount::where('agent_id', $agentId)
            ->sum('current_float_balance');

        $totalCapital = $currentFloat + $currentCash + $totalProfit;

        return [
            'period' => $period,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'total_transactions' => $totalTransactions,
            'total_amount' => $totalAmount,
            'total_commission' => $totalCommission,
            'total_vat' => $totalVat,
            'total_expenses' => $totalExpenses,
            'total_profit' => $totalProfit,
            'current_cash' => $currentCash,
            'current_float' => $currentFloat,
            'total_capital' => $totalCapital,
        ];
    }

    private function adminBusinessSummary($startDate, $endDate, $period)
    {
        $transactions = Transaction::whereBetween('transaction_time', [$startDate, $endDate]);

        $totalTransactions = (clone $transactions)->count();
        $totalAmount = (clone $transactions)->sum('amount');
        $totalCommission = (clone $transactions)->sum('commission');
        $totalVat = (clone $transactions)->sum('vat');

        $totalExpenses = Expense::whereBetween(
            'expense_date',
            [$startDate->toDateString(), $endDate->toDateString()]
        )->sum('amount');

        $totalProfit = $totalCommission - $totalExpenses;

        // Kwa admin, cash ni jumla ya closing_cash_balance za reconciliation
        // za mwisho za kila agent (si ya agent mmoja)
        $currentCash = DailyReconciliation::whereIn('id', function ($query) {
            $query->selectRaw('MAX(id)')
                ->from('daily_reconciliations')
                ->groupBy('agent_id');
        })->get()->sum(function ($r) {
            return $r->closing_cash_balance ?? $r->opening_cash_balance ?? 0;
        });

        $currentFloat = AgentNetworkAccount::sum('current_float_balance');

        $totalCapital = $currentFloat + $currentCash + $totalProfit;

        return [
            'period' => $period,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'total_transactions' => $totalTransactions,
            'total_amount' => $totalAmount,
            'total_commission' => $totalCommission,
            'total_vat' => $totalVat,
            'total_expenses' => $totalExpenses,
            'total_profit' => $totalProfit,
            'current_cash' => $currentCash,
            'current_float' => $currentFloat,
            'total_capital' => $totalCapital,
        ];
    }


}
