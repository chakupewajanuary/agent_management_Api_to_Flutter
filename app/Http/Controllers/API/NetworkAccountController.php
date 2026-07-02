<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Agent;
use App\Models\Network;
use App\Models\AgentNetworkAccount;

class NetworkAccountController extends Controller
{
    public function store(Request $request)
    {
        // validate request
        $request->validate([
            'agent_code' => 'required',
            'network_name' => 'required',
            'network_account_name' => 'required',
            'registered_phone' => 'required',
            'current_float_balance' => 'required',
        ]);

        // current logged user
        $user = auth()->user();

        // get agent profile
        $agent = Agent::where('user_id', $user->id)->first();

        if (!$agent) {
            return response()->json([
                'success' => false,
                'message' => 'Agent profile not found'
            ], 404);
        }

        // check network
        $network = Network::where('network_name',$request->network_name)->first();

        // create network automatically
        if (!$network) {

            $netServiceBrand='';

            switch ($request->network_name) {
                case 'VodaCom':
                    # code...
                    $netServiceBrand="M-Pesa";
                    break;
                case 'Airtel':
                    $netServiceBrand="Airtel Money";
                    break;
                case 'Halotel':
                    $netServiceBrand="HaloPesa";
                    break;
                case 'Yas':
                    $netServiceBrand="Mix By Yas";
                    break;
                case 'Azam':
                    $netServiceBrand="Azam Pesa";
                    break;
                
                default:
                    # code...
                    $netServiceBrand="Not Yet Popularised";
                    break;
            }
            

            $network = Network::create([
                'network_name' => $request->network_name,
                'service_brand' =>$netServiceBrand,
            ]);
        }

        // prevent duplicate account
        $exists = AgentNetworkAccount::where(
            'agent_code',
            $request->agent_code
        )->first();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Account already linked'
            ], 409);
        }

        // save account
        $account = AgentNetworkAccount::create([
            'agent_id' => $agent->id,
            'network_id' => $network->id,
            'agent_code' => $request->agent_code,
            'network_account_name' => $request->network_name,
            'registered_phone' => $request->registered_phone,
            'current_float_balance' => $request->current_float_balance,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Account linked successfully',
            'data' => $account
        ], 201);
    }



    // get agents accounts 
    public function index()
{
    // logged user
    $user = auth()->user();

    // get agent
    $agent = Agent::where('user_id', $user->id)->first();

    if (!$agent) {
        return response()->json([
            'success' => false,
            'message' => 'Agent profile not found'
        ], 404);
    }

    // get accounts with network
    $accounts = AgentNetworkAccount::with('network')
        ->where('agent_id', $agent->id)->latest()->get();

    // format response
    $data = $accounts->map(function ($item) {

        return [
            'id' => $item->id,
            'network_name' => $item->network->network_name ?? '',
            'network_account_name' => $item->network->service_brand ?? '',
            'registered_phone' => $item->registered_phone,
            'current_float_balance' => $item->current_float_balance,
            'agent_code' => $item->agent_code,
        ];
    });

    return response()->json([
        'success' => true,
        'data' => $data
    ]);
}
}