<?php

namespace App\WhatsApp\Connectors\Contracts;

interface ConnectorInterface
{
    public function getStatus(): array;
    public function send(string $to, string $message): array;
    public function reconnect(): array;
    public function disconnect(): array;
    public function getLogs(): array;
    public function startSession(): array;
}
