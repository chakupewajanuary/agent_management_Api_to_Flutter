<?php

namespace App\Services;

use App\Models\User;
use App\Models\PasswordResetOtp;
use App\Mail\PasswordResetOtpMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class OtpService
{
    // Muda wa uhai wa OTP (dakika)
    const EXPIRY_MINUTES = 10;

    // Idadi ya majaribio yanayoruhusiwa kabla ya OTP kufutwa
    const MAX_ATTEMPTS = 5;

    /**
     * Tengeneza OTP mpya kwa namba ya simu husika, ihifadhi (hashed),
     * kisha itume kupitia SMS na Email (kama email ipo).
     */
    public function generateAndSend(User $user): void
    {
        // Futa OTP za zamani za namba hii kwanza (usisiwe na nyingi zinazogongana)
        PasswordResetOtp::where('phone', $user->phone)->delete();

        // Tengeneza namba 6 za nasibu
        $otp = (string) random_int(100000, 999999);

        PasswordResetOtp::create([
            'phone'      => $user->phone,
            'otp_code'   => Hash::make($otp), // usihifadhi OTP kama plain text kamwe
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
            'attempts'   => 0,
        ]);

        $this->sendSms($user->phone, $otp);

        if (!empty($user->email)) {
            $this->sendEmail($user->email, $otp);
        }
    }

    /**
     * Thibitisha OTP aliyoweka mtumiaji dhidi ya ile iliyohifadhiwa.
     * Inarudisha true/false. Ikizidi majaribio, OTP inafutwa moja kwa moja.
     */
    public function verify(string $phone, string $otpInput): bool
    {
        $record = PasswordResetOtp::where('phone', $phone)->first();

        if (!$record) {
            return false;
        }

        // OTP imeisha muda
        if (now()->greaterThan($record->expires_at)) {
            $record->delete();
            return false;
        }

        // Kama OTP si sahihi, ongeza jaribio na ukague limit
        if (!Hash::check($otpInput, $record->otp_code)) {
            $record->increment('attempts');

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                $record->delete(); // zuia brute-force kwa kufuta kabisa
            }

            return false;
        }

        // Sahihi -> futa record (OTP inatumika mara moja tu)
        $record->delete();
        return true;
    }

    /**
     * STUB kwa sasa - mahali pa kuunganisha SMS gateway (mfano Beem,
     * Africa's Talking, Twilio) utakapopata namba za API. Kwa sasa
     * tunaandika tu kwenye log ili uweze kujaribu bila gateway.
     */
    protected function sendSms(string $phone, string $otp): void
    {
        // TODO: badilisha hii na wito halisi wa SMS gateway. Mfano wa
        // muundo (Africa's Talking / Beem huwa karibu na hivi):
        //
        // Http::post('https://api.smsgateway.com/send', [
        //     'to' => $phone,
        //     'message' => "Streamlined: Namba yako ya uthibitisho ni {$otp}. Haitumiki tena baada ya dakika 10.",
        //     'api_key' => config('services.sms.key'),
        // ]);

        Log::info("[SMS-STUB] OTP kwa {$phone}: {$otp}");
    }

    /**
     * Tuma OTP kupitia email - inafanya kazi kikamilifu kwa Laravel Mail.
     */
    protected function sendEmail(string $email, string $otp): void
    {
        Mail::to($email)->send(new PasswordResetOtpMail($otp));
    }
}