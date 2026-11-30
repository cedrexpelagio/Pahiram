<?php

namespace App\Livewire\Auth;

use App\Models\Barangay;
use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Filament\Schemas\Schema;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Throwable;

class Apply extends SimplePage
{
    protected string $view = 'filament.auth.apply';

    public ?array $data = [];

    #[Locked]
    public ?int $resubmitId = null;

    public function getTitle(): string
    {
        return $this->resubmitId ? 'Resubmit Application' : 'Sign Up';
    }

    public function mount(): void
    {
        if (auth()->check()) {
            $panelId = auth()->user()->is_admin ? 'admin' : 'app';
            $this->redirect(filament()->getPanel($panelId)->getUrl());

            return;
        }

        $resubmitUser = $this->resolveResubmitUser();

        if ($resubmitUser) {
            $this->resubmitId = $resubmitUser->id;
            $this->form->fill([
                'last_name' => $resubmitUser->last_name,
                'first_name' => $resubmitUser->first_name,
                'middle_initial' => $resubmitUser->middle_initial,
                'barangay_id' => $resubmitUser->barangay_id,
                'street_address' => $resubmitUser->street_address,
                'contact_number' => $resubmitUser->contact_number,
                'email' => $resubmitUser->email,
            ]);

            return;
        }

        session()->forget('resubmit');
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->model(User::class)
            ->components([
                TextInput::make('last_name')
                    ->label('Last name')
                    ->required()
                    ->maxLength(100),
                TextInput::make('first_name')
                    ->label('First name')
                    ->required()
                    ->maxLength(100),
                TextInput::make('middle_initial')
                    ->label('Middle initial')
                    ->required()
                    ->length(1)
                    ->regex('/^[A-Za-z]$/')
                    ->validationMessages([
                        'regex' => 'Middle initial must be a single letter.',
                    ]),
                Select::make('barangay_id')
                    ->label('Barangay (Lopez, Quezon)')
                    ->placeholder('Type to search your barangay')
                    ->relationship(
                        name: 'barangay',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (\Illuminate\Database\Eloquent\Builder $query) => $query->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->optionsLimit(100)
                    ->required()
                    ->rule('exists:barangays,id'),
                TextInput::make('street_address')
                    ->label('House no., street, purok or sitio')
                    ->required()
                    ->maxLength(255),
                TextInput::make('contact_number')
                    ->label('Contact number')
                    ->placeholder('09XXXXXXXXX or +639XXXXXXXXX')
                    ->required()
                    ->maxLength(20)
                    ->regex('/^[+\d\s-]+$/')
                    ->validationMessages([
                        'regex' => 'Contact number may only contain digits, +, spaces, and hyphens.',
                    ]),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required()
                    ->maxLength(255),
                FileUpload::make('valid_id_path')
                    ->label('Valid ID (JPG, PNG, or PDF, max 5 MB)')
                    ->disk('local')
                    ->directory('applicants/ids')
                    ->visibility('private')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                    ->maxSize(5120)
                    ->required(),
                FileUpload::make('id_selfie_path')
                    ->label('Photo of you holding your valid ID')
                    ->helperText('Your face and the ID must be clear and fully visible.')
                    ->disk('local')
                    ->directory('applicants/id-selfies')
                    ->visibility('private')
                    ->acceptedFileTypes(['image/jpeg', 'image/png'])
                    ->maxSize(5120)
                    ->required(),
                FileUpload::make('profile_photo_path')
                    ->label('Profile picture (JPG or PNG, max 2 MB)')
                    ->disk('local')
                    ->directory('applicants/photos')
                    ->visibility('private')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png'])
                    ->maxSize(2048)
                    ->required(),
                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->minLength(8)
                    ->confirmed(),
                TextInput::make('password_confirmation')
                    ->label('Confirm password')
                    ->password()
                    ->revealable()
                    ->required(),
            ])
            ->statePath('data');
    }

    public function submit(): void
    {
        if (auth()->check()) {
            $panelId = auth()->user()->is_admin ? 'admin' : 'app';
            $this->redirect(filament()->getPanel($panelId)->getUrl());

            return;
        }

        if ($this->resubmitId !== null) {
            $resubmitUser = $this->resolveResubmitUser();
            if (! $resubmitUser || $resubmitUser->id !== $this->resubmitId) {
                session()->forget('resubmit');
                Notification::make()
                    ->title('Resubmission session expired')
                    ->body('Please sign in again to update and resubmit your request.')
                    ->warning()
                    ->send();
                $this->redirect(route('filament.app.auth.login'));

                return;
            }
        }

        $rateKey = 'apply-submit:' . request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            Notification::make()
                ->title('Too many submissions')
                ->body("Please try again in {$seconds} seconds.")
                ->danger()
                ->send();

            return;
        }
        RateLimiter::hit($rateKey, 600);

        $data = $this->form->getState();
        unset($data['password_confirmation']);

        $newFiles = array_values(array_filter([
            $data['valid_id_path'] ?? null,
            $data['id_selfie_path'] ?? null,
            $data['profile_photo_path'] ?? null,
        ]));

        try {
            $phone = $this->normalizePhone($data['contact_number']);
            if (! preg_match('/^09\d{9}$/', $phone)) {
                throw ValidationException::withMessages([
                    'data.contact_number' => 'Contact number must start with 09 or +639 followed by 9 digits.',
                ]);
            }

            $email = Str::lower(trim($data['email']));

            $emailExists = User::where('email', $email)
                ->when($this->resubmitId, fn ($q) => $q->whereKeyNot($this->resubmitId))
                ->exists();
            if ($emailExists) {
                throw ValidationException::withMessages([
                    'data.email' => 'This email address is already registered.',
                ]);
            }

            $phoneExists = User::where('contact_number', $phone)
                ->when($this->resubmitId, fn ($q) => $q->whereKeyNot($this->resubmitId))
                ->exists();
            if ($phoneExists) {
                throw ValidationException::withMessages([
                    'data.contact_number' => 'This contact number is already registered.',
                ]);
            }

            $barangay = Barangay::findOrFail((int) $data['barangay_id']);
            $streetAddress = Str::squish($data['street_address']);
            $fullAddress = "{$streetAddress}, Barangay {$barangay->name}, Lopez, Quezon";

            $firstName = Str::squish($data['first_name']);
            $lastName = Str::squish($data['last_name']);
            $middleInitial = Str::upper(Str::squish($data['middle_initial']));

            $payload = [
                'name' => "{$firstName} {$middleInitial}. {$lastName}",
                'first_name' => $firstName,
                'last_name' => $lastName,
                'middle_initial' => $middleInitial,
                'barangay_id' => $barangay->id,
                'street_address' => $streetAddress,
                'address' => $fullAddress,
                'contact_number' => $phone,
                'email' => $email,
                'valid_id_path' => $data['valid_id_path'],
                'id_selfie_path' => $data['id_selfie_path'],
                'profile_photo_path' => $data['profile_photo_path'],
                'password' => $data['password'],
            ];

            $oldFiles = DB::transaction(function () use ($payload): array {
                if ($this->resubmitId !== null) {
                    $user = User::whereKey($this->resubmitId)->lockForUpdate()->first();
                    if (! $user || $user->is_admin || $user->status !== 'rejected') {
                        throw new \RuntimeException('Invalid resubmission state.');
                    }
                    $replaced = array_values(array_filter([
                        $user->valid_id_path,
                        $user->id_selfie_path,
                        $user->profile_photo_path,
                    ]));
                    $user->resubmission_count = (int) $user->resubmission_count + 1;
                } else {
                    $user = new User();
                    $replaced = [];
                }

                $user->fill($payload);
                $user->forceFill([
                    'status' => 'pending',
                    'is_admin' => false,
                    'submitted_at' => now(),
                    'rejection_reason' => null,
                    'reviewed_at' => null,
                    'reviewed_by' => null,
                ])->save();

                return $replaced;
            });
        } catch (ValidationException $e) {
            $this->deleteLocalFiles($newFiles);

            throw $e;
        } catch (UniqueConstraintViolationException) {
            $this->deleteLocalFiles($newFiles);

            throw ValidationException::withMessages([
                'data.email' => 'This email address or contact number is already registered.',
            ]);
        } catch (Throwable $e) {
            $this->deleteLocalFiles($newFiles);
            session()->forget('resubmit');
            Notification::make()
                ->title('Unable to submit application')
                ->body('Please sign in again or try submitting a new request.')
                ->danger()
                ->send();
            $this->redirect(route('filament.app.auth.login'));

            return;
        }

        $this->deleteLocalFiles(array_diff($oldFiles, $newFiles));
        session()->forget('resubmit');

        Notification::make()
            ->title('Application submitted')
            ->body('Please wait for admin review before signing in.')
            ->success()
            ->send();

        $this->redirect(route('filament.app.auth.login'));
    }

    protected function resolveResubmitUser(): ?User
    {
        $resubmit = session('resubmit');
        if (! is_array($resubmit) || empty($resubmit['id']) || empty($resubmit['expires'])) {
            return null;
        }

        if (now()->timestamp > (int) $resubmit['expires']) {
            return null;
        }

        $user = User::find((int) $resubmit['id']);
        if (! $user || $user->is_admin || $user->status !== 'rejected') {
            return null;
        }

        return $user;
    }

    protected function normalizePhone(string $phone): string
    {
        $normalized = preg_replace('/[\s-]+/', '', trim($phone)) ?? '';
        if (str_starts_with($normalized, '+63')) {
            $normalized = '0' . substr($normalized, 3);
        }

        return $normalized;
    }

    /**
     * @param  array<int, string>  $paths
     */
    protected function deleteLocalFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if ($path !== '' && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }
    }
}
