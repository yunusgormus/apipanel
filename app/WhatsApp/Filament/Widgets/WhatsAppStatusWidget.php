<?php

namespace App\WhatsApp\Filament\Widgets;

use App\WhatsApp\Models\Connection;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WhatsAppStatusWidget extends BaseWidget
{
    protected static ?int $sort = 10;
    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        $connections = Connection::select('id', 'name', 'whatsapp_number', 'whatsapp_status', 'updated_at')->get();

        return $connections->map(function ($conn) {
            return Stat::make($conn->name, match($conn->whatsapp_status) {
                    'connected'    => 'Bağlı ✓',
                    'connecting'   => 'Bağlanıyor...',
                    'disconnected' => 'Bağlı Değil',
                    default        => 'Bilinmiyor',
                })
                ->description($conn->whatsapp_number ?? 'Numara yok')
                ->descriptionIcon(match($conn->whatsapp_status) {
                    'connected'    => 'heroicon-m-check-circle',
                    'connecting'   => 'heroicon-m-arrow-path',
                    'disconnected' => 'heroicon-m-x-circle',
                    default        => 'heroicon-m-question-mark-circle',
                })
                ->color(match($conn->whatsapp_status) {
                    'connected'    => 'success',
                    'connecting'   => 'warning',
                    'disconnected' => 'danger',
                    default        => 'gray',
                });
        })->toArray();
    }
}
