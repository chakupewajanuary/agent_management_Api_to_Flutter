<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\FloatLog;
use App\Models\AgentNetworkAccount;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    //
    public function saveHistory(Request $request)
    {
        // current logged user
        $user = auth()->user();
        $request->validate([
            'network_account_id' => 'required',
            'customer_phone' => 'required',
            'transaction_type' => 'required',
            'amount' => 'required',
            'commission' => 'required',
            'receipt_no' => 'required'
        ]);

        $networkAccount = AgentNetworkAccount::find($request->network_account_id);

        if (!$networkAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Account not found'
            ], 404);
        }

        // get transaction type and change to allign database values type
        $btype = '';

        switch ($request->transaction_type) {

            case 'deposit':
                // Agent anatoa float kwenda kwa customer
                $btype = 'cash_out';
                break;

            case 'airtime':
                $btype = 'cash_out';
                break;
            case 'minutes':
                $btype = 'cash_out';
                break;
            case 'bundle':
                $btype = 'cash_out';
                break;
            case 'both':
                $btype = 'cash_out';
                break;
            case 'bill':
                $btype = 'bill_payment';
                break;

            case 'withdraw':
                // Customer anatoa pesa, float inaingia kwa agent
                $btype = 'cash_in';
                break;

            default:
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid transaction type'
                ], 422);
        }



        $previousBalance = $networkAccount->current_float_balance;

        $newBalance = $previousBalance - $request->amount;

        $transaction = Transaction::create([
            'transaction_reference' => $request->receipt_no,

            'transaction_type' => $btype,

            'amount' => $request->amount,

            'commission' => $request->commission,

            'vat' => $request->commission * 0.1,

            'customer_name' => $request->customer_name,

            'customer_phone' => $request->customer_phone,

            'network_account_id' => $request->network_account_id,

            'performed_by' => $user->id,

            'transaction_status' => 'success'
        ]);


        $networkAccount->current_float_balance=$newBalance;
        $networkAccount->save();


        // 'network_account_id',
        // 'previous_balance',
        // 'new_balance',
        // 'change_amount',
        // 'change_type',
        // 'related_transaction_id'

        FloatLog::create([
            'network_account_id' => $networkAccount->id,

            'previous_balance' => $previousBalance,

            'new_balance' => $newBalance,

            'change_amount' => $request->amount,

            'change_type' => 'transaction',

            'related_transaction_id' => $transaction->id
        ]);

        $networkAccount->current_float_balance=$newBalance;
        $networkAccount->save();

        return response()->json([
            'success' => true
        ]);
    }
}
