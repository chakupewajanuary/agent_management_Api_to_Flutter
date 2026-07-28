<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Agent;
use App\Models\Assistant;

class AgentController extends Controller
{
    //
    public function getAssistantSpecificByAgent()
    {
        $user = auth()->user();

        $assistants = Assistant::where(
            'assigned_agent_id',
            $user->agent->id
        )->get();

        $result = [];

        foreach ($assistants as $assistant) {

            $assistantUser = User::find($assistant->user_id);

            if ($assistantUser) {

                $result[] = [

                    // User ID (itatumika kwenye Activate / Deactivate na Update)
                    'id' => $assistantUser->id,

                    // Assistant table ID (ukihitaji baadaye)
                    'assistant_id' => $assistant->id,

                    'fullname' => $assistantUser->fullname,
                    'username' => $assistantUser->username,
                    'email' => $assistantUser->email,
                    'phone' => $assistantUser->phone,

                    // Status kutoka users table
                    'status' => (bool) $assistantUser->status,

                    // Status kutoka assistants table
                    'is_active' => (bool) $assistant->is_active,
                ];
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Assistants retrieved successfully',
            'data' => $result
        ]);
    }


    // get agent profile
    public function profile()
    {
        $user = auth()->user();

        return response()->json([
            'national_id' => $user->agent->national_id,

            'business_license' => $user->agent->business_license,
            'tin_number' => $user->agent->tin_number,
            'business_name' => $user->agent->business_name,
            'business_location' => $user->agent->business_location,
            'fullname' => $user->fullname,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
        ]);
    }


}
