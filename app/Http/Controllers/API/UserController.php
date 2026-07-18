<?php

namespace App\Http\Controllers\API;

use App\Models\User;
use App\Models\Agent;
use App\Models\Assistant;
use App\Models\AgentNetworkAccount;
use App\Models\DailyReconciliation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Controller;
use App\Services\AuditLogService;

class UserController extends Controller
{
    // Register user-- Agent
    public function registerAgent(Request $request)
    {
        // Validation-- not mandatory -done to the flutter part
        $request->validate([
            'fullname' => 'required|string|max:255',
            'username' => 'required|string|unique:users,username',
            'phone' => 'required|string|unique:users,phone',
            'email' => 'nullable|email|unique:users,email',
            'password' => 'required|min:6',

            // // AGENT FIELDS

            'business_location' => 'required|string',
            'business_name' => 'required|string',
            'national_id' => 'required|string',
            'business_license' => 'nullable|string',
            'tin_number' => 'nullable|string',

        ]);

        // CREATE USER
        $user = User::create([
            'fullname' => $request->fullname,
            'username' => $request->username,
            'phone' => $request->phone,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'agent',
            'status' => true,
        ]);

        // CREATE AGENT
        $agent = Agent::create([
            'user_id' => $user->id,
            'business_name' => $request->business_name,
            'business_location' => $request->business_location,
            'national_id' => $request->national_id,
            'business_license' => $request->business_license,
            'tin_number' => $request->tin_number,
        ]);


        // auditlog
        AuditLogService::log(
            $user->id,
            'REGISTER',
            'Authentication',
            'New agent account created successfully',
            $request
        );


        // CREATE TOKEN--enable for login and other remembering
        $token = $user->createToken('auth_token')->plainTextToken;

        // RESPONSE
        return response()->json([
            'message' => 'Agent registered successfully',
            'token' => $token,
            'user' => $user
        ], 201);
    }

    // login
    public function login(Request $request)
    {
        $username = trim($request->username);

        $user = User::where('username', $username)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Username not found'
            ], 401);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Wrong password'
            ], 401);
        }

        AuditLogService::log(
            $user->id,
            'LOGIN',
            'Authentication',
            $user->role . ' logged into the system',
            $request
        );

        $user->tokens()->delete();

        $token = $user->createToken('auth_token')->plainTextToken;

        // determine business owner
        $agentId = null;

        if ($user->role === 'agent' && $user->agent) {
            $agentId = $user->agent->id;
        }

        if ($user->role === 'assistant' && $user->assistant) {
            $agentId = $user->assistant->assigned_agent_id;
        }

        // check if agent has network accounts
        $hasAgentAccounts = false;

        if ($agentId) {
            $hasAgentAccounts = AgentNetworkAccount::where(
                'agent_id',
                $agentId
            )->exists();
        }

        // last business record
        $lastRecord = DailyReconciliation::where(
            'agent_id',
            $agentId
        )
            ->latest('reconciliation_date')
            ->first();

        /*
         |-------------------------------------------------------
         | first login after creating accounts
         |-------------------------------------------------------
         */
        if (!$lastRecord) {

            if ($hasAgentAccounts) {

                return response()->json([
                    'message' => 'Open day required',
                    'token' => $token,
                    'user' => $user,
                    'next_step' => 'open_day'
                ], 200);
            }

            return response()->json([
                'message' => 'Login success',
                'token' => $token,
                'user' => $user,
                'next_step' => 'dashboard'
            ], 200);
        }

        /*
         |-------------------------------------------------------
         | yesterday was left open
         | user must finish closing it first
         |-------------------------------------------------------
         */
        if (
            $lastRecord->type_status == 'open' &&
            $lastRecord->reconciliation_date != today()->toDateString()
        ) {

            return response()->json([
                'message' => 'Previous day must be closed first',
                'token' => $token,
                'user' => $user,
                'next_step' => 'close_day'
            ], 200);
        }

        /*
         |-------------------------------------------------------
         | check today's record
         |-------------------------------------------------------
         */
        $todayRecord = DailyReconciliation::where(
            'agent_id',
            $agentId
        )
            ->whereDate(
                'reconciliation_date',
                today()
            )
            ->first();

        /*
         |-------------------------------------------------------
         | day already opened today
         |-------------------------------------------------------
         */
        if ($todayRecord) {

            return response()->json([
                'message' => 'Login success',
                'token' => $token,
                'user' => $user,
                'next_step' => 'dashboard'
            ], 200);
        }

        /*
         |-------------------------------------------------------
         | yesterday closed successfully
         | open a new business day
         |-------------------------------------------------------
         */
        if ($hasAgentAccounts) {

            return response()->json([
                'message' => 'Open day required',
                'token' => $token,
                'user' => $user,
                'next_step' => 'open_day'
            ], 200);
        }

        return response()->json([
            'message' => 'Login success',
            'token' => $token,
            'user' => $user,
            'next_step' => 'dashboard'
        ], 200);
    }


    // private function checkOpenDay($userId)\

}