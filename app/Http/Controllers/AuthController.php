<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class AuthController extends Controller
{
    protected WhatsAppService $whatsapp;

    public function __construct(WhatsAppService $whatsapp)
    {
        $this->whatsapp = $whatsapp;
    }

    /**
     * Request an OTP.
     */
    public function requestOtp(Request $request): JsonResponse
    {
        $request->validate([
            'mobile_number' => 'required|string|regex:/^[0-9]{10}$/',
        ]);

        $isDebug = env('WHATSAPP_DEBUG', false);
        $otp = $isDebug ? '123456' : (string) rand(100000, 999999);
        
        // Store OTP in cache for 10 minutes
        Cache::put("otp_{$request->mobile_number}", $otp, now()->addMinutes(10));

        if (!$isDebug) {
            // Send via WhatsApp
            $sent = $this->whatsapp->sendOtp($request->mobile_number, $otp);

            if (!$sent) {
                return response()->json([
                    'message' => 'Failed to send OTP via WhatsApp. Please try again.',
                ], 500);
            }
        }

        // For development, we always log it
        Log::info("OTP for {$request->mobile_number}: {$otp}");

        $message = $isDebug 
            ? 'OTP generated in Debug Mode (use 123456)' 
            : 'OTP sent successfully via WhatsApp';

        return response()->json([
            'message' => $message,
        ]);
    }

    /**
     * Verify OTP and login/register.
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'mobile_number' => 'required|string|regex:/^[0-9]{10}$/',
            'otp' => 'required|string|size:6',
        ]);

        $cachedOtp = Cache::get("otp_{$request->mobile_number}");

        if (!$cachedOtp || $cachedOtp !== $request->otp) {
            return response()->json(['message' => 'Invalid or expired OTP'], 422);
        }

        $user = User::firstOrCreate([
            'mobile_number' => $request->mobile_number,
        ]);

        $tokenResult = $user->createToken('auth_token');
        $token = $tokenResult->plainTextToken;

        // Clear OTP ONLY after everything succeeds
        Cache::forget("otp_{$request->mobile_number}");

        return response()->json([
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }
}
