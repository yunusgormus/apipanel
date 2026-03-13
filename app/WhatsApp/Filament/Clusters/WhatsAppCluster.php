<?php

namespace App\WhatsApp\Filament\Clusters;

use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;

class WhatsAppCluster extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?string $navigationLabel = 'WhatsApp API';

    protected static ?string $slug = 'whats-app';

    protected static ?int $navigationSort = 1;
}
