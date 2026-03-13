<?php

namespace App\WhatsApp\Filament\Resources\MessageLog;

use App\WhatsApp\Models\Connection;
use App\WhatsApp\Models\WhatsappMessage;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;

class MessageLogResource extends Resource
{
    protected static ?string $model = WhatsappMessage::class;

    protected static string|\UnitEnum|null $navigationGroup = 'WhatsApp API';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Mesaj Kuyruğu';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Mesaj';

    protected static ?string $pluralModelLabel = 'Mesajlar';

    private static function getActiveConnection(): ?Connection
    {
        $id = session('active_connection_id');
        if ($id) {
            return Connection::find($id);
        }
        return Connection::where('is_active', true)->first();
    }

    private static function getColMap(): array
    {
        $conn = static::getActiveConnection();
        $map  = $conn?->column_map ?? [];
        if (is_string($map)) {
            $map = json_decode($map, true) ?? [];
        }
        return $map;
    }

    private static function col(string $key): string
    {
        $defaults = [
            'to'      => 'm_to',
            'message' => 'm_message',
            'file'    => 'm_file',
            'status'  => 'm_status',
            'send_at' => 'm_send_at',
            'sent_at' => 'm_sent_at',
        ];

        $map = static::getColMap();

        if (isset($map[$key])) return $map[$key];
        if ($key === 'to' && isset($map['receiver'])) return $map['receiver'];
        if ($key === 'send_at' && isset($map['scheduled_at'])) return $map['scheduled_at'];

        return $defaults[$key] ?? $key;
    }

    public static function form(Schema $form): Schema
    {
        $colTo      = static::col('to');
        $colMessage = static::col('message');
        $colFile    = static::col('file');
        $colStatus  = static::col('status');
        $colSendAt  = static::col('send_at');

        return $form->schema([
            TextInput::make($colTo)
                ->label('Alıcı Numara')
                ->placeholder('905321234567')
                ->required(),

            Textarea::make($colMessage)
                ->label('Mesaj')
                ->rows(4)
                ->nullable(),

            FileUpload::make($colFile)
                ->label('Dosyalar')
                ->disk('public')
                ->directory('whatsapp-files')
                ->acceptedFileTypes(['image/*', 'application/pdf', 'video/*', 'audio/*'])
                ->maxSize(51200)
                ->multiple()
                ->reorderable()
                ->nullable(),

            Select::make($colStatus)
                ->label('Durum')
                ->options([
                    0 => 'Bekliyor',
                    1 => 'Otomatik Gönderilecek',
                    2 => 'Manuel Gönderim',
                ])
                ->default(0)
                ->required(),

            DateTimePicker::make($colSendAt)
                ->label('Gönderim Zamanı')
                ->helperText('Boş bırakırsan hemen gönderilir')
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $colTo      = static::col('to');
        $colMessage = static::col('message');
        $colFile    = static::col('file');
        $colStatus  = static::col('status');
        $colSendAt  = static::col('send_at');
        $colSentAt  = static::col('sent_at');

        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable()
                    ->width(60),

                TextColumn::make($colStatus)
                    ->label('Durum')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => match ((int) $state) {
                        0       => 'Bekliyor',
                        1       => 'Otomatik Gönderilecek',
                        2       => 'Manuel Gönderim',
                        default => 'Bilinmiyor',
                    })
                    ->color(fn ($state): string => match ((int) $state) {
                        0       => 'gray',
                        1       => 'warning',
                        2       => 'info',
                        default => 'gray',
                    }),

                TextColumn::make($colTo)
                    ->label('Alıcı')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-o-phone')
                    ->weight('bold'),

                TextColumn::make($colMessage)
                    ->label('Mesaj')
                    ->limit(80)
                    ->searchable()
                    ->wrap(),

                TextColumn::make($colFile)
                    ->label('Dosyalar')
                    ->formatStateUsing(fn ($state): string =>
                        is_array($state) ? count($state) . ' dosya' : ($state ? '1 dosya' : '—')
                    )
                    ->placeholder('—')
                    ->icon('heroicon-o-paper-clip')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make($colSendAt)
                    ->label('Gönderilecek Zaman')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->placeholder('—')
                    ->icon('heroicon-o-clock'),

                TextColumn::make($colSentAt)
                    ->label('Gönderildi')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->placeholder('—')
                    ->icon('heroicon-o-check-circle'),
            ])
            ->filters([
                SelectFilter::make($colStatus)
                    ->label('Durum')
                    ->options([
                        0 => 'Bekliyor',
                        1 => 'Otomatik Gönderilecek',
                        2 => 'Manuel Gönderim',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Düzenle')
                    ->slideOver()
                    ->modalWidth('lg'),
                DeleteAction::make()->label('Sil'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc')
            ->striped()
            ->poll('1s');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMessageLogs::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}