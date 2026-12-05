<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoItemSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedMembers();
    }

    /**
     * @return array<int, array{user_id: int, item_count: int, skipped: array<int, string>}>
     */
    public function seedMembers(?int $userId = null): array
    {
        $users = User::query()
            ->where('status', 'approved')
            ->where('is_admin', false)
            ->whereNull('deactivated_at')
            ->when($userId !== null, fn ($query) => $query->whereKey($userId))
            ->orderBy('id')
            ->get();
        $categories = Category::query()->where('is_active', true)->get()->keyBy('name');
        $tags = Tag::query()->where('is_active', true)->get()->keyBy('name');
        $disk = Storage::disk('local');
        $results = [];

        foreach ($users as $user) {
            mt_srand((int) $user->id);
            $templates = DemoItemCatalog::items();
            shuffle($templates);
            $selected = array_slice($templates, 0, 10);
            $createdCount = 0;
            $skipped = [];

            foreach ($selected as $template) {
                $existing = Item::withTrashed()
                    ->where('user_id', $user->id)
                    ->where('name', $template['name'])
                    ->exists();
                if ($existing) {
                    continue;
                }

                $category = $categories->get($template['category']);
                $templateTags = collect($template['tags'])
                    ->map(fn (string $name) => $tags->get($name))
                    ->filter();
                $cachedPhotos = $this->cachedPhotos($template);
                if ($category === null || $templateTags->count() < 2 || $cachedPhotos->isEmpty() || $user->barangay_id === null) {
                    $reason = $category === null
                        ? 'active category is unavailable'
                        : ($templateTags->count() < 2
                            ? 'fewer than two active catalog tags are available'
                            : ($user->barangay_id === null ? 'member has no barangay' : 'no cached photo'));
                    $skipped[] = "{$template['name']} ({$reason})";

                    continue;
                }

                $photoPaths = $this->copyPhotos($disk, $cachedPhotos->take(mt_rand(1, min(3, $cachedPhotos->count())))->all(), $user, $template);
                $createdAt = now()->subSeconds(mt_rand(0, 30 * 24 * 60 * 60));
                $item = $user->items()->firstOrCreate(['name' => $template['name']], [
                    'category_id' => $category->id,
                    'barangay_id' => $user->barangay_id,
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'price_per_hour' => $template['price_per_hour'],
                    'price_per_day' => $template['price_per_day'],
                    'weekly_discount_percent' => $template['weekly_discount_percent'],
                    'security_deposit' => $template['security_deposit'],
                    'quantity' => $template['quantity'],
                    'condition' => $template['condition'],
                    'minimum_hours' => $template['minimum_hours'],
                    'photos' => $photoPaths,
                    'is_available' => mt_rand(1, 10) <= 9,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                if ($item->wasRecentlyCreated) {
                    $item->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
                    $item->tags()->sync($templateTags->take(5)->pluck('id')->all());
                    $createdCount++;
                }
            }

            $results[] = ['user_id' => (int) $user->id, 'item_count' => $createdCount, 'skipped' => $skipped];
            $this->command?->info("User {$user->id}: created {$createdCount} item(s).");
            foreach ($skipped as $itemName) {
                $this->command?->warn("Skipped for user {$user->id}: {$itemName}");
            }
        }

        if ($users->isEmpty()) {
            $this->command?->warn($userId === null
                ? 'No approved, active, non-admin members were found.'
                : "User {$userId} is not an approved, active, non-admin member.");
        }

        return $results;
    }

    /**
     * @param  array{name: string, category: string, description: string, tags: array<int, string>, condition: string, price_per_hour: int, price_per_day: int|null, weekly_discount_percent: int, quantity: int, minimum_hours: int, security_deposit: int, keyword: string}  $template
     * @return Collection<int, string>
     */
    private function cachedPhotos(array $template): Collection
    {
        $directory = 'seed-cache/'.Str::slug($template['name']);

        return collect(Storage::disk('local')->files($directory))
            ->filter(fn (string $path): bool => preg_match('/\.(jpg|png)$/i', $path) === 1
                && Storage::disk('local')->size($path) <= 5 * 1024 * 1024)
            ->sort()
            ->values();
    }

    /**
     * @param  array<int, string>  $cachePaths
     * @param  array{name: string, category: string, description: string, tags: array<int, string>, condition: string, price_per_hour: int, price_per_day: int|null, weekly_discount_percent: int, quantity: int, minimum_hours: int, security_deposit: int, keyword: string}  $template
     * @return array<int, string>
     */
    private function copyPhotos(Filesystem $disk, array $cachePaths, User $user, array $template): array
    {
        $folder = "items/photos/{$user->id}";
        $disk->makeDirectory($folder);
        $paths = [];

        foreach ($cachePaths as $index => $cachePath) {
            $extension = strtolower(pathinfo($cachePath, PATHINFO_EXTENSION));
            if (! in_array($extension, ['jpg', 'png'], true)) {
                continue;
            }

            $fileName = 'demo-'.Str::slug($template['name']).'-'.($index + 1).'.'.$extension;
            $targetPath = "{$folder}/{$fileName}";
            if (! $disk->exists($targetPath)) {
                $disk->copy($cachePath, $targetPath);
            }
            $paths[] = $targetPath;
        }

        return array_values(array_unique($paths));
    }
}
