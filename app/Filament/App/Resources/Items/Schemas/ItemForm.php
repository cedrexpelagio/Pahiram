<?php

namespace App\Filament\App\Resources\Items\Schemas;

use App\Models\Barangay;
use App\Models\Category;
use App\Models\Item;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class ItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(100),
                Select::make('category_id')
                    ->label('Category')
                    ->relationship(
                        name: 'category',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn(Builder $query, ?Item $record) => $query
                            ->where(fn(Builder $query) => $query
                                ->where('is_active', true)
                                ->when($record, fn(Builder $query) => $query->orWhere('id', $record->category_id)))
                            ->orderByRaw("name = 'Others'")
                            ->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->required()
                    ->rule(fn(?Item $record) => Rule::exists('categories', 'id')->where(function ($query) use ($record) {
                        $query->where('is_active', true)
                            ->when($record, fn($query) => $query->orWhere('id', $record->category_id));
                    })),

                Select::make('tags')
                    ->label('Tags')
                    ->relationship(
                        name: 'tags',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn(Builder $query) => $query
                            ->where('is_active', true)
                            ->orderBy('name'),
                    )
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->maxItems(5)
                    ->helperText('Optional. Up to 5 tags to help renters find your item.')
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->required()
                    ->maxLength(2000)
                    ->columnSpanFull(),
                TextInput::make('price_per_hour')
                    ->label('Price per hour')
                    ->numeric()
                    ->prefix("\u{20B1}")
                    ->minValue(0.01)
                    ->maxValue(100000)
                    ->rule('decimal:0,2')
                    ->required(),
                                TextInput::make('price_per_day')
                    ->label('Price per day (optional)')
                    ->numeric()
                    ->prefix("\u{20B1}")
                    ->minValue(0.01)
                    ->maxValue(1000000)
                    ->rule('decimal:0,2')
                    ->nullable()
                    ->helperText('Leave empty to charge by the hour only.'),
                TextInput::make('weekly_discount_percent')
                    ->label('Weekly discount (%)')
                    ->numeric()
                    ->integer()
                    ->suffix('%')
                    ->minValue(0)
                    ->maxValue(50)
                    ->default(0)
                    ->required()
                    ->helperText('Applied automatically when someone rents for 7 days or more.'),
                TextInput::make('security_deposit')
                    ->label('Security deposit (refundable)')
                    ->numeric()
                    ->prefix("\u{20B1}")
                    ->minValue(0)
                    ->maxValue(50000)
                    ->rule('decimal:0,2')
                    ->nullable()
                    ->default(0)
                    ->dehydrateStateUsing(fn ($state) => blank($state) ? 0 : $state)
                    ->helperText('Refundable amount the renter pays at pickup. Leave 0 for no deposit.'),
                TextInput::make('quantity')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(10000)
                    ->default(1)
                    ->required(),
                Select::make('condition')
                    ->options(Item::CONDITIONS)
                    ->required(),
                TextInput::make('minimum_hours')
                    ->label('Minimum rental hours')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(720)
                    ->default(1)
                    ->required(),
                Select::make('barangay_id')
                    ->label('Pickup barangay')
                    ->relationship(
                        name: 'barangay',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn(Builder $query) => $query->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->optionsLimit(100)
                    ->required()
                    ->rule('exists:barangays,id')
                    ->default(fn() => auth()->user()?->barangay_id),
                Toggle::make('is_available')
                    ->label('Available')
                    ->default(true),
                FileUpload::make('photos')
                    ->multiple()
                    ->minFiles(1)
                    ->maxFiles(5)
                    ->reorderable()
                    ->appendFiles()
                    ->disk('local')
                    ->directory(fn() => 'items/photos/' . auth()->id())
                    ->visibility('private')
                    ->acceptedFileTypes(['image/jpeg', 'image/png'])
                    ->maxSize(5120)
                    ->required()
                    ->helperText('1 to 5 photos. The first one is the cover.')
                    ->columnSpanFull(),
            ]);
    }
}
