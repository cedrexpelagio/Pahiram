<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Account Request';

    protected static ?string $pluralModelLabel = 'Account Requests';

    protected static ?string $navigationLabel = 'Account Requests';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('is_admin', false)
            ->whereNotNull('submitted_at')
            ->where('status', '!=', 'deactivated');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Account requests waiting for review';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')
                    ->label('Full name'),
                TextEntry::make('first_name')
                    ->label('First name'),
                TextEntry::make('middle_initial')
                    ->label('Middle initial'),
                TextEntry::make('last_name')
                    ->label('Last name'),
                TextEntry::make('email')
                    ->label('Email'),
                TextEntry::make('contact_number')
                    ->label('Contact number'),
                TextEntry::make('address')
                    ->label('Address')
                    ->columnSpanFull(),
                TextEntry::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
                TextEntry::make('submitted_at')
                    ->label('Submitted at')
                    ->dateTime(),
                TextEntry::make('rejection_reason')
                    ->label('Rejection reason')
                    ->placeholder('—')
                    ->columnSpanFull(),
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
            ->modifyQueryUsing(fn (Builder $query) => $query->addSelect([
                'has_duplicate_name' => DB::table('users as other')
                    ->selectRaw('1')
                    ->whereColumn('other.id', '!=', 'users.id')
                    ->where('other.is_admin', false)
                    ->whereRaw("TRIM(users.first_name) != ''")
                    ->whereRaw("TRIM(users.last_name) != ''")
                    ->whereRaw('LOWER(other.first_name) = LOWER(TRIM(users.first_name))')
                    ->whereRaw('LOWER(other.last_name) = LOWER(TRIM(users.last_name))')
                    ->limit(1),
            ]))
            ->defaultSort('submitted_at', 'desc')
            ->poll('30s')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable(),
                TextColumn::make('contact_number')
                    ->label('Contact')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('request_type')
                    ->label('Needs review')
                    ->state(fn (User $record) => match (true) {
                        $record->status !== 'pending' => null,
                        $record->resubmission_count > 0 => 'Resubmitted',
                        default => 'New',
                    })
                    ->badge()
                    ->color(fn (?string $state) => $state === 'Resubmitted' ? 'info' : 'warning')
                    ->placeholder('No'),
                TextColumn::make('name_check')
                    ->label('Name check')
                    ->state(fn (User $record): string => (bool) $record->has_duplicate_name ? 'Possible duplicate' : 'No match')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Possible duplicate' ? 'warning' : 'gray'),
                TextColumn::make('submitted_at')
                    ->label('Submitted')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()->modalWidth('5xl'),
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->status === 'pending')
                    ->action(fn (User $record) => static::reviewRequest($record, 'approved', null)),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->visible(fn (User $record): bool => $record->status === 'pending')
                    ->schema([
                        Textarea::make('rejection_reason')
                            ->label('Rejection reason')
                            ->required()
                            ->maxLength(500)
                            ->rows(3),
                    ])
                    ->action(fn (User $record, array $data) => static::reviewRequest($record, 'rejected', $data['rejection_reason'])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }

    protected static function reviewRequest(User $record, string $status, ?string $reason): void
    {
        abort_unless(auth()->user()?->is_admin, 403);

        $updated = User::whereKey($record->id)
            ->where('status', 'pending')
            ->where('is_admin', false)
            ->update([
                'status' => $status,
                'rejection_reason' => $reason,
                'reviewed_at' => now(),
                'reviewed_by' => auth()->id(),
            ]);

        if ($updated === 0) {
            Notification::make()
                ->title('Already reviewed')
                ->body('This account request has already been reviewed.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title($status === 'approved' ? 'Account approved' : 'Account rejected')
            ->success()
            ->send();
    }
}
