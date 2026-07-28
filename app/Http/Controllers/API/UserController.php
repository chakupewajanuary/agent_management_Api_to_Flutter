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
use App\Services\OtpService;
use Illuminate\Support\Facades\RateLimiter;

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
    // Login
    public function login(Request $request)
    {
        // Get username
        $username = trim($request->username);

        // Find user
        $user = User::where('username', $username)->first();

        // Username not found
        if (!$user) {
            return response()->json([
                'message' => 'Username not found'
            ], 401);
        }

        // Check account status
        if (!$user->status) {
            return response()->json([
                'message' => 'Your account is inactive. Contact your agent or administrator for more information.'
            ], 403);
        }

        // Check password
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Wrong password'
            ], 401);
        }

        // Save login audit log
        AuditLogService::log(
            $user->id,
            'LOGIN',
            'Authentication',
            $user->role . ' logged into the system',
            $request
        );

        // Remove previous tokens
        $user->tokens()->delete();

        // Create new token
        $token = $user->createToken('auth_token')->plainTextToken;

        // Determine business owner
        $agentId = null;

        if ($user->role === 'agent' && $user->agent) {
            $agentId = $user->agent->id;
        }

        if ($user->role === 'assistant' && $user->assistant) {
            $agentId = $user->assistant->assigned_agent_id;
        }

        // Check if agent has network accounts
        $hasAgentAccounts = false;

        if ($agentId) {
            $hasAgentAccounts = AgentNetworkAccount::where(
                'agent_id',
                $agentId
            )->exists();
        }

        // Get latest reconciliation record
        $lastRecord = DailyReconciliation::where(
            'agent_id',
            $agentId
        )
            ->latest('reconciliation_date')
            ->first();

        // First login after account creation
        if (!$lastRecord) {

            // Agent already has accounts
            if ($hasAgentAccounts) {

                return response()->json([
                    'message' => 'Open day required',
                    'token' => $token,
                    'user' => $user,
                    'next_step' => 'open_day'
                ], 200);
            }

            // Go directly to dashboard
            return response()->json([
                'message' => 'Login success',
                'token' => $token,
                'user' => $user,
                'next_step' => 'dashboard'
            ], 200);
        }

        // Previous business day was not closed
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

        // Check today's reconciliation
        $todayRecord = DailyReconciliation::where(
            'agent_id',
            $agentId
        )
            ->whereDate(
                'reconciliation_date',
                today()
            )
            ->first();

        // Today's business day already opened
        if ($todayRecord) {

            return response()->json([
                'message' => 'Login success',
                'token' => $token,
                'user' => $user,
                'next_step' => 'dashboard'
            ], 200);
        }

        // Open new business day
        if ($hasAgentAccounts) {

            return response()->json([
                'message' => 'Open day required',
                'token' => $token,
                'user' => $user,
                'next_step' => 'open_day'
            ], 200);
        }

        // Default login response
        return response()->json([
            'message' => 'Login success',
            'token' => $token,
            'user' => $user,
            'next_step' => 'dashboard'
        ], 200);
    }



    // Ongeza 'use' hizi juu ya UserController.php yako (kama hazipo):
    //

    //
    // Kisha ongeza methods hizi tatu ndani ya class UserController.
    // Zinatumia AuditLogService na Hash sawa na style ya code yako
    // iliyopo tayari.


    // 1) CHANGE PASSWORD - kwa mtumiaji aliye-login (agent au assistant)

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed', // inahitaji new_password_confirmation
        ]);

        $user = $request->user(); // mtumiaji aliye-login kwa sasa (Sanctum)

        // Thibitisha password ya sasa kabla ya kuruhusu mabadiliko
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Password ya sasa si sahihi'
            ], 401);
        }

        // Zuia kuweka password ile ile ya zamani
        if (Hash::check($request->new_password, $user->password)) {
            return response()->json([
                'message' => 'Password mpya haiwezi kufanana na ile ya sasa'
            ], 422);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        // Futa tokens zote ISIPOKUWA hii ya sasa - hii inamaanisha kama
        // account ilikuwa imeingiwa (compromised) mahali pengine, session
        // hiyo inatolewa nje moja kwa moja.
        $currentTokenId = $user->currentAccessToken()->id;
        $user->tokens()->where('id', '!=', $currentTokenId)->delete();

        AuditLogService::log(
            $user->id,
            'CHANGE_PASSWORD',
            'Authentication',
            $user->role . ' alibadilisha password yake mwenyewe',
            $request
        );

        return response()->json([
            'message' => 'Password imebadilishwa kwa mafanikio'
        ], 200);
    }

    // -------------------------------------------------------------------
// 2) FORGOT PASSWORD - Hatua ya 1: omba OTP kwa namba ya simu
// -------------------------------------------------------------------
    public function requestPasswordResetOtp(Request $request, OtpService $otpService)
    {
        $request->validate([
            'phone' => 'required|string|exists:users,phone',
        ]);

        // Rate limiting - zuia mtu kuomba OTP mara nyingi mfululizo
        // (mfano max mara 3 kwa dakika 10 kwa namba moja)
        $key = 'otp-request:' . $request->phone;

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json([
                'message' => "Umejaribu mara nyingi sana. Jaribu tena baada ya sekunde {$seconds}."
            ], 429);
        }

        RateLimiter::hit($key, 600); // dirisha la sekunde 600 (dakika 10)

        $user = User::where('phone', $request->phone)->first();

        if (!$user->status) {
            return response()->json([
                'message' => 'Account hii haipo active. Wasiliana na msimamizi.'
            ], 403);
        }

        $otpService->generateAndSend($user);

        // Tunatuma jibu la jumla (halisemi kama email ipo au haipo) - hii
        // ni kwa faragha, isionyeshe taarifa za ziada za account.
        return response()->json([
            'message' => 'Namba ya uthibitisho (OTP) imetumwa kwenye simu yako' .
                ($user->email ? ' na email yako.' : '.')
        ], 200);
    }

    // -------------------------------------------------------------------
// 3) FORGOT PASSWORD - Hatua ya 2: thibitisha OTP na weka password mpya
// -------------------------------------------------------------------
    public function resetPasswordWithOtp(Request $request, OtpService $otpService)
    {
        $request->validate([
            'phone' => 'required|string|exists:users,phone',
            'otp' => 'required|string|size:6',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $verified = $otpService->verify($request->phone, $request->otp);

        if (!$verified) {
            return response()->json([
                'message' => 'OTP si sahihi au imeisha muda'
            ], 422);
        }

        $user = User::where('phone', $request->phone)->first();

        $user->password = Hash::make($request->new_password);
        $user->save();

        // Futa tokens ZOTE - kwa forgot-password hatujui ni nani anatumia
        // sasa, kwa hiyo session zote za awali lazima zitolewe nje.
        $user->tokens()->delete();

        AuditLogService::log(
            $user->id,
            'RESET_PASSWORD',
            'Authentication',
            $user->role . ' alirudisha password kupitia OTP (forgot password)',
            $request
        );

        return response()->json([
            'message' => 'Password imebadilishwa kwa mafanikio. Tafadhali ingia (login) tena.'
        ], 200);
    }


}