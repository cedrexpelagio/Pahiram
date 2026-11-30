<?php

namespace App\Actions;

use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PermanentlyDeleteUser
{
    /** Returns the number of files or folders that could not be removed. */
    public function handle(User $target, User $admin, string $reason): int
    {
        Gate::forUser($admin)->authorize('permanentlyDelete', $target);

        // 1. Database first. If anything fails, nothing is deleted.
        [$userId, $files] = DB::transaction(function () use ($target, $admin, $reason) {
            $user = User::whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            abort_unless(! $user->is_admin && $user->status === 'deactivated', 409);

            $files = array_filter([
                $user->valid_id_path,
                $user->profile_photo_path,
                $user->id_selfie_path,
            ]);

            $items = Item::withTrashed()->where('user_id', $user->id);
            $itemsCount = (clone $items)->count();
            $items->forceDelete();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            if (Schema::hasTable('password_reset_tokens')) {
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            }

            DB::table('account_deletions')->insert([
                'admin_id' => $admin->id,
                'deleted_user_id' => $user->id,
                'items_count' => $itemsCount,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            $userId = (int) $user->id;
            $user->delete();

            return [$userId, $files];
        });

        // 2. Files only after the database commit.
        $disk = Storage::disk('local');
        $failed = [];

        foreach ($files as $path) {
            try {
                if (! preg_match('#^applicants/(ids|photos|id-selfies)/[^/\\\\]+\z#', $path)) {
                    $failed[] = $path;
                    continue;
                }

                $usedElsewhere = User::where('valid_id_path', $path)
                    ->orWhere('profile_photo_path', $path)
                    ->orWhere('id_selfie_path', $path)
                    ->exists();

                if (! $usedElsewhere && $disk->exists($path) && ! $disk->delete($path)) {
                    $failed[] = $path;
                }
            } catch (Throwable $e) {
                report($e);
                $failed[] = $path;
            }
        }

        // This folder holds only this user's item photos, including unused uploads.
        $folder = "items/photos/{$userId}";

        try {
            if ($disk->directoryExists($folder) && ! $disk->deleteDirectory($folder)) {
                $failed[] = $folder;
            }
        } catch (Throwable $e) {
            report($e);
            $failed[] = $folder;
        }

        if ($failed) {
            Log::warning('Account deletion left files behind.', [
                'deleted_user_id' => $userId,
                'paths' => $failed,
            ]);
        }

        return count($failed);
    }
}
