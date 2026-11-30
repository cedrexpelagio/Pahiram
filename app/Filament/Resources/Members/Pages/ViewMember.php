<?php

namespace App\Filament\Resources\Members\Pages;

use App\Actions\PermanentlyDeleteUser;
use App\Filament\Resources\Members\MemberResource;
use App\Models\Item;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class ViewMember extends ViewRecord
{
    protected static string $resource = MemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('deactivate')
                ->label('Deactivate')
                ->color('danger')
                ->visible(fn (User $record): bool => $record->status === 'approved')
                ->schema([
                    Textarea::make('reason')
                        ->label('Reason')
                        ->required()
                        ->maxLength(500)
                        ->rows(3),
                ])
                ->requiresConfirmation()
                ->action(function (User $record, array $data): void {
                    Gate::authorize('deactivate', $record);

                    $updated = User::whereKey($record->getKey())
                        ->where('is_admin', false)
                        ->where('status', 'approved')
                        ->update([
                            'status' => 'deactivated',
                            'deactivation_reason' => $data['reason'],
                            'deactivated_at' => now(),
                            'deactivated_by' => auth()->id(),
                        ]);

                    $record->refresh();

                    if ($updated === 0) {
                        Notification::make()
                            ->warning()
                            ->title('Account was already updated')
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Account deactivated')
                        ->send();
                }),
            Action::make('reactivate')
                ->label('Reactivate')
                ->color('success')
                ->visible(fn (User $record): bool => $record->status === 'deactivated')
                ->requiresConfirmation()
                ->action(function (User $record): void {
                    Gate::authorize('reactivate', $record);

                    $updated = User::whereKey($record->getKey())
                        ->where('is_admin', false)
                        ->where('status', 'deactivated')
                        ->update([
                            'status' => 'approved',
                            'deactivation_reason' => null,
                            'deactivated_at' => null,
                            'deactivated_by' => null,
                        ]);

                    $record->refresh();

                    if ($updated === 0) {
                        Notification::make()
                            ->warning()
                            ->title('Account was already updated')
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Account reactivated')
                        ->send();
                }),
            Action::make('permanentlyDelete')
                ->label('Delete permanently')
                ->color('danger')
                ->visible(fn (User $record): bool => $record->status === 'deactivated')
                ->modalHeading('Delete permanently')
                ->modalDescription(fn (User $record): string => 'This permanently erases the account, its files, and all '
                    . Item::withTrashed()->where('user_id', $record->getKey())->count()
                    . ' items, including soft-deleted items. This cannot be undone.')
                ->schema([
                    Textarea::make('reason')
                        ->label('Deletion reason')
                        ->required()
                        ->maxLength(500)
                        ->helperText('Do not include names or contact details.'),
                    TextInput::make('email')
                        ->label('Email confirmation')
                        ->required()
                        ->helperText("Type the user's email to confirm"),
                    TextInput::make('password')
                        ->label('Admin password')
                        ->password()
                        ->required()
                        ->helperText('Your admin password'),
                ])
                ->action(function (User $record, array $data, Action $action, Component $livewire): void {
                    Gate::authorize('permanentlyDelete', $record);

                    $key = 'delete-user:' . auth()->id();
                    $rateLimited = RateLimiter::tooManyAttempts($key, 5);
                    RateLimiter::hit($key, 60);

                    if ($rateLimited) {
                        Notification::make()
                            ->danger()
                            ->title('Too many deletion attempts')
                            ->body('Wait before trying again.')
                            ->send();

                        $action->halt();
                        return;
                    }

                    if (mb_strtolower(trim($data['email'])) !== mb_strtolower($record->email)) {
                        Notification::make()
                            ->danger()
                            ->title('Email does not match this account')
                            ->send();

                        $action->halt();
                        return;
                    }

                    if (! Hash::check($data['password'], auth()->user()->password)) {
                        Notification::make()
                            ->danger()
                            ->title('Admin password is incorrect')
                            ->send();

                        $action->halt();
                        return;
                    }

                    $filesLeftBehind = app(PermanentlyDeleteUser::class)->handle(
                        $record,
                        auth()->user(),
                        $data['reason'],
                    );

                    Notification::make()
                        ->success()
                        ->title('Account deleted permanently')
                        ->send();

                    if ($filesLeftBehind > 0) {
                        Notification::make()
                            ->warning()
                            ->title('Some files remain')
                            ->body('Check the application log for details.')
                            ->persistent()
                            ->send();
                    }

                    $livewire->redirect(MemberResource::getUrl('index'));
                }),
        ];
    }
}
