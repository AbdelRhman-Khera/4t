<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected $token;
    protected $instance;
    protected $baseUrl;

    public function __construct()
    {
        $this->token = env('HYPERSENDER_TOKEN');
        $this->instance = env('HYPERSENDER_INSTANCE_ID');
        $this->baseUrl = env('HYPERSENDER_BASE_URL', 'https://app.hypersender.com/api/whatsapp/v1');
    }

    public function sendText($toPhone, $message, $id_message = null)
    {
        $url = "{$this->baseUrl}/{$this->instance}/send-text";

        $payload = [
            'chatId' => $toPhone . '@c.us',
            'text' => $message,
        ];

        if ($id_message) {
            $payload['id_message'] = $id_message;
        }

     $response = Http::withHeaders([
    'Authorization' => 'Bearer ' . $this->token,
    'Accept' => 'application/json',
    'Content-Type' => 'application/json',
])->timeout(30) // ← مهلة 10 ثوانٍ
->post($url, $payload);

        if ($response->successful()) {
            Log::info("✅ تم إرسال الرسالة إلى {$toPhone}");
        } else {
            Log::error("❌ فشل إرسال الرسالة إلى {$toPhone}", [
                'response' => $response->json(),
            ]);
        }

        return $response->json();
    }
}
