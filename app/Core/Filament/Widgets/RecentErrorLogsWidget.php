<?php

namespace App\Core\Filament\Widgets;

use App\WhatsApp\Models\WhatsappMessage;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentErrorLogsWidget extends BaseWidget
{
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 'full';
    protected static ?string $heading = 'Son Başarısız Mesajlar';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                WhatsappMessage::where('m_status', 2)
                    ->orderByDesc('m_created_at')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('m_to')
                    ->label('Alıcı')
                    ->icon('heroicon-m-phone')
                    ->searchable(),

                Tables\Columns\TextColumn::make('m_message')
                    ->label('Mesaj')
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->m_message),

                Tables\Columns\TextColumn::make('m_status')
                    ->label('Durum')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match((int) $state) {
                        0       => 'Bekliyor',
                        1       => 'Başarılı',
                        2       => 'Başarısız',
                        default => 'Bilinmiyor',
                    })
                    ->color(fn ($state) => match((int) $state) {
                        0       => 'warning',
                        1       => 'success',
                        2       => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('m_created_at')
                    ->label('Tarih')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->paginated(false);
    }
}
