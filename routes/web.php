<?php

use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('landing', [
        'categories' => \App\Models\Category::where('is_active', true)->orderBy('name')->get(),
        'stats' => [
            'items' => \App\Models\Item::whereNull('hidden_at')->where('is_available', true)->count(),
            'members' => \App\Models\User::where('status', 'approved')->where('is_admin', false)->count(),
            'categories' => \App\Models\Category::where('is_active', true)->count(),
        ],
    ]);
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

Route::get('/item-photos/{item}/{index}', function (Item $item, int $index) {
    $viewer = auth()->user();
    $owner = $item->user;
    $canViewVisibleListing = $viewer
        && $viewer->status === 'approved'
        && ! $viewer->is_admin
        && is_null($viewer->deactivated_at)
        && $item->is_available
        && is_null($item->hidden_at)
        && $owner
        && $owner->status === 'approved'
        && ! $owner->is_admin
        && is_null($owner->deactivated_at);

    abort_unless(Gate::allows('view', $item) || $canViewVisibleListing, 403);

    $path = array_values($item->photos ?? [])[$index] ?? null;
    abort_unless($path && $item->isOwnPhotoPath($path) && Storage::disk('local')->exists($path), 404);

    return Storage::disk('local')->response($path, null, [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->whereNumber('index')->name('item.photo');

Route::get('/my-photo', function () {
    $user = auth()->user();
    $path = $user?->profile_photo_path;

    abort_unless($path && Storage::disk('local')->exists($path), 404);

    return Storage::disk('local')->response($path, null, [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->name('profile.photo');

Route::get('/hosts/{user}', function (User $user) {
    abort_unless(
        $user->status === 'approved' && ! $user->is_admin && is_null($user->deactivated_at),
        404
    );

    $items = Item::where('user_id', $user->id)
        ->whereNull('hidden_at')
        ->where('is_available', true)
        ->latest()
        ->get();

    return view('host', [
        'host' => $user->load('barangay'),
        'items' => $items,
    ]);
})->name('host.show');

Route::get('/hosts/{user}/photo', function (User $user) {
    abort_unless(
        $user->status === 'approved' && ! $user->is_admin && is_null($user->deactivated_at),
        404
    );

    $path = $user->profile_photo_path;
    abort_unless($path && Storage::disk('local')->exists($path), 404);

    return Storage::disk('local')->response($path, null, [
        'Cache-Control' => 'public, max-age=300',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->name('host.photo');
