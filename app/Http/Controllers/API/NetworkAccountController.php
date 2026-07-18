<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Agent;
use App\Models\Network;
use App\Models\AgentNetworkAccount;
use App\Services\AuditLogService;
use App\Models\Transaction;
use Carbon\Carbon;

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
        $network = Network::where('network_name', $request->network_name)->first();

        // create network automatically
        if (!$network) {

            $netServiceBrand = '';

            switch ($request->network_name) {
                case 'VodaCom':
                    # code...
                    $netServiceBrand = "M-Pesa";
                    break;
                case 'Airtel':
                    $netServiceBrand = "Airtel Money";
                    break;
                case 'Halotel':
                    $netServiceBrand = "HaloPesa";
                    break;
                case 'Yas':
                    $netServiceBrand = "Mix By Yas";
                    break;
                case 'Azam':
                    $netServiceBrand = "Azam Pesa";
                    break;

                default:
                    # code...
                    $netServiceBrand = "Not Yet Popularised";
                    break;
            }


            $network = Network::create([
                'network_name' => $request->network_name,
                'service_brand' => $netServiceBrand,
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


        // auditlogs
        AuditLogService::log(
            auth()->id(),
            'CREATE',
            'Network Account',
            'Linked ' . $network->network_name . ' account (' . $request->registered_phone . ') with opening float TZS ' . number_format($request->current_float_balance, 2),
            $request
        );

        return response()->json([
            'success' => true,
            'message' => 'Account linked successfully',
            'data' => $account
        ], 201);
    }



    // get agents accounts 
    public function index()
    {
        $user = auth()->user();

        $agent = Agent::where('user_id', $user->id)->first();

        if (!$agent) {
            return response()->json([
                'success' => false,
                'message' => 'Agent profile not found'
            ], 404);
        }

        $today = Carbon::today();

        $accounts = AgentNetworkAccount::with('network')
            ->where('agent_id', $agent->id)
            ->latest()
            ->get();

        $networkIds = $accounts->pluck('id');

        $summary = [
            'total_networks' => $accounts->count(),

            'total_float' => $accounts->sum('current_float_balance'),

            'today_transactions' => Transaction::whereIn(
                'network_account_id',
                $networkIds
            )
                ->whereDate('transaction_time', $today)
                ->count(),

            'today_commission' => Transaction::whereIn(
                'network_account_id',
                $networkIds
            )
                ->whereDate('transaction_time', $today)
                ->sum('commission'),
        ];

        $data = $accounts->map(function ($account) use ($today) {

            $todayTransactions = Transaction::where(
                'network_account_id',
                $account->id
            )
                ->whereDate('transaction_time', $today)
                ->count();

            $todayCommission = Transaction::where(
                'network_account_id',
                $account->id
            )
                ->whereDate('transaction_time', $today)
                ->sum('commission');

            return [

                'id' => $account->id,

                'network_name' => $account->network->network_name,

                'service_brand' => $account->network->service_brand,

                'agent_code' => $account->agent_code,

                'registered_phone' => $account->registered_phone,

                'current_float_balance' => $account->current_float_balance,

                'today_transactions' => $todayTransactions,

                'today_commission' => $todayCommission,

                'status' => $account->current_float_balance > 0
                    ? 'ACTIVE'
                    : 'INACTIVE',
            ];
        });

        return response()->json([

            'success' => true,

            'summary' => $summary,

            'data' => $data

        ]);
    }
}