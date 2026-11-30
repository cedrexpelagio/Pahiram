<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountDeletion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'account_deletions';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'items_count' => 'integer',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
