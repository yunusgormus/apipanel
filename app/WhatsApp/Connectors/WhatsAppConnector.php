<?php

namespace App\WhatsApp\Connectors;

use App\WhatsApp\Connectors\Contracts\ConnectorInterface;

class WhatsAppConnector implements ConnectorInterface
{
    private WhatsAppClient $client;
    private string $tenantId;

    public function __construct(string $tenantId)
    {
        $this->client   = new WhatsAppClient();
        $this->tenantId = $tenantId;
    }

    public function getStatus(): array
    {
        return $this->client->getStatus($this->tenantId);
    }

    public function send(string $to, string $message, ?array $fileData = null): array
    {
        return $this->client->sendMessage($this->tenantId, $to, $message, $fileData);
    }

    public function reconnect(): array
    {
        return $this->client->restartSession($this->tenantId);
    }

    public function disconnect(): array
    {
        return $this->client->destroySession($this->tenantId);
    }

    public function getLogs(): array
    {
        return [];
    }

    public function startSession(): array
    {
        return $this->client->startSession($this->tenantId);
    }
}
