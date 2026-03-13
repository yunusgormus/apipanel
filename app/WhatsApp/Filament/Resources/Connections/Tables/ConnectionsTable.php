<?php

namespace App\WhatsApp\Filament\Resources\Connections\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ConnectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Bağlantı Adı')
                    ->searchable(),

                TextColumn::make('db_driver')
                    ->label('DB Tipi')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'mysql'  => 'info',
                        'pgsql'  => 'purple',
                        'sqlsrv' => 'warning',
                        'oracle' => 'danger',
                        default  => 'gray',
                    }),

                TextColumn::make('db_name')
                    ->label('Veritabanı')
                    ->searchable(),

                TextColumn::make('whatsapp_number')
                    ->label('WhatsApp No')
                    ->placeholder('—')
                    ->copyable(),

                TextColumn::make('whatsapp_status')
                    ->label('WA Durum')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'connected'    => 'success',
                        'connecting'   => 'warning',
                        'disconnected' => 'danger',
                        default        => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'connected'    => 'Bağlı',
                        'connecting'   => 'Bağlanıyor',
                        'disconnected' => 'Bağlı Değil',
                        default        => 'Bilinmiyor',
                    }),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Oluşturulma')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('whatsapp_status')
                    ->label('WA Durum')
                    ->options([
                        'disconnected' => 'Bağlı Değil',
                        'connecting'   => 'Bağlanıyor',
                        'connected'    => 'Bağlı',
                    ]),
            ])
            ->recordActions([
                Action::make('connect')
                    ->label(fn ($record) => $record->whatsapp_status === 'connected' ? 'Yeniden Bağlan' : 'Bağlan')
                    ->icon('heroicon-o-qr-code')
                    ->color(fn ($record) => $record->whatsapp_status === 'connected' ? 'warning' : 'success')
                    ->requiresConfirmation()
                    ->modalHeading(fn ($record) => $record->whatsapp_status === 'connected' ? 'Yeniden Bağlan' : 'WhatsApp Bağlan')
                    ->modalDescription('Session başlatılacak, QR kod oluşacak. Telefonda WhatsApp → Bağlı Cihazlar → QR okutun.')
                    ->action(function ($record): void {
                        try {
                            $nodeUrl   = env('NODE_SERVICE_URL', 'http://127.0.0.1:3000');
                            $nodeToken = env('NODE_INTERNAL_TOKEN', 'supersecrettoken123');
                            $sessionId = $record->getSessionId();

                            if ($record->whatsapp_status === 'connected') {
                                Http::withHeaders([
                                    'Authorization' => 'Bearer ' . $nodeToken,
                                ])->delete($nodeUrl . '/api/session/' . $sessionId);
                            }

                            $record->update([
                                'whatsapp_status'     => 'connecting',
                                'whatsapp_session_id' => $sessionId,
                                'qr_code'             => null,
                            ]);

                            Http::withHeaders([
                                'Authorization' => 'Bearer ' . $nodeToken,
                            ])->post($nodeUrl . '/api/session/start', [
                                'tenant_id' => $sessionId,
                            ]);

                            $qrCode = null;
                            for ($i = 0; $i < 15; $i++) {
                                sleep(1);
                                $record->refresh();
                                if (!empty($record->qr_code)) {
                                    $qrCode = $record->qr_code;
                                    break;
                                }
                            }

                            if ($qrCode) {
                                Notification::make()
                                    ->title('QR Kod Hazır!')
                                    ->body('Aşağıdaki QR kodu telefonunuzla okutun.')
                                    ->success()
                                    ->send();
                            } else {
                                $record->refresh();
                                if ($record->whatsapp_status === 'connected') {
                                    Notification::make()
                                        ->title('Bağlantı sağlandı ✓')
                                        ->success()
                                        ->send();
                                } else {
                                    Notification::make()
                                        ->title('QR bekleniyor...')
                                        ->body('Sayfayı yenileyerek QR Göster butonuna basın.')
                                        ->warning()
                                        ->send();
                                }
                            }
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Hata: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('show_qr')
                    ->label('QR Göster')
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->slideOver()
                    ->modalWidth('sm')
                    ->modalHeading('QR Kodu Tarat')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Kapat')
                    ->visible(fn ($record) => in_array($record->whatsapp_status, ['connecting']) || (!empty($record->qr_code) && $record->whatsapp_status !== 'connected'))
                    ->infolist(fn ($record) => [
                        \Filament\Infolists\Components\ImageEntry::make('qr_code')
                            ->label('Telefonu açın → WhatsApp → Bağlı Cihazlar → QR kodu taratın')
                            ->alignCenter()
                            ->hidden(fn () => empty($record->qr_code))
                            ->extraImgAttributes([
                                'style' => 'width:240px;height:240px;margin:auto;display:block;border-radius:12px;',
                            ]),
                        \Filament\Infolists\Components\TextEntry::make('whatsapp_status')
                            ->label('')
                            ->hidden(fn () => !empty($record->qr_code))
                            ->formatStateUsing(fn () => '⏳ QR kod oluşturuluyor, lütfen bekleyin...')
                            ->color('gray'),
                    ]),

                Action::make('disconnect')
                    ->label('Bağlantı Kes')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Bağlantıyı Kes')
                    ->modalDescription('WhatsApp bağlantısı kesilecek. Devam edilsin mi?')
                    ->visible(fn ($record) => $record->whatsapp_status !== 'disconnected')
                    ->action(function ($record): void {
                        try {
                            $nodeUrl   = env('NODE_SERVICE_URL', 'http://127.0.0.1:3000');
                            $nodeToken = env('NODE_INTERNAL_TOKEN', 'supersecrettoken123');
                            $sessionId = $record->getSessionId();

                            Http::withHeaders([
                                'Authorization' => 'Bearer ' . $nodeToken,
                            ])->delete($nodeUrl . '/api/session/' . $sessionId);

                            $record->update([
                                'whatsapp_status' => 'disconnected',
                                'qr_code'         => null,
                            ]);

                            Notification::make()
                                ->title('Bağlantı kesildi ✓')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Hata: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('test_db')
                    ->label('DB Test')
                    ->icon('heroicon-o-signal')
                    ->color('info')
                    ->action(function ($record): void {
                        try {
                            $record->connectToDatabase();
                            DB::connection('dynamic')->getPdo();

                            Notification::make()
                                ->title('Bağlantı başarılı ✓')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Bağlantı hatası')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('list_tables')
                    ->label('Tabloları Listele')
                    ->icon('heroicon-o-table-cells')
                    ->color('gray')
                    ->modalWidth('lg')
                    ->modalHeading('Veritabanı Tabloları')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Kapat')
                    ->infolist(function ($record) {
                        try {
                            $record->connectToDatabase();
                            $tables     = DB::connection('dynamic')->select('SHOW TABLES');
                            $tableNames = array_map(fn($t) => array_values((array) $t)[0], $tables);

                            return [
                                \Filament\Infolists\Components\TextEntry::make('tables')
                                    ->label('Tablolar (' . count($tableNames) . ' adet)')
                                    ->state(implode("\n", $tableNames))
                                    ->extraAttributes(['style' => 'white-space: pre-line; font-family: monospace; font-size: 14px;']),
                            ];
                        } catch (\Throwable $e) {
                            return [
                                \Filament\Infolists\Components\TextEntry::make('error')
                                    ->label('Hata')
                                    ->state($e->getMessage())
                                    ->color('danger'),
                            ];
                        }
                    })
                    ->action(fn () => null),

                Action::make('send_message')
                    ->label('Mesaj Test')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->modalWidth('lg')
                    ->modalHeading('Mesaj Gönder')
                    ->modalSubmitActionLabel('Gönder')
                    ->form([
                        \Filament\Forms\Components\TextInput::make('custom_to')
                            ->label('Alıcı Numara')
                            ->placeholder('905321234567')
                            ->helperText('Birden fazla numara için virgülle ayırın')
                            ->required(),

                        \Filament\Forms\Components\Textarea::make('message')
                            ->label('Mesaj')
                            ->required()
                            ->rows(4),

                        \Filament\Forms\Components\FileUpload::make('files')
                            ->label('Dosyalar')
                            ->disk('public')
                            ->directory('whatsapp-files')
                            ->multiple()
                            ->nullable(),
                    ])
                    ->action(function ($record, array $data): void {
                        try {
                            $nodeUrl   = env('NODE_SERVICE_URL', 'http://127.0.0.1:3000');
                            $nodeToken = env('NODE_INTERNAL_TOKEN', 'supersecrettoken123');
                            $sessionId = $record->getSessionId();

                            $recipients = [];
                            foreach (explode(',', $data['custom_to']) as $num) {
                                $num = trim($num);
                                if ($num) $recipients[] = $num;
                            }

                            if (empty($recipients)) {
                                Notification::make()
                                    ->title('En az bir alıcı gir')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            $files = $data['files'] ?? [];
                            $sent  = 0;
                            $error = 0;

                            foreach ($recipients as $to) {
                                try {
                                    if (empty($files)) {
                                        $response = Http::withHeaders([
                                            'Authorization' => 'Bearer ' . $nodeToken,
                                        ])->post($nodeUrl . '/api/send', [
                                            'tenant_id' => $sessionId,
                                            'to'        => $to,
                                            'message'   => $data['message'],
                                        ]);

                                        if ($response->json()['success'] ?? false) {
                                            $sent++;
                                        } else {
                                            $error++;
                                        }
                                    } else {
                                        $firstFile = storage_path('app/public/' . $files[0]);
                                        $response  = Http::withHeaders([
                                            'Authorization' => 'Bearer ' . $nodeToken,
                                        ])->post($nodeUrl . '/api/send', [
                                            'tenant_id'     => $sessionId,
                                            'to'            => $to,
                                            'message'       => $data['message'],
                                            'file_base64'   => base64_encode(file_get_contents($firstFile)),
                                            'file_mimetype' => mime_content_type($firstFile),
                                            'file_filename' => basename($firstFile),
                                        ]);

                                        if ($response->json()['success'] ?? false) {
                                            foreach (array_slice($files, 1) as $file) {
                                                $filePath = storage_path('app/public/' . $file);
                                                Http::withHeaders([
                                                    'Authorization' => 'Bearer ' . $nodeToken,
                                                ])->post($nodeUrl . '/api/send', [
                                                    'tenant_id'     => $sessionId,
                                                    'to'            => $to,
                                                    'message'       => '',
                                                    'file_base64'   => base64_encode(file_get_contents($filePath)),
                                                    'file_mimetype' => mime_content_type($filePath),
                                                    'file_filename' => basename($filePath),
                                                ]);
                                            }
                                            $sent++;
                                        } else {
                                            $error++;
                                        }
                                    }
                                } catch (\Throwable) {
                                    $error++;
                                }
                            }

                            Notification::make()
                                ->title("{$sent} mesaj gönderildi" . ($error > 0 ? ", {$error} gönderilemedi" : '') . ' ✓')
                                ->color($error > 0 ? 'warning' : 'success')
                                ->send();

                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Mesaj gönderme hatası')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                EditAction::make()->label('Düzenle'),
                DeleteAction::make()->label('Sil'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}