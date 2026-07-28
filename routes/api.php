<?php

use App\Http\Controllers\API\AgentController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\NetworkAccountController;
use App\Http\Controllers\API\AssistantController;
use App\Http\Controllers\API\TransactionController;
use App\Http\Controllers\API\DailyReconciliationController;
use App\Http\Controllers\API\ExpenseController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\AuditLogController;
use App\Http\Controllers\API\DashboardController;
use App\Http\Controllers\API\ReportController;

// register user --agent itself
Route::post('/register-agent', [UserController::class, 'registerAgent']);
// login 
Route::post('/login', [UserController::class, 'login']);

// protected routes
Route::middleware('auth:sanctum')->group(function () {
    // get agent profile for veryfication purpose
    Route::get('/agent-profile', [AgentController::class, 'profile']);

    // add agent network account
    Route::post('/store-network-account', [NetworkAccountController::class, 'store']);

    // query agent network accounts
    Route::get('/networks', [NetworkAccountController::class, 'index']);

    // agent add assistant(add assistant)
    Route::post('/add-assistant', [AssistantController::class, 'agentAddAssistant']);

    // get assistant his agent accounts
    Route::get('/assistants', [AgentController::class, 'getAssistantSpecificByAgent']);

    // assistant activated or deactivated by agent
    Route::patch(
        '/assistant/{id}/status',
        [AssistantController::class, 'changeAssistantStatus']
    );

    // update assistant profile by agent
    Route::put(
        '/assistant/{id}',
        [AssistantController::class, 'updateAssistant']
    );


    // change password for agent or assistant
    Route::post('/change-password', [UserController::class, 'changePassword']);

    // assistant get his agent accounts
    Route::get('/get-agentsAssistant-accounts', [AssistantController::class, 'getAgentAccounts']);

    // save transaction history by assistant or agent after every transaction to a specific endpoint--network eg vodacom, airtel ect
    Route::post('/save-transaction-history', [TransactionController::class, 'saveHistory']);


    // open day
    Route::post('/open-day', [DailyReconciliationController::class, 'openDay']);

    // close day
    // Daily Reconciliation

    Route::post(
        '/close-day',
        [DailyReconciliationController::class, 'closeDay']
    );

    Route::get(
        '/pending-close-days',
        [DailyReconciliationController::class, 'pendingCloseDays']
    );

    Route::post(
        '/approve-close-day/{id}',
        [DailyReconciliationController::class, 'approveCloseDay']
    );

    Route::post(
        '/reject-close-day/{id}',
        [DailyReconciliationController::class, 'rejectCloseDay']
    );


    // Daily Reconciliation (chini ya Route::post('/reject-close-day/{id}', ...)):

    Route::get(
        '/reconciliation-history',
        [DailyReconciliationController::class, 'reconciliationHistory']
    );




    // expenses part functions rotes
    Route::post(
        '/add-expense',
        [ExpenseController::class, 'addExpense']
    );

    Route::get(
        '/get-expenses',
        [ExpenseController::class, 'getExpenses']
    );

    Route::post(
        '/approve-expense/{id}',
        [ExpenseController::class, 'approveExpense']
    );

    Route::post(
        '/reject-expense/{id}',
        [ExpenseController::class, 'rejectExpense']
    );

    // transaction details to a specific network account for report, reverse
    Route::get(
        '/network-transactions/{networkAccountId}',
        [TransactionController::class, 'getNetworkTransactions']
    );

    Route::post(
        '/reverse-transaction-history',
        [TransactionController::class, 'reverseTransactionHistory']
    );



    // Notifications

    Route::get(
        '/notifications',
        [NotificationController::class, 'index']
    );

    Route::get(
        '/notifications/unread-count',
        [NotificationController::class, 'unreadCount']
    );

    Route::post(
        '/notifications/{id}/read',
        [NotificationController::class, 'markAsRead']
    );

    Route::post(
        '/notifications/read-all',
        [NotificationController::class, 'markAllAsRead']
    );

    Route::delete(
        '/notifications/{id}',
        [NotificationController::class, 'destroy']
    );

    // auditlog 
    Route::get('/audit-logs', [AuditLogController::class, 'indexAudit']);

    Route::get('/audit-logs/{id}', [AuditLogController::class, 'showAudit']);

    Route::delete('/audit-logs/{id}', [AuditLogController::class, 'destroyAudit']);

    Route::delete('/audit-logs', [AuditLogController::class, 'clearAuditLogs']);


    // summary to dashboard --agent, assisant and admin
    Route::get(
        '/dashboard/summary',
        [DashboardController::class, 'index']
    );



    // Reporting Module

    Route::get(
        '/reports/dashboard-summary',
        [ReportController::class, 'dashboardSummary']
    );

    Route::get(
        '/reports/transactions',
        [ReportController::class, 'transactionReport']
    );

    Route::get(
        '/reports/commissions',
        [ReportController::class, 'commissionReport']
    );

    Route::get(
        '/reports/vat',
        [ReportController::class, 'vatReport']
    );

    Route::get(
        '/reports/cash-float',
        [ReportController::class, 'cashFloatReport']
    );

    Route::get(
        '/reports/expenses',
        [ReportController::class, 'expenseReport']
    );
    // -----------------------------------------------------------------------
    // 2) ONGEZA route hii ndani ya routes/api.php, ndani ya group ile ile ya
    //    "Reporting Module" (chini ya Route::get('/reports/expenses', ...)):

    Route::get(
        '/reports/business-summary',
        [ReportController::class, 'businessSummaryReport']
    );

});

// customer withdrawal request
Route::post(
    '/save-customer-withdrawal-history',
    [TransactionController::class, 'saveCustomerWithdrawalHistory']
);


// requesting password reset otp
// -- Zisizohitaji login (forgot password flow) --
Route::post('/forgot-password/request-otp', [UserController::class, 'requestPasswordResetOtp']);
Route::post('/forgot-password/reset', [UserController::class, 'resetPasswordWithOtp']);