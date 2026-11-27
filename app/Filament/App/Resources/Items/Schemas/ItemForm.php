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
                    ->options(fn (?Item $record) => Category::query()
                        ->where('is_active', true)
                        ->when($record, fn ($query) => $query->orWhere('id', $record->category_id))
                        ->orderByRaw("name = 'Others'")
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->required()
                    ->rule(fn (?Item $record) => Rule::exists('categories', 'id')->where(function ($query) use ($record) {
                        $query->where('is_active', true)
                            ->when($record, fn ($query) => $query->orWhere('id', $record->category_id));
                    })),
                Textarea::make('description')
                    ->required()
                    ->maxLength(2000)
                    ->columnSpanFull(),
                TextInput::make('price_per_hour')
                    ->label('Price per hour')
                    ->numeric()
                    ->prefix('₱')
                    ->minValue(0.01)
                    ->maxValue(100000)
                    ->rule('decimal:0,2')
                    ->required(),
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
                    ->options(fn () => Barangay::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->optionsLimit(100)
                    ->required()
                    ->rule('exists:barangays,id')
                    ->default(fn () => auth()->user()?->barangay_id),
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
                    ->directory(fn () => 'items/photos/' . auth()->id())
                    ->visibility('private')
                    ->acceptedFileTypes(['image/jpeg', 'image/png'])
                    ->maxSize(5120)
                    ->required()
                    ->helperText('1 to 5 photos. The first one is the cover.')
                    ->columnSpanFull(),
            ]);
    }
}
