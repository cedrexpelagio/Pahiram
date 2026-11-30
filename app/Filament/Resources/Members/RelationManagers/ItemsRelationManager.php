<?php

namespace App\Filament\Resources\Members\RelationManagers;

use App\Filament\Resources\Items\ItemResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $relatedResource = ItemResource::class;

    public function infolist(Schema $schema): Schema
    {
        return ItemResource::infolist($schema);
    }

    public function table(Table $table): Table
    {
        return ItemResource::table($table);
    }
}
