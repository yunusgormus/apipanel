<?php

namespace App\WhatsApp\Filament\Resources\Connections\Pages;

use App\WhatsApp\Filament\Resources\Connections\ConnectionResource;
use App\Core\Filament\Widgets\StatsOverviewWidget;
use App\WhatsApp\Filament\Widgets\WhatsAppStatusWidget;
use App\Core\Models\Tenant;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListConnections extends ListRecords
{
    protected static string $resource = ConnectionResource::class;

    public bool $systemRunning = false;

    public function mount(): void
    {
        parent::mount();
        $this->systemRunning = $this->isSystemRunning();
    }

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('Tümü'),
        ];

        $tenants = Tenant::orderBy('name')->get();

        foreach ($tenants as $tenant) {
            $tabs[$tenant->id] = Tab::make($tenant->name)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('tenant_id', $tenant->id));
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('toggle_system')
                ->label(fn () => $this->systemRunning ? 'Sistemi Durdur' : 'Sistemi Başlat')
                ->icon(fn () => $this->systemRunning ? 'heroicon-o-stop-circle' : 'heroicon-o-play-circle')
                ->color(fn () => $this->systemRunning ? 'danger' : 'success')
                ->requiresConfirmation()
                ->modalHeading(fn () => $this->systemRunning ? 'Sistemi Durdur' : 'Sistemi Başlat')
                ->modalDescription(fn () => $this->systemRunning ? 'WhatsApp servisi ve kuyruk durdurulacak. Devam edilsin mi?' : 'Tüm servisler başlatılacak. Devam edilsin mi?')
                ->action(function (): void {
                    if ($this->systemRunning) {
                        exec('"C:/laragon/bin/nodejs/node-v22/pm2.cmd" stop laravel-queue laravel-scheduler whatsapp-service 2>&1', $output, $code);
                        $this->systemRunning = false;
                        Notification::make()
                            ->title('Sistem durduruldu')
                            ->danger()
                            ->send();
                    } else {
                        exec('"C:/laragon/bin/nodejs/node-v22/pm2.cmd" start all 2>&1', $output, $code);
                        $this->systemRunning = true;
                        Notification::make()
                            ->title('Sistem başlatıldı')
                            ->success()
                            ->send();
                    }
                }),

            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            StatsOverviewWidget::class,
            WhatsAppStatusWidget::class,
        ];
    }

    private function isSystemRunning(): bool
    {
        $output = [];
        exec('"C:/laragon/bin/nodejs/node-v22/pm2.cmd" jlist 2>&1', $output);
        $json = implode('', $output);
        $processes = json_decode($json, true);

        if (!is_array($processes)) return false;

        foreach ($processes as $process) {
            if (($process['pm2_env']['status'] ?? '') === 'online') {
                return true;
            }
        }

        return false;
    }
}