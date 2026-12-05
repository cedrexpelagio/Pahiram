<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\ItemPhotoThumbnailer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('landing', [
        'categories' => Category::where('is_active', true)->orderBy('name')->get(),
        'stats' => [
            'items' => Item::whereNull('hidden_at')->where('is_available', true)->count(),
            'members' => User::where('status', 'approved')->where('is_admin', false)->count(),
            'categories' => Category::where('is_active', true)->count(),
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
    $response->setEtag(hash('sha256', $path.'|'.$modifiedAt.'|'.filesize($absolutePath)));
    $response->setLastModified(Carbon::createFromTimestamp($modifiedAt));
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

    $thumbnailPath = app(ItemPhotoThumbnailer::class)->make($path, 480) ?? $path;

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

    $host = User::query()
        ->whereKey($user->getKey())
        ->with(['barangay', 'hostReviews.reviewer'])
        ->withAvg('hostReviews', 'rating')
        ->withCount('hostReviews')
        ->firstOrFail();

    $items = Item::where('user_id', $user->id)
        ->whereNull('hidden_at')
        ->where('is_available', true)
        ->latest()
        ->get();

    $viewer = auth()->user();
    $canReviewHost = $viewer
        && ! $viewer->is_admin
        && $viewer->status === 'approved'
        && is_null($viewer->deactivated_at)
        && $viewer->isNot($host);

    return view('host', [
        'host' => $host,
        'items' => $items,
        'canReviewHost' => $canReviewHost,
        'existingReview' => $canReviewHost
            ? $host->hostReviews->firstWhere('reviewer_id', $viewer->id)
            : null,
    ]);
})->name('host.show');

Route::post('/hosts/{user}/reviews', function (Request $request, User $user) {
    abort_unless(
        $user->status === 'approved' && ! $user->is_admin && is_null($user->deactivated_at),
        404
    );

    $reviewer = $request->user();
    abort_unless(
        $reviewer
            && ! $reviewer->is_admin
            && $reviewer->status === 'approved'
            && is_null($reviewer->deactivated_at),
        403
    );
    abort_unless($reviewer->isNot($user), 403);

    $validated = $request->validate([
        'rating' => ['required', 'integer', 'between:1,5'],
        'comment' => ['nullable', 'string', 'max:1000'],
    ]);

    $user->hostReviews()->updateOrCreate(
        ['reviewer_id' => $reviewer->id],
        [
            'rating' => (int) $validated['rating'],
            'comment' => filled($validated['comment'] ?? null) ? $validated['comment'] : null,
        ]
    );

    return redirect()
        ->route('host.show', $user)
        ->with('status', 'Your rating has been saved.');
})->middleware(['auth', 'throttle:10,1'])->name('host.reviews.store');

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
