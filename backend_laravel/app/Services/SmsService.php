<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    /**
     * Send OTP via SMS using a free service
     * 
     * For production, you can use:
     * - MSG91 (Free tier: 100 SMS/day)
     * - TextLocal (Free tier available)
     * - Twilio (Free tier: $15.50 credit)
     * - Firebase Phone Auth (Recommended for Flutter)
     * 
     * This implementation uses a simple HTTP-based approach
     * You can replace it with any SMS service API
     */
    public static function sendOTP($mobile, $otp)
    {
        // Remove any non-digit characters
        $mobile = preg_replace('/[^0-9]/', '', $mobile);
        
        // For development/testing, you can log the OTP instead of sending SMS
        // In production, replace this with actual SMS service API call
        
        // Option 1: Log OTP (for development)
        Log::info("OTP for {$mobile}: {$otp}");
        
        // Option 2: Use MSG91 (Free tier available)
        // Uncomment and configure in .env file
        
        $authKey = env('MSG91_AUTH_KEY');
        $senderId = env('MSG91_SENDER_ID', 'EDUAPP');

        // dd($authKey, $senderId);
        
        if ($authKey) {
            // For local development, disable SSL verification to avoid certificate issues
            // In production, ensure proper CA certificates are configured
            $httpClient = Http::timeout(30);

            // dd($httpClient->withoutVerifying());
            
            if (app()->environment('local', 'development')) {
                $httpClient = $httpClient->withoutVerifying();
            }

            // dd('after');
            
            $response = $httpClient->post('https://control.msg91.com/api/v5/otp', [
                'authkey' => $authKey,
                'mobile' => $mobile,
                'message' => "Your OTP for Education App is {$otp}. Valid for 5 minutes.",
                'sender' => $senderId,
                'otp' => $otp,
                'otp_expiry' => 5, // minutes
            ]);

            // dd($response);
            
            return $response->successful();
        }
        
        
        // Option 3: Use TextLocal (Free tier available)
        // Uncomment and configure in .env file
        /*
        $apiKey = env('TEXTLOCAL_API_KEY');
        $sender = env('TEXTLOCAL_SENDER', 'EDUAPP');
        
        if ($apiKey) {
            $response = Http::post('https://api.textlocal.in/send/', [
                'apikey' => $apiKey,
                'numbers' => $mobile,
                'message' => "Your OTP for Education App is {$otp}. Valid for 5 minutes.",
                'sender' => $sender,
            ]);
            
            return $response->successful();
        }
        */
        
        // For now, return true (OTP logged for development)
        // In production, make sure to use a real SMS service
        return true;
    }
}
