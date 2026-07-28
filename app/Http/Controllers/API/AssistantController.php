<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Agent;
use App\Models\Assistant;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\AgentNetworkAccount;
use App\Services\AuditLogService;

class AssistantController extends Controller
{
    //

    public function agentAddAssistant(Request $request)
    {
        $request->validate([
            'fullname' => 'required|string|max:255',
            'username' => 'required|string|unique:users,username',
            'phone' => 'required|string|unique:users,phone',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
        ]);

        // current logged user
        $user = auth()->user();

        // get agent profile
        $agent = Agent::where('user_id', $user->id)->first();
        if (!$agent) {
            return response()->json([
                'status' => false,
                'message' => 'Your current inactive, you cannot add assistant'
            ]);

        }
        // create user for assistant
        $assistantuser = User::create([
            'fullname' => $request->fullname,
            'username' => $request->username,
            'phone' => $request->phone,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'assistant',
            'status' => true
        ]);

        if (!$assistantuser) {
            return response()->json([
                'status' => false,
                'message' => 'Assistant creation failed'
            ]);
        }

        // save to assistant profile
        $agentAssistant = Assistant::create([
            'user_id' => $assistantuser->id,
            'assigned_agent_id' => $agent->id,
            'is_active' => true
        ]);

        // auditlogs
        AuditLogService::log(
            auth()->id(),
            'CREATE',
            'Assistant',
            'Added new assistant: ' . $assistantuser->fullname .
            ' (' . $assistantuser->username . ')',
            $request
        );

        return response()->json([
            'status' => true,
            'message' => 'Assistant created sucessfully',
            'data' => $agentAssistant
        ]);


    }


    public function getAgentAccounts()
    {
        $user = auth()->user();

        // pata assistant aliyelogin
        $assistant = Assistant::where('user_id', $user->id)->first();

        if (!$assistant) {
            return response()->json([
                'success' => false,
                'message' => 'Assistant profile not found'
            ], 404);
        }

        // pata network accounts za agent wake
        $accounts = AgentNetworkAccount::join(
            'networks',
            'agent_network_accounts.network_id',
            '=',
            'networks.id'
        )->where('agent_network_accounts.agent_id', $assistant->assigned_agent_id)
            ->select(
                'agent_network_accounts.id',
                'agent_network_accounts.agent_code',
                'agent_network_accounts.network_account_name',
                'agent_network_accounts.registered_phone',
                'agent_network_accounts.current_float_balance',
                'networks.network_name',
                'networks.service_brand'
            )
            ->latest('agent_network_accounts.id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $accounts
        ]);
    }

    // Activate or deactivate assistant
    public function changeAssistantStatus($id, Request $request)
    {
        $request->validate([
            'status' => 'required|boolean'
        ]);

        $assistantUser = User::find($id);

        if (!$assistantUser) {
            return response()->json([
                'status' => false,
                'message' => 'Assistant not found'
            ], 404);
        }

        if ($assistantUser->role != 'assistant') {
            return response()->json([
                'status' => false,
                'message' => 'Invalid user'
            ], 400);
        }

        $assistant = Assistant::where(
            'user_id',
            $assistantUser->id
        )->first();

        if (!$assistant) {
            return response()->json([
                'status' => false,
                'message' => 'Assistant profile not found'
            ], 404);
        }

        // Update user table
        $assistantUser->status = $request->status;
        $assistantUser->save();

        // Update assistant table
        $assistant->is_active = $request->status;
        $assistant->save();

        AuditLogService::log(
            auth()->id(),
            'UPDATE',
            'Assistant',
            $request->status
            ? 'Activated assistant: ' . $assistantUser->fullname
            : 'Deactivated assistant: ' . $assistantUser->fullname,
            $request
        );

        return response()->json([
            'status' => true,
            'message' => $request->status
                ? 'Assistant activated successfully.'
                : 'Assistant deactivated successfully.'
        ]);
    }
    // Update assistant
    public function updateAssistant(Request $request, $id)
    {
        $assistantUser = User::find($id);

        if (!$assistantUser) {
            return response()->json([
                'status' => false,
                'message' => 'Assistant not found'
            ], 404);
        }

        if ($assistantUser->role != 'assistant') {
            return response()->json([
                'status' => false,
                'message' => 'Invalid user'
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'fullname' => 'required|string|max:255',
            'username' => 'required|string|unique:users,username,' . $assistantUser->id,
            'phone' => 'required|string|unique:users,phone,' . $assistantUser->id,
            'email' => 'required|email|unique:users,email,' . $assistantUser->id,
            'password' => 'nullable|min:6'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        $assistantUser->fullname = $request->fullname;
        $assistantUser->username = $request->username;
        $assistantUser->phone = $request->phone;
        $assistantUser->email = $request->email;

        if ($request->filled('password')) {
            $assistantUser->password = Hash::make($request->password);
        }

        $assistantUser->save();

        AuditLogService::log(
            auth()->id(),
            'UPDATE',
            'Assistant',
            'Updated assistant: ' . $assistantUser->fullname,
            $request
        );

        return response()->json([
            'status' => true,
            'message' => 'Assistant updated successfully.',
            'data' => $assistantUser
        ]);
    }
}
