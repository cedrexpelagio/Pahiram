<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString(
            'Need an account? <a href="' . e(route('filament.app.apply')) . '" class="fi-link font-semibold text-primary-600 hover:underline">Sign up</a>'
        );
    }

    public function authenticate(): ?LoginResponse
    {
        session()->forget('resubmit');
        $data = $this->form->getState();
        $email = Str::lower($data['email']);
        $key = 'status-login:' . sha1($email . '|' . request()->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['data.email' => 'Too many attempts. Try again in a minute.']);
        }
        RateLimiter::hit($key, 60);

        $user = User::where('email', $email)->first();

        if ($user && ! $user->is_admin && Hash::check($data['password'], $user->password)) {
            if ($user->status === 'deactivated') {
                Notification::make()
                    ->title('Your account was deactivated')
                    ->body(e('Reason: ' . $user->deactivation_reason))
                    ->danger()->persistent()
                    ->send();

                throw ValidationException::withMessages(['data.email' => 'Your account was deactivated.']);
            }

            if ($user->status === 'pending') {
                throw ValidationException::withMessages(['data.email' => 'Your request is waiting for admin approval.']);
            }

            if ($user->status === 'rejected') {
                session()->regenerate();
                session()->put('resubmit', ['id' => $user->id, 'expires' => now()->addMinutes(15)->timestamp]);

                Notification::make()
                    ->title('Your request was rejected')
                    ->body(e('Reason: ' . $user->rejection_reason))
                    ->danger()
                    ->persistent()
                    ->actions([
                        Action::make('resubmit')
                            ->label('Update and resubmit')
                            ->button()
                            ->url(route('filament.app.apply')),
                    ])
                    ->send();

                throw ValidationException::withMessages(['data.email' => 'Your request was rejected. You may update and resubmit it.']);
            }
        }

        return parent::authenticate();
    }
}
