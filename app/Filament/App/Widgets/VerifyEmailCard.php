<?php

namespace App\Filament\App\Widgets;

use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class VerifyEmailCard extends Widget
{
    protected string $view = 'filament.app.widgets.verify-email-card';

    protected static ?int $sort = -1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->is_admin && ! $user->hasVerifiedEmail();
    }

    public function getMaskedEmail(): string
    {
        $email = (string) auth()->user()?->email;
        [$localPart, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return substr($localPart, 0, 2) . '****@' . $domain;
    }

    public function resendVerificationEmail(): void
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->is_admin || $user->hasVerifiedEmail()) {
            return;
        }

        $key = 'verify-email:' . $user->getKey();

        if (RateLimiter::tooManyAttempts($key, 1)) {
            $seconds = RateLimiter::availableIn($key);

            Notification::make()
                ->title("Please wait {$seconds} seconds before requesting another email.")
                ->warning()
                ->send();

            return;
        }

        RateLimiter::hit($key, 60);

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('We could not send the email. Please try again later.')
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('Verification email sent. Check your inbox.')
            ->success()
            ->send();
    }
}
