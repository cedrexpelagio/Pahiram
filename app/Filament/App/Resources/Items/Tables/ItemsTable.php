<?php

namespace App\Filament\App\Resources\Items\Tables;

use App\Models\Item;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn(Builder $query) => $query->with(['category', 'barangay', 'tags']))
            ->defaultSort('created_at', 'desc')
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
            ])
            ->columns([
                Stack::make([
                    ImageColumn::make('cover')
                        ->state(fn(Item $record) => route('item.photo', [$record, 0]))
                        ->imageHeight('12rem')
                        ->extraImgAttributes(['class' => 'w-full object-cover rounded-lg']),
                    TextColumn::make('name')
                        ->searchable()
                        ->weight('bold'),
                    TextColumn::make('category.name'),
                    TextColumn::make('tags.name')
                        ->label('Tags')
                        ->badge()
                        ->color('warning')
                        ->placeholder('No tags'),
                    TextColumn::make('price_per_hour')
                        ->formatStateUsing(fn($state) => "\u{20B1}" . number_format((float) $state, 2) . ' / hour per unit'),
                    TextColumn::make('price_per_day')
                        ->state(fn(Item $record) => $record->price_per_day
                            ? "\u{20B1}" . number_format((float) $record->price_per_day, 2) . ' / day'
                            : null)
                        ->placeholder('No daily rate'),
                    TextColumn::make('weekly_discount_percent')
                        ->state(fn(Item $record) => $record->weekly_discount_percent > 0
                            ? "{$record->weekly_discount_percent}% off weekly rentals"
                            : null)
                        ->badge()
                        ->color('success'),
                    TextColumn::make('security_deposit')
                        ->label('Security deposit')
                        ->formatStateUsing(fn($state) => (float) $state > 0
                            ? "\u{20B1}" . number_format((float) $state, 2) . ' refundable deposit'
                            : 'No deposit')
                        ->toggleable(isToggledHiddenByDefault: true),
                    TextColumn::make('quantity')
                        ->formatStateUsing(fn($state) => "Qty: {$state}"),
                    TextColumn::make('condition')
                        ->formatStateUsing(fn(?string $state) => Item::CONDITIONS[$state] ?? $state),
                    TextColumn::make('minimum_hours')
                        ->formatStateUsing(fn($state) => "Min: {$state} hr" . ((int) $state === 1 ? '' : 's')),
                    TextColumn::make('barangay.name')
                        ->formatStateUsing(fn($state) => "Pickup: {$state}"),
                    TextColumn::make('availability_status')
                        ->state(fn(Item $record) => $record->is_available ? 'Status: Available' : 'Status: Unavailable'),
                    ToggleColumn::make('is_available')
                        ->label('Available')
                        ->disabled(fn(Item $record) => !auth()->user()?->can('update', $record)),
                    TextColumn::make('hidden_badge')
                        ->state(fn(Item $record) => $record->hidden_at ? 'Hidden by admin' : null)
                        ->badge()
                        ->color('danger'),
                    TextColumn::make('hidden_reason')
                        ->state(fn(Item $record) => $record->hidden_at ? $record->hidden_reason : null)
                        ->color('danger')
                        ->wrap(),
                ])->space(2),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name'),
                SelectFilter::make('tags')
                    ->label('Tag')
                    ->relationship('tags', 'name')
                    ->multiple()
                    ->preload(),
                TernaryFilter::make('is_available')
                    ->label('Available'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Are you sure you want to delete this item? It cannot be restored.'),
            ]);
    }
}
