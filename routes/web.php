<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/applicant-files/{user}/{type}', function (User $user, string $type) {
    abort_unless(auth()->user()?->is_admin, 403);
    $path = match ($type) {
        'id' => $user->valid_id_path,
        'photo' => $user->profile_photo_path,
        'selfie' => $user->id_selfie_path,
    };
    abort_unless($path && Storage::disk('local')->exists($path), 404);

    return Storage::disk('local')->response($path, null, [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->whereIn('type', ['id', 'photo', 'selfie'])->name('applicant.file');
