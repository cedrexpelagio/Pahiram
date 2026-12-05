<?php

namespace App\Filament\Resources\Items;

use App\Filament\Resources\Items\Pages\ManageItems;
use App\Models\Item;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class ItemResource extends Resource
{
    protected static ?string $model = Item::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'User Items';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name'),
                TextEntry::make('user.name')
                    ->label('Owner'),
                TextEntry::make('category.name')
                    ->label('Category'),
                TextEntry::make('barangay.name')
                    ->label('Pickup barangay'),
                TextEntry::make('price_per_hour')
                    ->label('Price per hour')
                    ->formatStateUsing(fn ($state) => "\u{20B1}" . number_format((float) $state, 2) . ' / hour per unit'),
                TextEntry::make('quantity'),
                TextEntry::make('condition')
                    ->formatStateUsing(fn (?string $state) => Item::CONDITIONS[$state] ?? $state),
                TextEntry::make('minimum_hours')
                    ->label('Minimum rental hours'),
                IconEntry::make('is_available')
                    ->label('Available')
                    ->boolean(),
                TextEntry::make('visibility_status')
                    ->label('Visibility')
                    ->state(fn (Item $record) => $record->hidden_at ? 'Hidden' : 'Visible')
                    ->badge()
                    ->color(fn (Item $record) => $record->hidden_at ? 'danger' : 'success'),
                TextEntry::make('hidden_reason')
                    ->label('Hidden reason')
                    ->visible(fn (Item $record) => filled($record->hidden_at))
                    ->columnSpanFull(),
                TextEntry::make('description')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->label('Date added')
                    ->dateTime(),
                ViewEntry::make('photo_gallery')
                    ->label('Photos')
                    ->view('filament.infolists.item-photos')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'category', 'barangay']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('cover')
                    ->state(fn (Item $record) => route('item.photo', [$record, 0])),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Owner')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label('Category'),
                TextColumn::make('barangay.name')
                    ->label('Pickup barangay'),
                TextColumn::make('price_per_hour')
                    ->label('Price / hr')
                    ->formatStateUsing(fn ($state) => "\u{20B1}" . number_format((float) $state, 2)),
                TextColumn::make('quantity'),
                IconColumn::make('is_available')
                    ->label('Available')
                    ->boolean(),
                TextColumn::make('visibility_status')
                    ->label('Visibility')
                    ->state(fn (Item $record) => $record->hidden_at ? 'Hidden' : 'Visible')
                    ->badge()
                    ->color(fn (Item $record) => $record->hidden_at ? 'danger' : 'success'),
                TextColumn::make('created_at')
                    ->label('Date added')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name'),
                TernaryFilter::make('is_available')
                    ->label('Available'),
                TernaryFilter::make('hidden_at')
                    ->label('Visibility')
                    ->placeholder('All')
                    ->trueLabel('Hidden')
                    ->falseLabel('Visible')
                    ->nullable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalWidth('5xl'),
                Action::make('hide')
                    ->label('Hide')
                    ->color('danger')
                    ->visible(fn (Item $record) => is_null($record->hidden_at))
                    ->schema([
                        Textarea::make('reason')
                            ->label('Reason')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->requiresConfirmation()
                    ->action(function (Item $record, array $data): void {
                        Gate::authorize('moderate', $record);

                        $updated = Item::whereKey($record->getKey())->whereNull('hidden_at')->update([
                            'hidden_at' => now(),
                            'hidden_reason' => $data['reason'],
                            'hidden_by' => auth()->id(),
                        ]);

                        if ($updated === 0) {
                            Notification::make()
                                ->warning()
                                ->title('Item was already updated')
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title('Item hidden')
                            ->send();
                    }),
                Action::make('unhide')
                    ->label('Unhide')
                    ->color('success')
                    ->visible(fn (Item $record) => filled($record->hidden_at))
                    ->requiresConfirmation()
                    ->action(function (Item $record): void {
                        Gate::authorize('moderate', $record);

                        $updated = Item::whereKey($record->getKey())->whereNotNull('hidden_at')->update([
                            'hidden_at' => null,
                            'hidden_reason' => null,
                            'hidden_by' => null,
                        ]);

                        if ($updated === 0) {
                            Notification::make()
                                ->warning()
                                ->title('Item was already updated')
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title('Item unhidden')
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageItems::route('/'),
        ];
    }
}
