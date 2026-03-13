<?php

namespace App\WhatsApp\Filament\Resources\Connections\Schemas;

use App\Core\Models\Tenant;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;

class ConnectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tenant_id')
                    ->label('Firma')
                    ->options(fn () => Tenant::orderBy('name')->pluck('name', 'id'))
                    ->required()
                    ->searchable(),

                TextInput::make('name')
                    ->label('Bağlantı Adı')
                    ->required(),

                Select::make('db_driver')
                    ->label('Veritabanı Tipi')
                    ->options([
                        'mysql'  => 'MySQL',
                        'pgsql'  => 'PostgreSQL',
                        'sqlsrv' => 'SQL Server',
                        'oracle' => 'Oracle',
                    ])
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn ($set) => $set('db_port', null)),

                TextInput::make('db_host')
                    ->label('Host')
                    ->required()
                    ->placeholder('127.0.0.1'),

                TextInput::make('db_port')
                    ->label('Port')
                    ->required()
                    ->numeric()
                    ->default(fn ($get) => match($get('db_driver')) {
                        'mysql'  => 3306,
                        'pgsql'  => 5432,
                        'sqlsrv' => 1433,
                        'oracle' => 1521,
                        default  => 3306,
                    }),

                TextInput::make('db_name')
                    ->label('Veritabanı Adı')
                    ->required(),

                TextInput::make('db_username')
                    ->label('Kullanıcı Adı')
                    ->required(),

                TextInput::make('db_password')
                    ->label('Şifre')
                    ->password()
                    ->nullable(),

                TextInput::make('db_table')
                    ->label('Hedef Tablo')
                    ->required()
                    ->placeholder('orders'),

                Fieldset::make('Kolon Eşleştirme')
                    ->schema([
                        TextInput::make('column_map.to')
                            ->label('Alıcı Numarası')
                            ->placeholder('Varsayılan: m_to')
                            ->nullable(),

                        TextInput::make('column_map.message')
                            ->label('Mesaj')
                            ->placeholder('Varsayılan: m_message')
                            ->nullable(),

                        TextInput::make('column_map.file')
                            ->label('Dosya')
                            ->placeholder('Varsayılan: m_file')
                            ->nullable(),

                        TextInput::make('column_map.status')
                            ->label('Durum')
                            ->placeholder('Varsayılan: m_status')
                            ->nullable(),

                        TextInput::make('column_map.send_at')
                            ->label('Gönderim Zamanı')
                            ->placeholder('Varsayılan: m_send_at')
                            ->nullable(),

                        TextInput::make('column_map.sent_at')
                            ->label('Gönderildi Zamanı')
                            ->placeholder('Varsayılan: m_sent_at')
                            ->nullable(),

                        KeyValue::make('column_map.extra')
                            ->label('Ek Kolonlar')
                            ->keyLabel('Sistem Adı')
                            ->valueLabel('DB Kolon Adı')
                            ->addActionLabel('+ Kolon Ekle')
                            ->nullable()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                TextInput::make('poll_interval_sec')
                    ->label('Kontrol Aralığı (saniye)')
                    ->numeric()
                    ->default(60),

                TextInput::make('whatsapp_number')
                    ->label('WhatsApp Numarası')
                    ->placeholder('+905321234567')
                    ->nullable(),

                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }
}