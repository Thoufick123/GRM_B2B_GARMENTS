<?php
namespace App\Services;

class SmsQuickerService
{
    private string $apiUrl;
    private string $apiKey;
    private string $mode;
    private string $deviceId;
    private string $simSlot;
    private string $senderId;
    private string $whatsappAccount;
    private ?string $lastChannel = null;

    public function __construct()
    {
        $this->apiUrl          = defined('SMSQUICKER_API_URL') && !empty(SMSQUICKER_API_URL) 
            ? SMSQUICKER_API_URL 
            : 'https://smsquicker.com/api/send/sms';
        $this->apiKey          = defined('SMSQUICKER_API_KEY') ? SMSQUICKER_API_KEY : '';
        $this->mode            = defined('SMSQUICKER_MODE') ? SMSQUICKER_MODE : 'devices';
        $this->deviceId        = defined('SMSQUICKER_DEVICE_ID') ? SMSQUICKER_DEVICE_ID : '';
        $this->simSlot         = defined('SMSQUICKER_SIM_SLOT') && SMSQUICKER_SIM_SLOT !== '' ? (string)SMSQUICKER_SIM_SLOT : '1';
        $this->senderId        = defined('SMSQUICKER_SENDER_ID') ? SMSQUICKER_SENDER_ID : '';
        $this->whatsappAccount = defined('SMSQUICKER_WHATSAPP_ACCOUNT') ? SMSQUICKER_WHATSAPP_ACCOUNT : '';
    }

    /**
     * Send OTP for Registration (WhatsApp & SMS)
     */
    public function sendRegisterOtp(string $phone, string $otp, string $name = ''): bool
    {
        $appName = defined('APP_NAME') ? APP_NAME : 'GRM B2B';
        return $this->sendOtpWithFallback($phone, "Your {$appName} code is {$otp}");
    }

    /**
     * Send Resent OTP for Registration / Verification (WhatsApp & SMS)
     */
    public function sendResendOtp(string $phone, string $otp, string $name = ''): bool
    {
        $appName = defined('APP_NAME') ? APP_NAME : 'GRM B2B';
        return $this->sendOtpWithFallback($phone, "Your new {$appName} code is {$otp}");
    }

    /**
     * Send OTP for Password Reset (WhatsApp & SMS)
     */
    public function sendResetPasswordOtp(string $phone, string $otp, string $name = ''): bool
    {
        $appName = defined('APP_NAME') ? APP_NAME : 'GRM B2B';
        return $this->sendOtpWithFallback($phone, "Your {$appName} password reset code is {$otp}. Valid for 60 seconds.");
    }

    /**
     * Returns the channel ('whatsapp' or 'sms') used by the most recent send attempt.
     */
    public function getLastChannel(): ?string
    {
        return $this->lastChannel;
    }

    /**
     * Dispatch an OTP via WhatsApp first, falling back to SMS if WhatsApp is unavailable or fails.
     */
    private function sendOtpWithFallback(string $phone, string $message): bool
    {
        $this->lastChannel = null;
        if (!empty($this->whatsappAccount) && $this->sendWhatsApp($phone, $message)) {
            $this->lastChannel = 'whatsapp';
            return true;
        }
        if ($this->sendSms($phone, $message)) {
            $this->lastChannel = 'sms';
            return true;
        }
        return false;
    }

    /**
     * Normalize phone numbers for SMSQuicker (prefixes +91 for 10-digit Indian numbers).
     */
    private function formatPhone(string $phone): string
    {
        $cleanPhone = preg_replace('/[^0-9+]/', '', trim($phone));
        if (empty($cleanPhone)) {
            return '';
        }

        if (preg_match('/^[6-9]\d{9}$/', $cleanPhone)) {
            return '+91' . $cleanPhone;
        }
        if (preg_match('/^91[6-9]\d{9}$/', $cleanPhone)) {
            return '+' . $cleanPhone;
        }

        return $cleanPhone;
    }

    /**
     * Execute a form-encoded POST request to SMSQuicker and validate the JSON response.
     */
    private function postForm(string $url, array $payload, string $channelLabel, string $recipient): bool
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlError || $response === false) {
            error_log("[SmsQuicker {$channelLabel} cURL Error] To: {$recipient} | Error: {$curlError}");
            return false;
        }

        $decoded = json_decode($response, true);
        $isSuccess = ($httpCode >= 200 && $httpCode < 300)
            && is_array($decoded)
            && (!isset($decoded['status']) || $decoded['status'] == 200 || $decoded['status'] === true || $decoded['status'] === 'success');

        if (!$isSuccess) {
            error_log("[SmsQuicker {$channelLabel} API Warning] HTTP {$httpCode} | To: {$recipient} | Response: {$response}");
        } else {
            error_log("[SmsQuicker {$channelLabel} Success] To: {$recipient} | HTTP {$httpCode}");
        }

        return $isSuccess;
    }

    /**
     * Send WhatsApp Message via SMSQuicker WhatsApp API
     */
    public function sendWhatsApp(string $phone, string $message): bool
    {
        if (empty($this->apiKey)) {
            error_log("[SmsQuicker WhatsApp Warning] API Key is not configured in .env (SMSQUICKER_API_KEY).");
            return false;
        }
        if (empty($this->whatsappAccount)) {
            error_log("[SmsQuicker WhatsApp Warning] SMSQUICKER_WHATSAPP_ACCOUNT is not configured in .env.");
            return false;
        }

        $formattedPhone = $this->formatPhone($phone);
        if (empty($formattedPhone)) {
            error_log("[SmsQuicker WhatsApp] Empty phone number provided.");
            return false;
        }

        $payload = [
            'secret'    => $this->apiKey,
            'account'   => $this->whatsappAccount,
            'recipient' => $formattedPhone,
            'type'      => 'text',
            'message'   => $message,
        ];

        return $this->postForm('https://smsquicker.com/api/send/whatsapp', $payload, 'WhatsApp', $formattedPhone);
    }

    /**
     * Core SMS sender method using cURL
     */
    public function sendSms(string $phone, string $message): bool
    {
        $formattedPhone = $this->formatPhone($phone);
        if (empty($formattedPhone)) {
            error_log("[SmsQuicker] Empty phone number provided.");
            return false;
        }

        if (empty($this->apiKey)) {
            error_log("[SmsQuicker Warning] API Key is not configured in .env (SMSQUICKER_API_KEY). Message to {$formattedPhone}: {$message}");
            return false;
        }

        if ($this->mode === 'devices' && empty($this->deviceId)) {
            error_log("[SmsQuicker Notice] SMSQUICKER_DEVICE_ID is empty in .env. SMSQuicker requires an Android device linked to your account to dispatch SMS.");
        }

        // Prepare payload according to SMSQuicker / Zender REST API schema
        $payload = [
            'secret'   => $this->apiKey,
            'mode'     => $this->mode,
            'device'   => $this->deviceId,
            'sim'      => (int)$this->simSlot,
            'priority' => 1, // High Priority / Instant Dispatch for OTP
            'phone'    => $formattedPhone,
            'message'  => $message,
        ];

        return $this->postForm($this->apiUrl, $payload, 'SMS', $formattedPhone);
    }
}
