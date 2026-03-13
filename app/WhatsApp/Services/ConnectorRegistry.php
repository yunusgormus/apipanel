<?php

namespace App\WhatsApp\Services;

use App\WhatsApp\Connectors\Contracts\ConnectorInterface;
use InvalidArgumentException;

class ConnectorRegistry
{
    private static array $connectors = [];

    public static function register(string $name, string $class): void
    {
        static::$connectors[$name] = $class;
    }

    public static function make(string $name, string $tenantId): ConnectorInterface
    {
        if (!isset(static::$connectors[$name])) {
            throw new InvalidArgumentException("Connector bulunamadı: {$name}");
        }

        $class = static::$connectors[$name];
        return new $class($tenantId);
    }

    public static function all(): array
    {
        return array_keys(static::$connectors);
    }

    public static function has(string $name): bool
    {
        return isset(static::$connectors[$name]);
    }
}
