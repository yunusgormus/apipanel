<?php

namespace App\Providers;

use App\WhatsApp\Connectors\WhatsAppConnector;
use App\WhatsApp\Services\ConnectorRegistry;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        ConnectorRegistry::register('whatsapp', WhatsAppConnector::class);
    }
}