<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class Item extends Model
{
    use SoftDeletes;

    public const CONDITIONS = [
        'brand_new' => 'Brand new',
        'good' => 'Good',
        'fair' => 'Fair',
    ];

    protected $fillable = [
        'category_id',
        'barangay_id',
        'name',
        'description',
        'price_per_hour',
        'price_per_day',
        'weekly_discount_percent', 
        'security_deposit',
        'quantity',
        'condition',
        'minimum_hours',
        'photos',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'price_per_hour' => 'decimal:2',
            'price_per_day' => 'decimal:2',
            'weekly_discount_percent' => 'integer',
            'security_deposit' => 'decimal:2',
            'quantity' => 'integer',
            'minimum_hours' => 'integer',
            'photos' => 'array',
            'is_available' => 'boolean',
            'hidden_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class, 'barangay_id');
    }

    public function hider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }

    // A photo path must be inside this owner's folder. This stops a tampered
    // request from pointing an item at someone else's file, such as an ID.
    public function isOwnPhotoPath(mixed $path): bool
    {
        return is_string($path)
            && preg_match('#^items/photos/' . (int) $this->user_id . '/[A-Za-z0-9_-]+\.[A-Za-z0-9]+\z#', $path) === 1;
    }

    protected static function booted(): void
    {
        static::saving(function (Item $item) {
            if (! $item->isDirty('photos')) {
                return;
            }

            $photos = array_values($item->photos ?? []);

            $valid = count($photos) >= 1
                && count($photos) <= 5
                && collect($photos)->every(fn ($path) => $item->isOwnPhotoPath($path))
                && count(array_unique($photos)) === count($photos);

            if (! $valid) {
                throw ValidationException::withMessages([
                    'data.photos' => 'Upload 1 to 5 valid photos.',
                ]);
            }

            $item->photos = $photos;
        });
    }
    public function tags(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(\App\Models\Tag::class)->withTimestamps();
    }
}
