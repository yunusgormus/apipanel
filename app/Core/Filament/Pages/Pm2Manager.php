<?php

namespace App\Core\Filament\Pages;

use Filament\Pages\Page;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action as TableAction;

class Pm2Manager extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-server';
    protected static ?string $navigationLabel = 'PM2 Servisler';
    protected static string|\UnitEnum|null $navigationGroup = 'WhatsApp API';
    protected static ?int $navigationSort = 99;
    protected string $view = 'filament.pages.pm2-manager';

    private string $pm2 = 'C:/laragon/bin/nodejs/node-v22/pm2.cmd';

    private function fetchProcesses(): array
    {
        $output = [];
        exec("\"{$this->pm2}\" jlist 2>&1", $output);
        $json = implode('', $output);

        try {
            $processes = json_decode($json, true);
            if (!is_array($processes)) return [];

            return array_map(fn($p) => [
                'id'       => (string) ($p['pm_id'] ?? '-'),
                'name'     => $p['name'] ?? '-',
                'mode'     => $p['pm2_env']['exec_mode'] ?? '-',
                'pid'      => (string) ($p['pid'] ?? '-'),
                'status'   => $p['pm2_env']['status'] ?? 'unknown',
                'cpu'      => ($p['monit']['cpu'] ?? 0) . '%',
                'memory'   => round(($p['monit']['memory'] ?? 0) / 1024 / 1024, 1) . ' MB',
                'restarts' => (string) ($p['pm2_env']['restart_time'] ?? 0),
            ], $processes);
        } catch (\Exception $e) {
            return [];
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn() => collect($this->fetchProcesses()))
            ->columns([
                TextColumn::make('id')->label('ID'),
                TextColumn::make('name')->label('Servis Adı')->weight('bold'),
                TextColumn::make('mode')->label('Mod'),
                TextColumn::make('pid')->label('PID'),
                TextColumn::make('status')
                    ->label('Durum')
                    ->badge()
                    ->color(fn(string $state) => match($state) {
                        'online'  => 'success',
                        'stopped' => 'danger',
                        'errored' => 'danger',
                        default   => 'warning',
                    }),
                TextColumn::make('cpu')->label('CPU'),
                TextColumn::make('memory')->label('Bellek'),
                TextColumn::make('restarts')->label('↺'),
            ])
            ->actions([
                TableAction::make('restart')
                    ->label('Yeniden Başlat')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->action(function (array $record) {
                        exec("\"{$this->pm2}\" restart \"{$record['name']}\" 2>&1", $out, $code);
                        $code === 0
                            ? Notification::make()->title("🔄 {$record['name']} yeniden başlatıldı")->success()->send()
                            : Notification::make()->title("❌ Hata")->danger()->send();
                    }),

                TableAction::make('stop')
                    ->label('Durdur')
                    ->icon('heroicon-o-stop')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (array $record) {
                        exec("\"{$this->pm2}\" stop \"{$record['name']}\" 2>&1");
                        Notification::make()->title("⏹ {$record['name']} durduruldu")->warning()->send();
                    }),

                TableAction::make('start')
                    ->label('Başlat')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->action(function (array $record) {
                        exec("\"{$this->pm2}\" start \"{$record['name']}\" 2>&1", $out, $code);
                        $code === 0
                            ? Notification::make()->title("▶ {$record['name']} başlatıldı")->success()->send()
                            : Notification::make()->title("❌ Hata")->danger()->send();
                    }),
            ])
            ->striped()
            ->paginated(false);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('startAll')
                ->label('Tümünü Başlat')
                ->icon('heroicon-o-play')
                ->color('success')
                ->action(function () {
                    $ecosystem = 'C:/laragon/www/apipanel/ecosystem.config.cjs';
                    exec("\"{$this->pm2}\" start \"{$ecosystem}\" 2>&1", $out, $code);
                    $code === 0
                        ? Notification::make()->title('✅ Tüm servisler başlatıldı')->success()->send()
                        : Notification::make()->title('❌ Başlatma hatası')->body(implode("\n", $out))->danger()->send();
                }),

            Action::make('restartAll')
                ->label('Tümünü Yeniden Başlat')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->action(function () {
                    exec("\"{$this->pm2}\" restart all 2>&1", $out, $code);
                    $code === 0
                        ? Notification::make()->title('🔄 Tüm servisler yeniden başlatıldı')->success()->send()
                        : Notification::make()->title('❌ Hata')->danger()->send();
                }),

            Action::make('stopAll')
                ->label('Tümünü Durdur')
                ->icon('heroicon-o-stop')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function () {
                    exec("\"{$this->pm2}\" stop all 2>&1", $out, $code);
                    $code === 0
                        ? Notification::make()->title('⏹ Tüm servisler durduruldu')->warning()->send()
                        : Notification::make()->title('❌ Hata')->danger()->send();
                }),
        ];
    }
}