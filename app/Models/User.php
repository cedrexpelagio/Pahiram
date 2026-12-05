<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'last_name',
    'first_name',
    'middle_initial',
    'address',
    'barangay_id',
    'street_address',
    'contact_number',
    'valid_id_path',
    'profile_photo_path',
    'id_selfie_path',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAvatar, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class, 'barangay_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'user_id');
    }

    public function hostReviews(): HasMany
    {
        return $this->hasMany(HostReview::class, 'host_id')->latest();
    }

    public function givenHostReviews(): HasMany
    {
        return $this->hasMany(HostReview::class, 'reviewer_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reviewedUsers(): HasMany
    {
        return $this->hasMany(User::class, 'reviewed_by');
    }

    public function deactivator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deactivated_by');
    }

    public function deactivatedUsers(): HasMany
    {
        return $this->hasMany(User::class, 'deactivated_by');
    }

    public function hiddenItems(): HasMany
    {
        return $this->hasMany(Item::class, 'hidden_by');
    }

    public function accountDeletions(): HasMany
    {
        return $this->hasMany(AccountDeletion::class, 'admin_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'resubmission_count' => 'integer',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => (bool) $this->is_admin,
            'app' => ! $this->is_admin && $this->status === 'approved',
            default => false,
        };
    }

    public function getFilamentAvatarUrl(): ?string
    {
        if (! $this->profile_photo_path) {
            return null;
        }

        return route('profile.photo').'?v='.$this->updated_at?->timestamp;
    }
}
