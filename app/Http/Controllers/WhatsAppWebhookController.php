<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Http;

class WhatsAppWebhookController extends Controller
{
public function receive(Request $request)
{
 Log::info('📥 Webhook وصل', $request->all());

    $messages = $request->input('messages');

    if (!$messages || !is_array($messages)) {
        Log::warning('❌ لا توجد رسائل', $request->all());
        return response()->json(['status' => 'no messages'], 422);
    }

    foreach ($messages as $data) {
        $remoteJid = $data['key']['remoteJid'] ?? null;

        $text = $data['message']['extendedTextMessage']['text']
            ?? $data['message']['conversation']
            ?? $data['message']['imageMessage']['caption']
            ?? $data['message']['videoMessage']['caption']
            ?? $data['message']['documentMessage']['caption']
            ?? '[غير مدعوم أو بدون نص]';

        if (!$remoteJid) {
            \Log::warning('📭 Missing remoteJid', $data);
            continue;
        }

        $phone = explode('@', $remoteJid)[0];

        try {
            WhatsAppMessage::create([
                'from' => $phone,
                'text' => $text,
                'received_at' => now(),
                'id_message' => $data['key']['id'] ?? null,
            ]);

            \Log::info("✅ تم حفظ الرسالة من {$phone}: {$text}");
        } catch (\Exception $e) {
            \Log::error('❌ فشل في حفظ الرسالة: ' . $e->getMessage(), ['data' => $data]);
        }
    }

    return response()->json(['status' => 'received'], 200);
}



protected function sendWhatsAppMessage($toPhone, $message, $id_message = null)
{
    $token = env('HYPERSENDER_TOKEN');
    $instance = env('HYPERSENDER_INSTANCE_ID');
    $baseUrl = env('HYPERSENDER_BASE_URL', 'https://app.hypersender.com/api/whatsapp/v1');

    $url = "{$baseUrl}/{$instance}/send-text";

    $payload = [
        'chatId' => $toPhone . '@c.us',
        'text' => $message,
    ];

    if ($id_message) {
        $payload['id_message'] = $id_message; 
    }

    $response = Http::withHeaders([
        'Authorization' => 'Bearer ' . $token,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ])->post($url, $payload);

    if ($response->successful()) {
        \Log::info("✅ تم إرسال الرسالة إلى {$toPhone}");
    } else {
        \Log::error("❌ فشل إرسال الرسالة إلى {$toPhone}", [
            'response' => $response->json(),
        ]);
    }

    return $response->json();
}


public function sendMessageFromRequest(Request $request)
{
    $request->validate([
        'phone' => 'required|string',
        'message' => 'required|string',
        'id_message' => 'required|string', 
    ]);

    $phone = $request->input('phone');
    $message = $request->input('message');
    $id_message = $request->input('id_message'); 

  
    $stored = WhatsAppMessage::create([
        'from' => $phone,
        'text' => $message,
        'id_message' => $id_message,
        'received_at' => now(),
    ]);

   
    $response = $this->sendWhatsAppMessage($phone, $message, $id_message);

    return response()->json([
        'status' => true,
        'message' => 'تم حفظ الرسالة وإرسالها بنجاح',
        'stored' => $stored,
        'response' => $response,
    ]);
}



public function getMessagesByPhone($phone)
{
    $messages = WhatsAppMessage::where('from', $phone)
        ->orderBy('received_at', 'asc')
        ->get();

    $user = \App\Models\User::where('phone_number', (string) $phone)->first();

    return response()->json([
        'status' => true,
        'phone' => $phone,
        'user' => $user,
        'messages' => $messages->map(function ($msg) {
            return [
                'id' => $msg->id,
                'text' => $msg->text,
                'id_message' => $msg->id_message,
                'received_at' => $msg->received_at,
                'created_at' => $msg->created_at,
            ];
        })->values()
    ]);
}


public function getAllMessages()
{
    $messages = WhatsAppMessage::orderBy('received_at', 'desc')->get();

    
    $grouped = $messages->groupBy('from');

    $result = $grouped->map(function ($messages, $phone) {
        $user = \App\Models\User::where('phone_number', (string) $phone)->first();

        return [
            'phone' => $phone,
            'user' => $user,
            'messages' => $messages->map(function ($msg) {
                return [
                    'id' => $msg->id,
                    'text' => $msg->text,
                    'id_message' => $msg->id_message,
                    'received_at' => $msg->received_at,
                    'created_at' => $msg->created_at,
                ];
            })->values()
        ];
    })->values();

    return response()->json([
        'status' => true,
        'count' => $result->count(),
        'messages' => $result
    ]);
}







}
