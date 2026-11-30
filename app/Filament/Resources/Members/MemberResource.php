<?php

namespace App\Filament\Resources\Members;

use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Members\Pages\ViewMember;
use App\Filament\Resources\Members\RelationManagers\ItemsRelationManager;
use App\Models\User;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MemberResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'members';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'User';

    protected static ?string $pluralModelLabel = 'Users';

    protected static ?string $navigationLabel = 'Users';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('is_admin', false)
            ->withCount('items');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('last_name')
                    ->label('Last name')
                    ->placeholder('Not provided'),
                TextEntry::make('first_name')
                    ->label('First name')
                    ->placeholder('Not provided'),
                TextEntry::make('middle_initial')
                    ->label('Middle initial')
                    ->placeholder('Not provided'),
                TextEntry::make('email')
                    ->label('Email')
                    ->placeholder('Not provided'),
                TextEntry::make('contact_number')
                    ->label('Contact number')
                    ->placeholder('Not provided'),
                TextEntry::make('barangay.name')
                    ->label('Barangay')
                    ->placeholder('Not provided'),
                TextEntry::make('street_address')
                    ->label('Street')
                    ->placeholder('Not provided'),
                TextEntry::make('address')
                    ->label('Full address')
                    ->placeholder('Not provided')
                    ->columnSpanFull(),
                TextEntry::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        'deactivated' => 'gray',
                        default => 'warning',
                    }),
                TextEntry::make('submitted_at')
                    ->label('Submitted date')
                    ->dateTime()
                    ->placeholder('Not provided'),
                TextEntry::make('reviewed_at')
                    ->label('Review date')
                    ->dateTime()
                    ->placeholder('Not provided'),
                TextEntry::make('rejection_reason')
                    ->label('Rejection reason')
                    ->visible(fn (User $record): bool => $record->status === 'rejected')
                    ->placeholder('Not provided')
                    ->columnSpanFull(),
                TextEntry::make('deactivation_reason')
                    ->label('Deactivation reason')
                    ->visible(fn (User $record): bool => $record->status === 'deactivated')
                    ->placeholder('Not provided')
                    ->columnSpanFull(),
                TextEntry::make('deactivated_at')
                    ->label('Deactivated date')
                    ->dateTime()
                    ->visible(fn (User $record): bool => $record->status === 'deactivated')
                    ->placeholder('Not provided'),
                ViewEntry::make('profile_preview')
                    ->hiddenLabel()
                    ->view('filament.infolists.applicant-file')
                    ->viewData(['type' => 'photo', 'title' => 'Profile picture']),
                ViewEntry::make('valid_id_preview')
                    ->hiddenLabel()
                    ->view('filament.infolists.applicant-file')
                    ->viewData(['type' => 'id', 'title' => 'Valid ID']),
                ViewEntry::make('selfie_preview')
                    ->hiddenLabel()
                    ->view('filament.infolists.applicant-file')
                    ->viewData(['type' => 'selfie', 'title' => 'Holding the valid ID']),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (User $record): string => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->placeholder('Not provided'),
                TextColumn::make('email')
                    ->searchable()
                    ->placeholder('Not provided'),
                TextColumn::make('contact_number')
                    ->label('Contact number')
                    ->searchable()
                    ->placeholder('Not provided'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        'deactivated' => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('items_count')
                    ->label('Item count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Date created')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'deactivated' => 'Deactivated',
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembers::route('/'),
            'view' => ViewMember::route('/{record}'),
        ];
    }
}
