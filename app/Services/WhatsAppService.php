<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected string $phoneNumberId;
    protected string $accessToken;
    protected string $apiVersion;

    public function __construct()
    {
        $this->phoneNumberId = env('WHATSAPP_PHONE_NUMBER_ID');
        $this->accessToken = env('WHATSAPP_ACCESS_TOKEN');
        $this->apiVersion = env('WHATSAPP_API_VERSION', 'v18.0');
    }

    /**
     * Send an OTP via WhatsApp.
     */
    public function sendOtp(string $mobileNumber, string $otp): bool
    {
        // Ensure mobile number has country code (defaulting to 91 for India)
        $formattedNumber = strlen($mobileNumber) === 10 ? '91' . $mobileNumber : $mobileNumber;

        $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages";

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $formattedNumber,
            'type' => 'template',
            'template' => [
                'name' => 'otp_template', // Replace with your actual template name
                'language' => [
                    'code' => 'en_US',
                ],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => [
                            [
                                'type' => 'text',
                                'text' => $otp,
                            ],
                        ],
                    ],
                    [
                        'type' => 'button',
                        'sub_type' => 'url',
                        'index' => '0',
                        'parameters' => [
                            [
                                'type' => 'text',
                                'text' => $otp,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        try {
            $response = Http::withToken($this->accessToken)
                ->post($url, $payload);

            if ($response->successful()) {
                Log::info("WhatsApp OTP sent to {$formattedNumber}");
                return true;
            }

            Log::error("WhatsApp API Error: " . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error("WhatsApp Service Exception: " . $e->getMessage());
            return false;
        }
    }
}
