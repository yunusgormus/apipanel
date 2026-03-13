<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Connection;
use App\Models\WhatsAppSession;
use Filament\Notifications\Notification;
use Filament\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function whatsapp(Request $request)
    {
        Log::info("[Webhook RAW]", $request->all());

        $event    = $request->input('event');
        $data     = $request->input('data');
        $tenantId = $data['tenant_id'] ?? null;

        Log::info("[Webhook] {$event}", $data ?? []);

        match ($event) {
            'qr.updated'           => $this->handleQr($tenantId, $data),
            'session.connected'    => $this->handleConnected($tenantId, $data),
            'session.disconnected' => $this->handleDisconnected($tenantId),
            default                => null,
        };

        return response()->json(['success' => true]);
    }

    private function handleQr(string $tenantId, array $data): void
    {
        if (str_starts_with($tenantId, 'connection_')) {
            $connectionId = str_replace('connection_', '', $tenantId);
            Connection::where('id', $connectionId)->update([
                'qr_code'         => $data['qr_base64'] ?? null,
                'whatsapp_status' => 'connecting',
            ]);
        }

        WhatsAppSession::updateOrCreate(
            ['tenant_id' => $tenantId],
            ['status' => 'connecting']
        );
    }

    private function handleConnected(string $tenantId, array $data): void
    {
        $phone = $data['phone'] ?? null;

        if (str_starts_with($tenantId, 'connection_')) {
            $connectionId = str_replace('connection_', '', $tenantId);
            $connection   = Connection::find($connectionId);

            if ($connection) {
                $connection->update([
                    'qr_code'         => null,
                    'whatsapp_status' => 'connected',
                    'whatsapp_number' => $phone,
                ]);

                // Filament bildirimi — tüm kullanıcılara gönder
                Notification::make()
                    ->title('✅ WhatsApp Bağlandı')
                    ->body("**{$connection->name}** bağlantısı aktif.\nNumara: {$phone}")
                    ->success()
                    ->actions([
                        Action::make('view')
                            ->label('Bağlantıya Git')
                            ->url(route('filament.admin.resources.connections.index'))
                            ->button(),
                    ])
                    ->broadcast(\App\Models\User::all())
                    ->sendToDatabase(\App\Models\User::all());
            }
        }

        WhatsAppSession::updateOrCreate(
            ['tenant_id' => $tenantId],
            [
                'phone'             => $phone,
                'status'            => 'connected',
                'last_connected_at' => now(),
            ]
        );
    }

    private function handleDisconnected(string $tenantId): void
    {
        if (str_starts_with($tenantId, 'connection_')) {
            $connectionId = str_replace('connection_', '', $tenantId);
            $connection   = Connection::find($connectionId);

            if ($connection) {
                $connection->update([
                    'whatsapp_status' => 'disconnected',
                ]);

                Notification::make()
                    ->title('⚠️ WhatsApp Bağlantısı Kesildi')
                    ->body("**{$connection->name}** bağlantısı kesildi.")
                    ->warning()
                    ->broadcast(\App\Models\User::all())
                    ->sendToDatabase(\App\Models\User::all());
            }
        }

        WhatsAppSession::where('tenant_id', $tenantId)
            ->update(['status' => 'disconnected']);
    }
}