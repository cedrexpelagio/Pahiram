<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ItemPolicy
{
    private function isOwner(User $user, Item $item): bool
    {
        return $this->isMember($user) && (int) $item->user_id === (int) $user->id;
    }

    private function isMember(User $user): bool
    {
        return ! $user->is_admin && $user->status === 'approved';
    }

    public function viewAny(User $user): bool { return $user->is_admin || $this->isMember($user); }
    public function view(User $user, Item $item): bool { return $user->is_admin || $this->isOwner($user, $item); }
    public function create(User $user): bool { return $this->isMember($user); }
    public function update(User $user, Item $item): bool { return $this->isOwner($user, $item); }
    public function delete(User $user, Item $item): bool { return $this->isOwner($user, $item); }
    public function moderate(User $user, Item $item): bool { return (bool) $user->is_admin; }
    public function deleteAny(User $user): bool { return false; }
    public function restore(User $user, Item $item): bool { return false; }
    public function restoreAny(User $user): bool { return false; }
    public function forceDelete(User $user, Item $item): bool { return false; }
    public function forceDeleteAny(User $user): bool { return false; }
    public function replicate(User $user, Item $item): bool { return false; }
    public function reorder(User $user): bool { return false; }
}
