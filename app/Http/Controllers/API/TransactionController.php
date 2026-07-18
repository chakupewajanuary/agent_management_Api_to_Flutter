<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\FloatLog;
use App\Models\AgentNetworkAccount;
// use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use App\Services\NotificationService;
use App\Models\Assistant;
use App\Services\AuditLogService;
use App\Models\DailyReconciliation;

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


        $networkAccount->current_float_balance = $newBalance;
        $networkAccount->save();

        //



        FloatLog::create([
            'network_account_id' => $networkAccount->id,

            'previous_balance' => $previousBalance,

            'new_balance' => $newBalance,

            'change_amount' => $request->amount,

            'change_type' => 'transaction',

            'related_transaction_id' => $transaction->id
        ]);

        $networkAccount->current_float_balance = $newBalance;
        $networkAccount->save();


        // auditlogs
        AuditLogService::log(
            auth()->id(),
            'CREATE',
            'Transaction',
            ucfirst($request->transaction_type) .
            ' transaction of TZS ' .
            number_format($request->amount, 2) .
            ' completed. Receipt: ' . $request->receipt_no,
            $request
        );

        // notification to show who did that transaction- agent or assistant

        $this->sendTransactionNotification(

            $user,

            'Transaction Completed',

            ucfirst($request->transaction_type)
            . ' TZS '
            . number_format($request->amount)
            . ' completed successfully.',

            'transaction',

            'medium',

            'view_transaction',

            $transaction->id
        );

        // notification to alert on the lowest threshod float balance
        // if ($newBalance <= 50000) {

        //     NotificationService::send(

        //         $user->id,

        //         'Low Float Alert',

        //         $networkAccount->network_name .
        //         ' float balance has dropped to TZS ' .
        //         number_format($newBalance),

        //         'float'
        //     );
        // }

        if ($newBalance <= 50000) {

            $this->sendTransactionNotification(

                $user,

                'Low Float Alert',

                $networkAccount->network_name .
                ' float balance is now TZS ' .
                number_format($newBalance),

                'float',

                'high',

                'view_network',

                $networkAccount->id
            );
        }

        return response()->json([
            'success' => true
        ]);
    }



    // load transaction history for selected network account
    public function getNetworkTransactions($networkAccountId)
    {
        $user = Auth::user();

        $networkAccount = AgentNetworkAccount::find($networkAccountId);

        if (!$networkAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Network account not found'
            ], 404);
        }

        $transactions = Transaction::where(
            'network_account_id',
            $networkAccountId
        )
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Transaction history loaded successfully',
            'network' => [
                'id' => $networkAccount->id,
                'network_name' => $networkAccount->network_name,
                'account_name' => $networkAccount->network_account_name,
                'current_float' => $networkAccount->current_float_balance,
            ],
            'total_transactions' => $transactions->count(),
            'data' => $transactions,
        ]);
    }


    // reverse transaction after simulation has completed successfully
    public function reverseTransactionHistory(Request $request)
    {
        $request->validate([
            'receipt_no' => 'required'
        ]);

        $transaction = Transaction::where(
            'transaction_reference',
            $request->receipt_no
        )->first();

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction not found'
            ], 404);
        }

        if ($transaction->transaction_status == 'reversed') {
            return response()->json([
                'success' => false,
                'message' => 'Transaction already reversed'
            ], 422);
        }

        $networkAccount = AgentNetworkAccount::find(
            $transaction->network_account_id
        );

        if (!$networkAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Network account not found'
            ], 404);
        }

        // restore float balance
        $previousBalance = $networkAccount->current_float_balance;

        $newBalance = $previousBalance + $transaction->amount;

        $networkAccount->current_float_balance = $newBalance;

        $networkAccount->save();

        // change transaction status
        $transaction->transaction_status = 'reversed';

        $transaction->save();

        // save float log
        FloatLog::create([
            'network_account_id' => $networkAccount->id,

            'previous_balance' => $previousBalance,

            'new_balance' => $newBalance,

            'change_amount' => $transaction->amount,

            'change_type' => 'transaction_reverse',

            'related_transaction_id' => $transaction->id
        ]);

        // auditlogs
        AuditLogService::log(
            auth()->id(),
            'UPDATE',
            'Transaction',
            'Reversed transaction receipt ' . $transaction->transaction_reference .
            ' amount TZS ' . number_format($transaction->amount, 2),
            $request
        );



        // notification for reverse transaction

        $this->sendTransactionNotification(

            auth()->user(),

            'Transaction Reversed',

            'Receipt '
            . $transaction->transaction_reference .
            ' has been reversed.',

            'transaction',

            'high',

            'view_transaction',

            $transaction->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Transaction reversed successfully'
        ]);
    }

    // notification private
    private function sendTransactionNotification(
        $user,
        $title,
        $message,
        $type = 'transaction',
        $priority = 'medium',
        $action = null,
        $referenceId = null
    ) {
        // notification kwa aliyefanya action
        NotificationService::send(
            $user->id,
            $title,
            $message,
            $type,
            $priority,
            $action,
            $referenceId
        );

        // kama ni assistant mtumie pia agent wake
        if ($user->role == 'assistant') {

            $assistant = Assistant::where('user_id', $user->id)->first();

            if ($assistant) {

                $agent = Agent::find($assistant->assigned_agent_id);

                if ($agent) {

                    NotificationService::send(
                        $agent->user_id,
                        $title,
                        $message,
                        $type,
                        $priority,
                        $action,
                        $referenceId
                    );
                }
            }
        }
    }
    public function saveCustomerWithdrawalHistory(Request $request)
    {
        // validate request
        $request->validate([

            'receipt_no' => 'required',

            'transaction_type' => 'required',

            'amount' => 'required',

            'commission' => 'required',

            'customer_phone' => 'required',

            'customer_name' => 'required',

            'agent_code' => 'required'

        ]);



        // find agent network account
        $networkAccount = AgentNetworkAccount::where(
            'agent_code',
            $request->agent_code
        )->first();



        if (!$networkAccount) {

            return response()->json([

                'success' => false,

                'message' => 'Agent network account not found'

            ], 404);

        }



        // get today's open day
        $openDay = DailyReconciliation::where(
            'agent_id',
            $networkAccount->agent_id
        )
            ->whereDate(
                'reconciliation_date',
                today()
            )
            ->where(
                'type_status',
                'open'
            )
            ->whereIn(
                'reconciliation_status',
                ['pending', 'approved']
            )
            ->latest()
            ->first();



        if (!$openDay) {

            return response()->json([

                'success' => false,

                'message' => 'Agent has no open day'

            ], 422);

        }



        // customer withdrawal becomes cash_in
        $transactionType = 'cash_in';



        // current float balance
        $previousBalance = $networkAccount->current_float_balance;



        // customer withdrawal increases agent float
        $newBalance = $previousBalance + $request->amount;



        // save transaction
        $transaction = Transaction::create([

            'transaction_reference' => $request->receipt_no,

            'transaction_type' => $transactionType,

            'amount' => $request->amount,

            'commission' => $request->commission,

            'vat' => $request->commission * 0.1,

            'customer_name' => $request->customer_name,

            'customer_phone' => $request->customer_phone,

            'network_account_id' => $networkAccount->id,

            // user who opened today's business
            'performed_by' => $openDay->recorded_by,

            'transaction_status' => 'success'

        ]);



        // update float balance
        $networkAccount->current_float_balance = $newBalance;

        $networkAccount->save();



        // save float log
        FloatLog::create([

            'network_account_id' => $networkAccount->id,

            'previous_balance' => $previousBalance,

            'new_balance' => $newBalance,

            'change_amount' => $request->amount,

            'change_type' => 'transaction',

            'related_transaction_id' => $transaction->id

        ]);



        // audit log
        AuditLogService::log(

            $openDay->recorded_by,

            'CREATE',

            'Customer Withdrawal',

            'Customer withdrawal of TZS '
            . number_format($request->amount, 2)
            . ' completed. Receipt: '
            . $request->receipt_no,

            $request

        );



        return response()->json([

            'success' => true,

            'message' => 'Customer withdrawal saved successfully',

            'transaction' => $transaction

        ]);

    }
}
