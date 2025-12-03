<?php

namespace App\Jobs;

use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $phone;
    public $message;
    public $id_message;

    public function __construct($phone, $message, $id_message = null)
    {
        $this->phone = $phone;
        $this->message = $message;
        $this->id_message = $id_message;
    }

    public function handle()
    {
   try {
    app(WhatsAppService::class)->sendText($this->phone, $this->message, $this->id_message);
} catch (\Throwable $e) {
    \Log::error("WhatsApp Error: " . $e->getMessage(), [
        'phone' => $this->phone,
        'message' => $this->message,
    ]);

        }
    }
}
