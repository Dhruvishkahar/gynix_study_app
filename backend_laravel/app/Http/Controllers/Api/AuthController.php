<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Otp;
use App\Services\SmsService;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        return response()->json(['message' => 'Login successful', 'user' => $user]);
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'mobile' => 'required|string|min:10',
            'password' => 'required',
        ]);

        // Clean mobile number (remove non-digits)
        $mobile = preg_replace('/[^0-9]/', '', $request->mobile);

        // Check if mobile number already exists
        if (User::where('mobile', $mobile)->exists()) {
            return response()->json([
                'message' => 'Mobile number already registered'
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'mobile' => $mobile,
            'password' => Hash::make($request->password),
        ]);
        return response()->json(['message' => 'Register successful', 'user' => $user]);
    }

    /**
     * Send OTP to mobile number
     */
    public function sendOTP(Request $request)
    {
        $request->validate([
            'mobile' => 'required|string|min:10',
        ]);

        $mobile = preg_replace('/[^0-9]/', '', $request->mobile);
        
        // Generate 6-digit OTP
        $otp = str_pad((string)rand(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Delete old OTPs for this mobile
        Otp::where('mobile', $mobile)
            ->where('verified', false)
            ->delete();
        
        // Create new OTP record
        $otpRecord = Otp::create([
            'mobile' => $mobile,
            'otp' => $otp,
            'expires_at' => Carbon::now()->addMinutes(5),
            'verified' => false,
        ]);
        
        // Send OTP via SMS
        $smsSent = SmsService::sendOTP($mobile, $otp);
        
        if ($smsSent) {
            return response()->json([
                'success' => true,
                'message' => 'OTP sent successfully to ' . $mobile,
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send OTP. Please try again.',
            ], 500);
        }
    }

    /**
     * Verify OTP and login/register user
     */
    public function verifyOTP(Request $request)
    {
        $request->validate([
            'mobile' => 'required|string',
            'otp' => 'required|string|size:6',
        ]);

        $mobile = preg_replace('/[^0-9]/', '', $request->mobile);
        $otp = $request->otp;
        
        // Find valid OTP
        $otpRecord = Otp::where('mobile', $mobile)
            ->where('otp', $otp)
            ->where('verified', false)
            ->where('expires_at', '>', Carbon::now())
            ->first();
        
        if (!$otpRecord) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired OTP',
            ], 400);
        }
        
        // Mark OTP as verified
        $otpRecord->update(['verified' => true]);
        
        // Find or create user
        $user = User::where('mobile', $mobile)->first();
        
        if (!$user) {
            // Create new user if doesn't exist
            $user = User::create([
                'name' => 'User ' . substr($mobile, -4), // Default name
                'mobile' => $mobile,
                'email' => $mobile . '@mobile.local', // Temporary email
                'password' => Hash::make(uniqid()), // Random password
            ]);
        }
        
        // Create personal access token
        $token = $user->createToken('mobile-app')->plainTextToken;
        
        return response()->json([
            'success' => true,
            'message' => 'OTP verified successfully',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'mobile' => $user->mobile,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        // Delete the current access token
        $request->user()->currentAccessToken()->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }   
}
