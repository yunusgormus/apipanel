<?php

namespace App\WhatsApp\Filament\Resources\Connections\Pages;

use App\WhatsApp\Filament\Resources\Connections\ConnectionResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CreateConnection extends CreateRecord
{
    protected static string $resource = ConnectionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id']       = $data['tenant_id'] ?? null;
        $data['whatsapp_status'] = 'disconnected';
        return $data;
    }

    protected function afterCreate(): void
    {
        $record    = $this->getRecord();
        $sessionId = $record->getSessionId();

        try {
            $response = Http::timeout(10)->post(config('services.whatsapp.url') . '/api/session/start', [
                'tenant_id' => $sessionId,
            ]);

            if ($response->successful()) {
                Log::info("[CreateConnection] Session başlatıldı: {$sessionId}");
            } else {
                Log::warning("[CreateConnection] Session başlatılamadı: {$sessionId}", $response->json());
            }
        } catch (\Exception $e) {
            Log::error("[CreateConnection] Session start hatası: {$e->getMessage()}");
        }
    }
}