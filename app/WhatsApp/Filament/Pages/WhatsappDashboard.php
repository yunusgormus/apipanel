<?php

namespace App\WhatsApp\Filament\Pages;

use Filament\Pages\Page;

class WhatsappDashboard extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.whatsapp-dashboard';
}
