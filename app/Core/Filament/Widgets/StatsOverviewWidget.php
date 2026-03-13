<?php

namespace App\Core\Filament\Widgets;

use App\WhatsApp\Models\Connection;
use App\WhatsApp\Models\WhatsappMessage;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;
    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        $totalConnections   = Connection::count();
        $activeConnections  = Connection::where('is_active', true)->count();
        $passiveConnections = Connection::where('is_active', false)->count();

        $todayMessages   = WhatsappMessage::whereDate('m_created_at', today())->count();
        $successMessages = WhatsappMessage::where('m_status', 1)->count();
        $failedMessages  = WhatsappMessage::where('m_status', 2)->count();
        $totalMessages   = WhatsappMessage::count();

        $successRate = $totalMessages > 0
            ? round(($successMessages / $totalMessages) * 100, 1)
            : 0;

        return [
            Stat::make('Toplam Bağlantı', $totalConnections)
                ->description('Kayıtlı tüm bağlantılar')
                ->descriptionIcon('heroicon-m-link')
                ->color('primary'),

            Stat::make('Aktif Bağlantılar', $activeConnections)
                ->description($passiveConnections . ' pasif bağlantı var')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('Bugün Gönderilen', $todayMessages)
                ->description('Mesaj')
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color('info'),

            Stat::make('Başarı Oranı', '%' . $successRate)
                ->description($failedMessages . ' başarısız mesaj')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color($successRate >= 80 ? 'success' : ($successRate >= 50 ? 'warning' : 'danger')),
        ];
    }
}
