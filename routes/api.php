<?php

use App\Http\Controllers\API\AgentController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\NetworkAccountController;
use App\Http\Controllers\API\AssistantController;
use App\Http\Controllers\API\TransactionController;
use App\Http\Controllers\API\DailyReconciliationController;
use App\Http\Controllers\API\ExpenseController;

// register user --agent itself
Route::post('/register-agent', [UserController::class, 'registerAgent']);
// login 
Route::post('/login', [UserController::class, 'login']);

// protected routes
Route::middleware('auth:sanctum')->group(function () {
    // get agent profile for veryfication purpose
    Route::get('/agent-profile',[AgentController::class, 'profile']  );
    
    // add agent network account
    Route::post('/store-network-account', [NetworkAccountController::class, 'store']);

    // query agent network accounts
    Route::get('/networks', [NetworkAccountController::class, 'index']);

    // agent add assistant(add assistant)
    Route::post('/add-assistant', [AssistantController::class, 'agentAddAssistant']);

    // get assistant his agent accounts
    Route::get('/assistants', [AgentController::class, 'getAssistantSpecificByAgent']);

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


});