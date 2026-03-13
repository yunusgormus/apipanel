<?php

namespace App\WhatsApp\Connectors;

use Illuminate\Support\Facades\Http;

class WhatsAppClient
{
    private string $baseUrl;
    private string $token;

    public function __construct()
    {
        $this->baseUrl = config('services.whatsapp.url', env('NODE_SERVICE_URL', 'http://127.0.0.1:3000'));
        $this->token   = config('services.whatsapp.token', env('NODE_INTERNAL_TOKEN', 'supersecrettoken123'));
    }

    private function headers(): array
    {
        return [
            'Authorization' => "Bearer {$this->token}",
            'Content-Type'  => 'application/json',
        ];
    }

    public function startSession(string $tenantId): array
    {
        $response = Http::withHeaders($this->headers())
            ->post("{$this->baseUrl}/api/session/start", [
                'tenant_id' => $tenantId,
            ]);

        return $response->json();
    }

    public function getStatus(string $tenantId): array
    {
        $response = Http::withHeaders($this->headers())
            ->get("{$this->baseUrl}/api/session/{$tenantId}/status");

        return $response->json();
    }

    public function sendMessage(string $tenantId, string $to, string $message, ?array $fileData = null): array
    {
        $payload = [
            'tenant_id' => $tenantId,
            'to'        => $to,
            'message'   => $message,
        ];

        if ($fileData && isset($fileData['base64'])) {
            $payload['file_base64']   = $fileData['base64'];
            $payload['file_mimetype'] = $fileData['mimetype'];
            $payload['file_filename'] = $fileData['filename'];
        }

        $response = Http::withHeaders($this->headers())
            ->timeout(60)
            ->post("{$this->baseUrl}/api/send", $payload);

        return $response->json() ?? [];
    }

    public function restartSession(string $tenantId): array
    {
        $response = Http::withHeaders($this->headers())
            ->post("{$this->baseUrl}/api/session/{$tenantId}/restart");

        return $response->json();
    }

    public function destroySession(string $tenantId): array
    {
        $response = Http::withHeaders($this->headers())
            ->delete("{$this->baseUrl}/api/session/{$tenantId}");

        return $response->json();
    }

    public function health(): array
    {
        $response = Http::withHeaders($this->headers())
            ->get("{$this->baseUrl}/health");

        return $response->json();
    }
}
