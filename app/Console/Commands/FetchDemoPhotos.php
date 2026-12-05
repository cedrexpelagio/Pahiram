<?php

namespace App\Console\Commands;

use Database\Seeders\DemoItemCatalog;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class FetchDemoPhotos extends Command
{
    protected $signature = 'demo:fetch-photos {--dry-run : List the requested photos without making network calls}';

    protected $description = 'Fetch reusable, licensed photos for the demo item catalog';

    private const API_URL = 'https://api.openverse.org/v1/images/';

    public function handle(): int
    {
        $catalog = DemoItemCatalog::items();
        $dryRun = (bool) $this->option('dry-run');
        $this->info('Demo photo catalog: '.count($catalog).' item templates.');

        foreach ($catalog as $item) {
            $slug = Str::slug($item['name']);
            $directory = "seed-cache/{$slug}";
            $disk = Storage::disk('local');
            $existingPhotos = collect($disk->files($directory))
                ->filter(fn (string $path): bool => preg_match('/\.(jpg|png)$/i', $path) === 1
                    && $disk->size($path) <= 5 * 1024 * 1024)
                ->values();
            if (count($existingPhotos) >= 1) {
                $this->line("Cached: {$item['name']} (".count($existingPhotos).' photo(s))');

                continue;
            }

            if ($dryRun) {
                $this->line("Would fetch 1–3 photo(s): {$item['name']} | {$item['category']} | {$item['keyword']}");

                continue;
            }

            try {
                $this->fetchForItem($item, $directory);
            } catch (Throwable $exception) {
                $this->warn("Skipped {$item['name']}: {$exception->getMessage()}");
            }

            usleep(900000);
        }

        return self::SUCCESS;
    }

    /**
     * @param  array{name: string, category: string, description: string, tags: array<int, string>, condition: string, price_per_hour: int, price_per_day: int|null, weekly_discount_percent: int, quantity: int, minimum_hours: int, security_deposit: int, keyword: string}  $item
     */
    private function fetchForItem(array $item, string $directory): void
    {
        $response = $this->search($item['keyword']);
        if (! $response->successful()) {
            throw new \RuntimeException("Openverse returned HTTP {$response->status()}.");
        }

        $results = collect($response->json('results', []))
            ->filter(fn (array $result): bool => $this->isReusableImage($result))
            ->sortByDesc(fn (array $result): int => str_contains(
                mb_strtolower($result['title'] ?? ''),
                mb_strtolower($item['keyword']),
            ) ? 1 : 0)
            ->take(3)
            ->values();

        if ($results->isEmpty()) {
            throw new \RuntimeException('No clearly licensed JPG or PNG results were found.');
        }

        $disk = Storage::disk('local');
        $disk->makeDirectory($directory);
        $credits = [];
        $photoNumber = 0;

        foreach ($results as $result) {
            $download = $this->download($result['url']);
            if (! $download->successful()) {
                $this->warn("Photo unavailable for {$item['name']}: {$result['url']}");

                continue;
            }

            $image = @imagecreatefromstring($download->body());
            if ($image === false) {
                continue;
            }

            $imageInfo = getimagesizefromstring($download->body());
            if (! is_array($imageInfo) || ! in_array($imageInfo['mime'] ?? '', ['image/jpeg', 'image/png'], true)) {
                imagedestroy($image);

                continue;
            }

            $photoNumber++;
            $extension = function_exists('imagejpeg') ? 'jpg' : 'png';
            $file = "{$directory}/".Str::slug($item['name'])."-{$photoNumber}.{$extension}";
            $this->storeResizedImage($image, $disk->path($file), $extension);
            imagedestroy($image);
            if ($disk->size($file) > 5 * 1024 * 1024) {
                $disk->delete($file);
                $photoNumber--;

                continue;
            }

            $credits[] = [
                'title' => $result['title'] ?? 'Untitled',
                'author' => $result['creator'] ?? 'Unknown',
                'license' => strtoupper($result['license'] ?? 'unknown'),
                'url' => $result['foreign_landing_url'] ?? $result['url'],
            ];

            if ($photoNumber >= 3) {
                break;
            }

            usleep(350000);
        }

        if ($photoNumber === 0) {
            $disk->deleteDirectory($directory);

            throw new \RuntimeException('No usable image could be downloaded.');
        }

        $this->writeCredits($item['name'], $credits);
        $this->info("Cached {$photoNumber} photo(s): {$item['name']}");
    }

    private function search(string $keyword): Response
    {
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $response = Http::acceptJson()
                ->connectTimeout(10)
                ->timeout(30)
                ->get(self::API_URL, [
                    'q' => $keyword,
                    'license' => 'cc0,pdm,by',
                    'page_size' => 30,
                ]);

            if ($response->status() !== 429 || $attempt === 4) {
                return $response;
            }

            $retryAfter = (int) $response->header('Retry-After', 2);
            sleep(max(1, min($retryAfter, 30)));
        }

        throw new \RuntimeException('Openverse search did not complete.');
    }

    private function download(string $url): Response
    {
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $response = Http::connectTimeout(10)->timeout(30)->get($url);
            if ($response->status() !== 429 || $attempt === 4) {
                return $response;
            }

            $retryAfter = (int) $response->header('Retry-After', 2);
            sleep(max(1, min($retryAfter, 30)));
        }

        throw new \RuntimeException('Image download did not complete.');
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function isReusableImage(array $result): bool
    {
        $license = strtolower($result['license'] ?? '');
        $format = strtolower($result['filetype'] ?? pathinfo(parse_url($result['url'] ?? '', PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));

        return in_array($license, ['cc0', 'pdm', 'by'], true)
            && in_array($format, ['jpg', 'jpeg', 'png'], true)
            && filter_var($result['url'] ?? null, FILTER_VALIDATE_URL) !== false;
    }

    private function storeResizedImage(\GdImage $image, string $path, string $extension): void
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $newWidth = min(1200, $width);
        $newHeight = (int) round($height * ($newWidth / $width));
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        if ($extension === 'jpg') {
            imagejpeg($resized, $path, 86);
        } else {
            imagepng($resized, $path, 7);
        }
        imagedestroy($resized);
    }

    /**
     * @param  array<int, array{title: string, author: string, license: string, url: string}>  $credits
     */
    private function writeCredits(string $itemName, array $credits): void
    {
        $path = database_path('seeders/photo-credits.md');
        $contents = is_file($path) ? file_get_contents($path) : "# Demo photo credits\n\n| Item | Title | Author | License | URL |\n|---|---|---|---|---|\n";

        foreach ($credits as $credit) {
            $row = sprintf(
                "| %s | %s | %s | %s | [%s](%s) |\n",
                $this->markdownCell($itemName),
                $this->markdownCell($credit['title']),
                $this->markdownCell($credit['author']),
                $credit['license'],
                $this->markdownCell($credit['url']),
                $credit['url'],
            );
            if (! str_contains($contents, $row)) {
                $contents .= $row;
            }
        }

        file_put_contents($path, $contents);
    }

    private function markdownCell(string $value): string
    {
        return str_replace(['|', "\r", "\n"], ['\\|', ' ', ' '], $value);
    }
}
