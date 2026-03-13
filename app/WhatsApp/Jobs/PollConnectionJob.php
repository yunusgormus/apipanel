<?php

namespace App\WhatsApp\Jobs;

use App\WhatsApp\Models\Connection;
use App\WhatsApp\Services\ConnectorRegistry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PollConnectionJob implements ShouldQueue
{
    use Queueable;

    public Connection $conn;

    public function __construct(Connection $conn)
    {
        $this->conn = $conn;
    }

    public function handle(): void
    {
        $lock = Cache::lock('poll_connection_' . $this->conn->id, 60);

        if (!$lock->get()) {
            Log::info("[Poll] {$this->conn->name} zaten çalışıyor, atlandı");
            return;
        }

        try {
            for ($i = 0; $i < 5; $i++) {
                if ($i > 0) {
                    sleep(2);
                }
                $this->sendPendingMessages();
            }
        } finally {
            $lock->release();
        }
    }

    private function col(Connection $conn, string $key): string
    {
        $defaults = [
            'to'      => 'm_to',
            'message' => 'm_message',
            'file'    => 'm_file',
            'status'  => 'm_status',
            'send_at' => 'm_send_at',
            'sent_at' => 'm_sent_at',
        ];

        $map = $conn->column_map ?? [];
        if (is_string($map)) {
            $map = json_decode($map, true) ?? [];
        }

        if (isset($map[$key])) return $map[$key];
        if ($key === 'to' && isset($map['receiver'])) return $map['receiver'];
        if ($key === 'send_at' && isset($map['scheduled_at'])) return $map['scheduled_at'];

        return $defaults[$key] ?? $key;
    }

    private function sendPendingMessages(): void
    {
        $conn = Connection::find($this->conn->id);

        if (!$conn || !$conn->is_active) return;
        if ($conn->whatsapp_status !== 'connected') return;

        $colTo      = $this->col($conn, 'to');
        $colMessage = $this->col($conn, 'message');
        $colFile    = $this->col($conn, 'file');
        $colStatus  = $this->col($conn, 'status');
        $colSendAt  = $this->col($conn, 'send_at');
        $colSentAt  = $this->col($conn, 'sent_at');
        $table      = $conn->db_table ?: 'whatsapp_messages';

        $dbKey = 'dynamic_conn_' . $conn->id;

        try {
            config([
                "database.connections.{$dbKey}" => [
                    'driver'    => $conn->db_driver === 'oracle' ? 'mysql' : $conn->db_driver,
                    'host'      => $conn->db_host,
                    'port'      => $conn->db_port,
                    'database'  => $conn->db_name,
                    'username'  => $conn->db_username,
                    'password'  => $conn->db_password,
                    'charset'   => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix'    => '',
                    'strict'    => false,
                ]
            ]);

            DB::purge($dbKey);
            DB::reconnect($dbKey);

            $messages = DB::connection($dbKey)
                ->table($table)
                ->where($colStatus, 1)
                ->where(function ($query) use ($colSendAt) {
                    $query->whereNull($colSendAt)
                          ->orWhere($colSendAt, '<=', now());
                })
                ->get();

            if ($messages->isEmpty()) {
                Log::info("[Poll] {$conn->name} gönderilecek mesaj yok");
                return;
            }

            $sessionId = $conn->getSessionId();
            $connector = ConnectorRegistry::make('whatsapp', $sessionId);

            foreach ($messages as $msg) {
                try {
                    $msgArray = (array) $msg;
                    $files    = [];
                    $rawFile  = $msgArray[$colFile] ?? null;
                    $to       = $msgArray[$colTo] ?? null;
                    $message  = $msgArray[$colMessage] ?? '';

                    if (!empty($rawFile)) {
                        if (is_array($rawFile)) {
                            $files = $rawFile;
                        } else {
                            $decoded = json_decode($rawFile, true);
                            if (is_array($decoded)) {
                                $files = $decoded;
                            } elseif (is_string($rawFile) && file_exists($rawFile)) {
                                $files = [$rawFile];
                            }
                        }
                    }

                    if (empty($files)) {
                        $result = $connector->send($to, $message, null);
                    } else {
                        $fileData = $this->resolveFileBase64($files[0]);

                        if ($fileData === null) {
                            Log::warning("[Poll] İlk dosya çözülemedi, atlandı", ['id' => $msg->id, 'file' => $files[0]]);
                            continue;
                        }

                        Log::info("[Poll] Dosya gönderiliyor", ['id' => $msg->id, 'filename' => $fileData['filename']]);
                        $result = $connector->send($to, $message, $fileData);

                        if ($result['success'] ?? false) {
                            foreach (array_slice($files, 1) as $extraFile) {
                                $extraData = $this->resolveFileBase64($extraFile);
                                if ($extraData === null) {
                                    Log::warning("[Poll] Ek dosya çözülemedi, atlandı", ['id' => $msg->id, 'file' => $extraFile]);
                                    continue;
                                }
                                Log::info("[Poll] Ek dosya gönderiliyor", ['id' => $msg->id, 'filename' => $extraData['filename']]);
                                $connector->send($to, '', $extraData);
                            }
                        }
                    }

                    if ($result['success'] ?? false) {
                        DB::connection($dbKey)
                            ->table($table)
                            ->where('id', $msg->id)
                            ->update([
                                $colStatus => 0,
                                $colSentAt => now(),
                            ]);

                        Log::info("[Poll] Mesaj gönderildi", ['id' => $msg->id, 'to' => $to]);
                    } else {
                        Log::warning("[Poll] Mesaj gönderilemedi", ['id' => $msg->id, 'result' => $result]);
                    }
                } catch (\Exception $e) {
                    Log::error("[Poll] Mesaj hatası: " . $e->getMessage(), ['id' => $msg->id]);
                }
            }
        } catch (\Exception $e) {
            Log::error("[Poll] Hata: " . $e->getMessage(), ['connection' => $conn->name]);
        }
    }

    private function resolveFileBase64(string $file): ?array
    {
        $candidates = [];

        if (preg_match('/^[A-Za-z]:[\\\\\/]/', $file)) {
            $candidates[] = $file;
        } elseif (str_starts_with($file, 'http')) {
            $relative     = preg_replace('#^.*/storage/#', '', $file);
            $candidates[] = storage_path('app/public/' . $relative);
        } else {
            $candidates[] = storage_path('app/public/' . $file);
            $candidates[] = public_path($file);
            $basename     = basename($file);
            $candidates[] = storage_path('app/public/whatsapp-files/' . $basename);
            $candidates[] = storage_path('app/public/uploads/' . $basename);
        }

        $localPath = null;
        foreach ($candidates as $candidate) {
            if (file_exists($candidate)) {
                $localPath = $candidate;
                break;
            }
        }

        if (!$localPath) {
            Log::warning("[Poll] Dosya bulunamadı", [
                'file'       => $file,
                'denenenler' => $candidates,
            ]);
            return null;
        }

        $ext      = strtolower(pathinfo($localPath, PATHINFO_EXTENSION));
        $mimetype = match($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'gif'         => 'image/gif',
            'webp'        => 'image/webp',
            'pdf'         => 'application/pdf',
            'mp4'         => 'video/mp4',
            'mp3'         => 'audio/mpeg',
            'ogg'         => 'audio/ogg',
            'zip'         => 'application/zip',
            'doc'         => 'application/msword',
            'docx'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls'         => 'application/vnd.ms-excel',
            'xlsx'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            default       => 'application/octet-stream',
        };

        return [
            'base64'   => base64_encode(file_get_contents($localPath)),
            'mimetype' => $mimetype,
            'filename' => basename($localPath),
        ];
    }
}
