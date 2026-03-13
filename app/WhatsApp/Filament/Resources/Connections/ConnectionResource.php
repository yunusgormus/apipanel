<?php

namespace App\WhatsApp\Filament\Resources\Connections;

use App\WhatsApp\Filament\Resources\Connections\Pages\CreateConnection;
use App\WhatsApp\Filament\Resources\Connections\Pages\EditConnection;
use App\WhatsApp\Filament\Resources\Connections\Pages\ListConnections;
use App\WhatsApp\Filament\Resources\Connections\Schemas\ConnectionForm;
use App\WhatsApp\Filament\Resources\Connections\Tables\ConnectionsTable;
use App\WhatsApp\Models\Connection;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ConnectionResource extends Resource
{
    protected static ?string $model = Connection::class;

    protected static string|\UnitEnum|null $navigationGroup = 'WhatsApp API';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'DB Bağlantıları';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Bağlantı';

    protected static ?string $pluralModelLabel = 'DB Bağlantıları';

    public static function form(Schema $schema): Schema
    {
        return ConnectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ConnectionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListConnections::route('/'),
            'create' => CreateConnection::route('/create'),
            'edit'   => EditConnection::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();

        if ($tenantId = request('tenant_id')) {
            $query->where('tenant_id', $tenantId);
        }

        return $query;
    }
}