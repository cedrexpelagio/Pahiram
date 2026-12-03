<?php

use App\Models\Item;
use App\Models\User;
use Illuminate\Http\Request;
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

$loadItemPhotoRecord = function (int $itemId): Item {
    return Item::query()
        ->select(['id', 'user_id', 'is_available', 'hidden_at', 'photos'])
        ->with('user:id,status,is_admin,deactivated_at')
        ->findOrFail($itemId);
};

$authorizeItemPhoto = function (Item $item): void {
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
};

$serveItemPhoto = function (Request $request, string $path) {
    $disk = Storage::disk('local');
    abort_unless($disk->exists($path), 404);

    $absolutePath = $disk->path($path);
    abort_unless(is_file($absolutePath), 404);

    $modifiedAt = filemtime($absolutePath);
    $response = response()->file($absolutePath, [
        'Cache-Control' => 'private, max-age=86400',
        'X-Content-Type-Options' => 'nosniff',
    ]);
    $response->setEtag(hash('sha256', $path . '|' . $modifiedAt . '|' . filesize($absolutePath)));
    $response->setLastModified(\Illuminate\Support\Carbon::createFromTimestamp($modifiedAt));
    $response->setPrivate();
    $response->headers->set('Cache-Control', 'private, max-age=86400');

    if ($response->isNotModified($request)) {
        return $response;
    }

    return $response;
};

Route::get('/item-photos/{item}/{index}', function (Request $request, int $itemId, int $index) use ($loadItemPhotoRecord, $authorizeItemPhoto, $serveItemPhoto) {
    $item = $loadItemPhotoRecord($itemId);
    $authorizeItemPhoto($item);

    $path = array_values($item->photos ?? [])[$index] ?? null;
    abort_unless($path && $item->isOwnPhotoPath($path), 404);

    return $serveItemPhoto($request, $path);
})->whereNumber('index')->name('item.photo');

Route::get('/item-photos/{item}/{index}/thumb', function (Request $request, int $itemId, string $index) use ($loadItemPhotoRecord, $authorizeItemPhoto, $serveItemPhoto) {
    abort_unless(ctype_digit($index), 404);
    $index = (int) $index;

    $item = $loadItemPhotoRecord($itemId);
    $authorizeItemPhoto($item);

    $path = array_values($item->photos ?? [])[$index] ?? null;
    abort_unless($path && $item->isOwnPhotoPath($path), 404);

    $thumbnailPath = app(\App\Services\ItemPhotoThumbnailer::class)->make($path, 480) ?? $path;

    return $serveItemPhoto($request, $thumbnailPath);
})->where('index', '[0-9]+')->name('item.photo.thumb');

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
