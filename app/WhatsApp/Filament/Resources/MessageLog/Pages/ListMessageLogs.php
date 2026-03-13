<?php

namespace App\WhatsApp\Filament\Resources\MessageLog\Pages;

use App\WhatsApp\Models\Connection;
use App\WhatsApp\Models\WhatsappMessage;
use App\WhatsApp\Filament\Resources\MessageLog\MessageLogResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ListMessageLogs extends ListRecords
{
    protected static string $resource = MessageLogResource::class;

    public ?int $activeConnectionId = null;
    private ?Connection $activeConn = null;
    protected string $pollingInterval = '1s';

    public function mount(): void
    {
        parent::mount();

        $first = Connection::where('is_active', true)->first();
        if ($first) {
            $this->activeConnectionId = $first->id;
            $this->activeConn         = $first;
            $this->switchConnection($first);
        }
    }

    public function getTabs(): array
    {
        $connections = Connection::where('is_active', true)->orderBy('name')->get();

        $tabs = [];
        foreach ($connections as $conn) {
            $tabs['conn_' . $conn->id] = Tab::make($conn->name)
                ->badge($this->getMessageCount($conn))
                ->badgeColor('warning');
        }

        return $tabs;
    }

    public function getActiveTab(): string
    {
        if ($this->activeConnectionId) {
            return 'conn_' . $this->activeConnectionId;
        }
        $first = Connection::where('is_active', true)->first();
        return $first ? 'conn_' . $first->id : 'conn_0';
    }

    public function updatedActiveTab(): void
    {
        parent::updatedActiveTab();

        $id   = (int) str_replace('conn_', '', $this->activeTab);
        $conn = Connection::find($id);
        if ($conn) {
            $this->activeConnectionId = $id;
            $this->activeConn         = $conn;
            $this->switchConnection($conn);
        }
    }

    private function switchConnection(Connection $conn): void
    {
        config([
            'database.connections.tenant' => [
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

        DB::purge('tenant');
        DB::reconnect('tenant');
        session(['active_connection_id' => $conn->id]);

        $table = $conn->db_table ?: 'whatsapp_messages';
        WhatsappMessage::$staticTable = $table;
    }

    private function getMessageCount(Connection $conn): string
    {
        try {
            config([
                'database.connections.badge_' . $conn->id => [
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

            $table  = $conn->db_table ?: 'whatsapp_messages';
            $colMap = $conn->column_map ?? [];
            if (is_string($colMap)) {
                $colMap = json_decode($colMap, true) ?? [];
            }
            $colStatus = $colMap['status'] ?? 'm_status';

            $count = DB::connection('badge_' . $conn->id)->table($table)->where($colStatus, 1)->count();

            return $count > 0 ? (string) $count : '';
        } catch (\Exception $e) {
            return '';
        }
    }

    protected function getTableQuery(): Builder
    {
        $id   = $this->activeTab ? (int) str_replace('conn_', '', $this->activeTab) : $this->activeConnectionId;
        $conn = Connection::find($id);

        if ($conn) {
            $this->activeConnectionId = $conn->id;
            $this->activeConn         = $conn;
            $this->switchConnection($conn);
        }

        $colMap = $conn?->column_map ?? [];
        if (is_string($colMap)) $colMap = json_decode($colMap, true) ?? [];
        $colStatus = $colMap['status'] ?? 'm_status';

        return WhatsappMessage::on('tenant')
            ->newQuery()
            ->orderByRaw("FIELD({$colStatus}, 2, 1, 0)")
            ->orderBy('id', 'desc');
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
            Log::warning("[Poll] Dosya bulunamadı", ['file' => $file, 'denenenler' => $candidates]);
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

    protected function getHeaderActions(): array
    {
        return [
            Action::make('send_now')
                ->label('Hemen Gönder')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Bekleyen Mesajları Gönder')
                ->modalDescription('m_status=2 olan tüm mesajlar şimdi gönderilecek. Devam edilsin mi?')
                ->action(function (): void {
                    if (!$this->activeConnectionId) {
                        Notification::make()->title('Bağlantı seçilmedi')->danger()->send();
                        return;
                    }

                    $connection = Connection::find($this->activeConnectionId);
                    if (!$connection || $connection->whatsapp_status !== 'connected') {
                        Notification::make()->title('WhatsApp bağlantısı aktif değil')->danger()->send();
                        return;
                    }

                    $this->switchConnection($connection);
                    $table      = $connection->db_table ?: 'whatsapp_messages';
                    $colMap     = $connection->column_map ?? [];
                    $colTo      = $colMap['to']      ?? 'm_to';
                    $colMessage = $colMap['message'] ?? 'm_message';
                    $colFile    = $colMap['file']    ?? 'm_file';
                    $colStatus  = $colMap['status']  ?? 'm_status';
                    $colSentAt  = $colMap['sent_at'] ?? 'm_sent_at';

                    $nodeUrl   = env('NODE_SERVICE_URL', 'http://127.0.0.1:3000');
                    $nodeToken = env('NODE_INTERNAL_TOKEN', 'supersecrettoken123');
                    $sessionId = $connection->getSessionId();

                    $messages = DB::connection('tenant')->table($table)->where($colStatus, 2)->get();

                    if ($messages->isEmpty()) {
                        Notification::make()->title('Gönderilecek mesaj yok')->warning()->send();
                        return;
                    }

                    $sent  = 0;
                    $error = 0;

                    foreach ($messages as $msg) {
                        try {
                            $msgArray = (array) $msg;
                            $to       = $msgArray[$colTo] ?? null;
                            $message  = $msgArray[$colMessage] ?? '';
                            $rawFile  = $msgArray[$colFile] ?? null;
                            $files    = [];

                            if (!empty($rawFile)) {
                                $decoded = json_decode($rawFile, true);
                                if (is_array($decoded)) {
                                    $files = $decoded;
                                } elseif (is_string($rawFile) && $rawFile !== 'null') {
                                    $files = [$rawFile];
                                }
                            }

                            $payload = ['tenant_id' => $sessionId, 'to' => $to, 'message' => $message];

                            if (!empty($files)) {
                                $fileData = $this->resolveFileBase64($files[0]);
                                if ($fileData) {
                                    $payload['file_base64']   = $fileData['base64'];
                                    $payload['file_mimetype'] = $fileData['mimetype'];
                                    $payload['file_filename'] = $fileData['filename'];
                                }
                            }

                            $response = Http::withHeaders([
                                'Authorization' => 'Bearer ' . $nodeToken,
                                'Content-Type'  => 'application/json',
                            ])->timeout(60)->post($nodeUrl . '/api/send', $payload);

                            $result = $response->json();

                            if ($result['success'] ?? false) {
                                if (!empty($files) && count($files) > 1) {
                                    foreach (array_slice($files, 1) as $extraFile) {
                                        $extraData = $this->resolveFileBase64($extraFile);
                                        if ($extraData) {
                                            Http::withHeaders([
                                                'Authorization' => 'Bearer ' . $nodeToken,
                                                'Content-Type'  => 'application/json',
                                            ])->timeout(60)->post($nodeUrl . '/api/send', [
                                                'tenant_id'     => $sessionId,
                                                'to'            => $to,
                                                'message'       => '',
                                                'file_base64'   => $extraData['base64'],
                                                'file_mimetype' => $extraData['mimetype'],
                                                'file_filename' => $extraData['filename'],
                                            ]);
                                        }
                                    }
                                }

                                DB::connection('tenant')->table($table)
                                    ->where('id', $msg->id)
                                    ->update([$colStatus => 0, $colSentAt => now()]);
                                $sent++;
                            } else {
                                Log::warning("[SendNow] Gönderilemedi", ['id' => $msg->id, 'result' => $result]);
                                $error++;
                            }
                        } catch (\Throwable $e) {
                            Log::error("[SendNow] Hata: " . $e->getMessage(), ['id' => $msg->id]);
                            $error++;
                        }
                    }

                    Notification::make()
                        ->title("{$sent} mesaj gönderildi" . ($error > 0 ? ", {$error} gönderilemedi" : '') . ' ✓')
                        ->color($error > 0 ? 'warning' : 'success')
                        ->send();
                }),

            Action::make('randomize_status')
                ->label('90 Mesajı Onayla')
                ->icon('heroicon-o-check-circle')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Mesajları Onayla')
                ->modalDescription('Rastgele 90 mesajın status değeri 1 yapılacak. Devam edilsin mi?')
                ->action(function (): void {
                    if (!$this->activeConnectionId) {
                        Notification::make()->title('Bağlantı seçilmedi')->danger()->send();
                        return;
                    }

                    $conn = Connection::find($this->activeConnectionId);
                    if (!$conn) return;

                    $this->switchConnection($conn);
                    $table     = $conn->db_table ?: 'whatsapp_messages';
                    $colMap    = $conn->column_map ?? [];
                    $colStatus = $colMap['status'] ?? 'm_status';

                    $ids = DB::connection('tenant')
                        ->table($table)
                        ->where($colStatus, '!=', 1)
                        ->inRandomOrder()
                        ->limit(90)
                        ->pluck('id');

                    DB::connection('tenant')->table($table)->whereIn('id', $ids)->update([$colStatus => 1]);

                    Notification::make()->title($ids->count() . ' mesaj onaylandı')->success()->send();
                }),
        ];
    }
}