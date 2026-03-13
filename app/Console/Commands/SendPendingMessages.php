<?php

namespace App\Console\Commands;

use App\WhatsApp\Models\Connection;
use App\Core\Models\User;
use App\WhatsApp\Models\WhatsappMessage;
use Filament\Notifications\Notification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendPendingMessages extends Command
{
    protected $signature = 'app:send-pending-messages';
    protected $description = 'Bekleyen mesajları WhatsApp üzerinden gönderir';

    public function handle()
    {
        $messages = WhatsappMessage::where('m_status', 1)
            ->where(function ($q) {
                $q->whereNull('m_send_at')
                  ->orWhere('m_send_at', '<=', now());
            })
            ->get();

        if ($messages->isEmpty()) {
            $this->info('Gönderilecek mesaj yok.');
            return;
        }

        $connection = Connection::where('whatsapp_status', 'connected')
            ->where('is_active', true)
            ->first();

        if (!$connection) {
            $this->warn('Aktif WhatsApp bağlantısı bulunamadı.');
            return;
        }

        $nodeUrl   = env('NODE_SERVICE_URL', 'http://127.0.0.1:3000');
        $nodeToken = env('NODE_INTERNAL_TOKEN', 'supersecrettoken123');
        $sessionId = $connection->getSessionId();

        $sent  = 0;
        $error = 0;

        foreach ($messages as $msg) {
            try {
                $payload = [
                    'tenant_id' => $sessionId,
                    'to'        => $msg->m_to,
                    'message'   => $msg->m_message ?? '',
                ];

                if (!empty($msg->m_file) && file_exists($msg->m_file)) {
                    $payload['file_base64']   = base64_encode(file_get_contents($msg->m_file));
                    $payload['file_mimetype'] = mime_content_type($msg->m_file);
                    $payload['file_filename'] = basename($msg->m_file);
                }

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $nodeToken,
                ])->post($nodeUrl . '/api/send', $payload);

                $result = $response->json();

                if ($result['success'] ?? false) {
                    $msg->update([
                        'm_status'  => 0,
                        'm_sent_at' => now(),
                    ]);
                    $sent++;
                } else {
                    Log::warning('Mesaj gönderilemedi', [
                        'id'     => $msg->id,
                        'to'     => $msg->m_to,
                        'result' => $result,
                    ]);
                    $error++;
                }
            } catch (\Throwable $e) {
                Log::error('Mesaj gönderim hatası: ' . $e->getMessage(), [
                    'id' => $msg->id,
                    'to' => $msg->m_to,
                ]);
                $error++;
            }
        }

        $this->info("Gönderim tamamlandı: {$sent} gönderildi, {$error} gönderilemedi.");

        if ($sent > 0) {
            $user = User::first();
            if ($user) {
                Notification::make()
                    ->title('Otomatik Gönderim Tamamlandı ✓')
                    ->body("{$sent} mesaj gönderildi" . ($error > 0 ? ", {$error} gönderilemedi" : ''))
                    ->success()
                    ->sendToDatabase($user);
            }
        }
    }
}