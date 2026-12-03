<?php

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\Category;
use App\Models\Item;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DemoDataSeeder extends Seeder
{
    private const PASSWORD = 'Demo@12345';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('DemoDataSeeder cannot run in production.');

            return;
        }

        foreach (['barangays' => Barangay::class, 'categories' => Category::class, 'tags' => Tag::class] as $table => $model) {
            if ($model::query()->exists()) {
                continue;
            }

            $seeder = ucfirst(rtrim($table, 's')) . 'Seeder';
            $this->command->error("The {$table} table is empty. Run {$seeder} first.");

            return;
        }

        $users = [
            ['Maria', 'Santos', 'L', 'demo01@pahiram.test', '09170000001'],
            ['Juan', 'Dela Cruz', 'P', 'demo02@pahiram.test', '09170000002'],
            ['Ana', 'Reyes', 'M', 'demo03@pahiram.test', '09170000003'],
            ['Pedro', 'Ramos', 'S', 'demo04@pahiram.test', '09170000004'],
            ['Liza', 'Mendoza', 'C', 'demo05@pahiram.test', '09170000005'],
            ['Carlo', 'Bautista', 'D', 'demo06@pahiram.test', '09170000006'],
            ['Rosa', 'Villanueva', 'A', 'demo07@pahiram.test', '09170000007'],
            ['Mark', 'Aquino', 'T', 'demo08@pahiram.test', '09170000008'],
            ['Grace', 'Fernandez', 'R', 'demo09@pahiram.test', '09170000009'],
            ['Ramon', 'Garcia', 'B', 'demo10@pahiram.test', '09170000010'],
        ];

        $pool = [
            ['Videoke Set with 2 Microphones', 150, 1000, 10, 1, 3, 'Events and Party', ['Videoke', 'Microphone', 'Sound System', 'Party'], 'Includes two microphones, cables and a carrying bag. The set is suitable for a small family gathering.'],
            ['Folding Table (6-seater)', 15, 80, 0, 20, 2, 'Furniture', ['Tables and Chairs', 'Furniture', 'Events'], 'Includes one folding table with space for six people. It folds flat for transport and storage.'],
            ['Monobloc Chairs', 5, 30, 0, 50, 2, 'Furniture', ['Tables and Chairs', 'Furniture', 'Events'], 'Includes a set of sturdy monobloc chairs. The chairs are cleaned before pickup.'],
            ['Portable Generator 3kVA', 200, 1200, 10, 1, 3, 'Tools and Equipment', ['Generator', 'Portable', 'Outdoor', 'Heavy-duty'], 'Includes the generator, power cables and a basic operating guide. Please bring fuel for the rental period.'],
            ['Party Canopy Tent 3x6m', 120, 700, 15, 2, 4, 'Events and Party', ['Party', 'Events', 'Outdoor', 'Tent'], 'Includes the canopy frame, cover and tie-down ropes. Setup space should be level and clear.'],
            ['Mountain Bike 26"', 60, 350, 10, 3, 2, 'Sports and Outdoor', ['Bicycle', 'Sports', 'Outdoor', 'Fitness'], 'Includes one 26-inch mountain bike and a basic lock. A helmet is not included.'],
            ['Pressure Washer', 100, 600, 0, 1, 2, 'Tools and Equipment', ['Pressure Washer', 'Cleaning', 'Tools', 'Portable'], 'Includes the pressure washer, hose and spray wand. A nearby water connection is needed.'],
            ['Extension Ladder 12ft', 40, 200, 5, 2, 1, 'Tools and Equipment', ['Ladder', 'Construction', 'Heavy-duty', 'Tools'], 'Includes one 12-foot extension ladder. Check the locking points before each use.'],
            ['Wireless PA Speaker with Mic', 130, 800, 10, 1, 3, 'Electronics and Gadgets', ['Speaker', 'Wireless', 'Microphone', 'Events'], 'Includes one speaker, wireless microphone and charging cable. The battery should be charged before use.'],
            ['Camping Tent (4-person)', 70, null, 20, 4, 4, 'Sports and Outdoor', ['Camping', 'Tent', 'Outdoor', 'Travel'], 'Includes the tent body, poles, pegs and carry bag. It sleeps up to four people.'],
            ['Electric Fan (Stand Type)', 20, 100, 0, 6, 2, 'Appliances', ['Appliance', 'Indoor', 'Portable'], 'Includes one stand fan with its power cord. The height can be adjusted for indoor use.'],
            ['Lechon Roasting Rack and Pit Set', 90, 500, 10, 1, 4, 'Kitchen and Catering', ['Cooking', 'Kitchen', 'Events', 'Heavy-duty'], 'Includes the roasting rack, charcoal pit and turning handle. Charcoal and food are not included.'],
            ['Cordless Power Drill Set', 50, 250, 5, 2, 2, 'Tools and Equipment', ['Drill', 'Power Tool', 'Tools', 'Rechargeable'], 'Includes a cordless drill, charger and assorted bits in a case. The battery is provided charged.'],
            ['Projector with Screen', 140, 900, 10, 1, 3, 'Electronics and Gadgets', ['Projector', 'Electronics', 'Events', 'Portable'], 'Includes a projector, power cable and portable screen. A compatible playback device is not included.'],
            ['Gas Stove with Big Pots Set', 80, 450, 10, 2, 3, 'Kitchen and Catering', ['Kitchen', 'Cooking', 'Events'], 'Includes a gas stove and two large cooking pots. LPG is not included.'],
            ['Water Dispenser (Hot and Cold)', 25, 120, 0, 3, 2, 'Appliances', ['Appliance', 'Kitchen', 'Indoor'], 'Includes one hot and cold water dispenser. Water containers are not included.'],
            ['Lawn Mower (Gas-Powered)', 110, 650, 10, 1, 2, 'Farm and Garden', ['Lawn Mower', 'Garden', 'Farming', 'Outdoor'], 'Includes the mower and collection bag. Please return it free of grass clippings.'],
            ['Cooler Box (100L)', 30, 150, 0, 5, 2, 'Sports and Outdoor', ['Outdoor', 'Camping', 'Travel', 'Portable'], 'Includes one 100-liter cooler box with a fitted lid. Ice and drinks are not included.'],
            ['Wheelbarrow', 25, 120, 0, 4, 1, 'Farm and Garden', ['Garden', 'Farming', 'Tools', 'Outdoor'], 'Includes one wheelbarrow with a single wheel and handles. It is suited to light garden and yard work.'],
            ['LED Party Light Set', 60, 350, 5, 2, 3, 'Events and Party', ['Lights', 'Party', 'Events', 'Indoor'], 'Includes a set of LED party lights and power adapters. Mounting hardware is not included.'],
        ];

        $barangayIds = Barangay::query()->orderBy('id')->limit(10)->pluck('id')->all();
        if (count($barangayIds) < 10) {
            $this->command->error('At least 10 barangays are required to assign unique demo locations.');

            return;
        }

        $poolNames = array_column($pool, 0);
        $occupiedNames = Item::withTrashed()->whereIn('name', $poolNames)->pluck('name')->all();
        $demoEmails = array_column($users, 3);
        $demoUserIds = User::query()->whereIn('email', $demoEmails)->pluck('id');
        $alreadyAssigned = Item::withTrashed()
            ->whereIn('user_id', $demoUserIds)
            ->whereIn('name', $poolNames)
            ->pluck('name')
            ->all();
        $availablePool = array_values(array_filter($pool, fn (array $item) => ! in_array($item[0], $occupiedNames, true)));
        if (count($availablePool) < count($users) - count($alreadyAssigned)) {
            $this->command->error('There are not enough unused demo items in the pool to assign one to each remaining demo member. No records were changed.');

            return;
        }

        $plannedItems = collect($availablePool)->shuffle()->take(count($users))->values()->all();
        $categories = Category::query()->where('is_active', true)->get()->keyBy('name');
        $activeTags = Tag::query()->where('is_active', true)->get()->keyBy('name');
        $adminId = User::query()->where('is_admin', true)->orderBy('id')->value('id');
        $conditions = ['brand_new', 'good', 'good', 'good', 'good', 'good', 'good', 'fair'];
        $pastDays = collect(range(0, 9))->shuffle()->values()->all();
        $createdFiles = [];
        $userCount = 0;
        $itemCount = 0;
        $report = [];

        try {
            DB::transaction(function () use ($users, $pool, $plannedItems, $barangayIds, $adminId, $categories, $activeTags, $conditions, $pastDays, &$createdFiles, &$userCount, &$itemCount, &$report): void {
                foreach ($users as $index => [$firstName, $lastName, $middleInitial, $email, $contactNumber]) {
                    $now = now();
                    $user = User::query()->updateOrCreate(
                        ['email' => $email],
                        [
                            'name' => "{$firstName} {$middleInitial}. {$lastName}",
                            'first_name' => $firstName,
                            'last_name' => $lastName,
                            'middle_initial' => $middleInitial,
                            'password' => self::PASSWORD,
                            'email_verified_at' => $now,
                            'status' => 'approved',
                            'is_admin' => false,
                            'deactivated_at' => null,
                            'deactivation_reason' => null,
                            'deactivated_by' => null,
                            'rejection_reason' => null,
                            'submitted_at' => $now,
                            'reviewed_at' => $now,
                            'reviewed_by' => $adminId,
                            'barangay_id' => $barangayIds[$index],
                            'address' => 'Purok ' . (($index % 5) + 1) . ', Sitio Maligaya',
                            'street_address' => 'Purok ' . (($index % 5) + 1) . ', Sitio Maligaya',
                            'contact_number' => $contactNumber,
                            'valid_id_path' => null,
                            'id_selfie_path' => null,
                            'profile_photo_path' => null,
                        ],
                    );
                    $user->forceFill([
                        'status' => 'approved',
                        'is_admin' => false,
                        'deactivated_at' => null,
                        'deactivation_reason' => null,
                        'deactivated_by' => null,
                        'rejection_reason' => null,
                        'submitted_at' => $now,
                        'reviewed_at' => $now,
                        'reviewed_by' => $adminId,
                        'email_verified_at' => $now,
                    ])->save();
                    $userCount++;

                    $existing = Item::withTrashed()->where('user_id', $user->id)->whereIn('name', array_column($pool, 0))->first();
                    if ($existing) {
                        $report[] = [$email, $existing->name, $existing->category?->name ?? 'Unknown', $existing->tags()->pluck('tags.name')->all(), count($existing->photos ?? [])];

                        continue;
                    }

                    $itemData = array_shift($plannedItems);
                    if (! $itemData) {
                        throw new \RuntimeException("No unused item remains for {$email}.");
                    }

                    [$name, $hourly, $daily, $discount, $quantity, $minimumHours, $categoryName, $tagNames, $description] = $itemData;
                    $category = $categories->get($categoryName) ?? $categories->get('Others') ?? $categories->first();
                    $tags = collect($tagNames)->map(fn (string $tagName) => $activeTags->get($tagName))->filter()->take(4)->values();
                    if ($tags->count() < 2) {
                        $tags = $tags->merge($activeTags->whereNotIn('id', $tags->pluck('id'))->take(2 - $tags->count()))->unique('id');
                    }

                    $photoCount = random_int(1, 3);
                    $photos = $this->makePhotos($user->id, $name, $photoCount, $createdFiles);
                    $day = $pastDays[$itemCount];
                    $createdAt = now()->subDays($day)->setTime(random_int(8, 19), random_int(0, 59));
                    $item = new Item;
                    $item->forceFill([
                        'user_id' => $user->id,
                        'category_id' => $category->id,
                        'barangay_id' => $user->barangay_id,
                        'name' => $name,
                        'description' => $description,
                        'price_per_hour' => $hourly,
                        'price_per_day' => $daily,
                        'weekly_discount_percent' => $discount,
                        'security_deposit' => 0,
                        'quantity' => $quantity,
                        'condition' => $conditions[array_rand($conditions)],
                        'minimum_hours' => $minimumHours,
                        'photos' => $photos,
                        'is_available' => true,
                        'hidden_at' => null,
                        'hidden_reason' => null,
                        'hidden_by' => null,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ])->save();
                    $item->tags()->sync($tags->pluck('id')->all());
                    $itemCount++;
                    $report[] = [$email, $name, $category->name, $tags->pluck('name')->all(), count($photos)];
                }
            });
        } catch (Throwable $exception) {
            $files = $createdFiles === [] ? 'none' : implode(', ', $createdFiles);
            throw new \RuntimeException("Demo data transaction failed. Newly created photo files that remain: {$files}. {$exception->getMessage()}", 0, $exception);
        }

        $this->command->info("Demo users created or updated: {$userCount}");
        $this->command->info("Demo items created or updated: {$itemCount}");
        $this->command->info('Demo password: ' . self::PASSWORD);
        $this->command->info('Member login: /app');
        $this->command->table(['User', 'Item', 'Category', 'Tags', 'Photos'], array_map(fn (array $row) => [$row[0], $row[1], $row[2], implode(', ', $row[3]), $row[4]], $report));
    }

    /** @param list<string> $createdFiles
     *  @return list<string>
     */
    private function makePhotos(int $userId, string $itemName, int $count, array &$createdFiles): array
    {
        $disk = Storage::disk('local');
        $directory = "items/photos/{$userId}";
        $disk->makeDirectory($directory);
        $slug = Str::slug($itemName);
        $pastels = [
            [242, 221, 221], [222, 235, 224], [221, 231, 244], [246, 235, 209],
            [235, 224, 243], [216, 238, 235], [244, 226, 206], [229, 231, 214],
        ];
        $paths = [];

        for ($number = 1; $number <= $count; $number++) {
            $path = "{$directory}/demo-{$slug}-{$number}.jpg";
            $paths[] = $path;
            if ($disk->exists($path)) {
                continue;
            }

            $image = imagecreatetruecolor(800, 600);
            if ($image === false) {
                throw new \RuntimeException("Could not create placeholder image for {$itemName}.");
            }

            $background = $pastels[array_rand($pastels)];
            $backgroundColor = imagecolorallocate($image, ...$background);
            $panelColor = imagecolorallocate($image, max(0, $background[0] - 20), max(0, $background[1] - 20), max(0, $background[2] - 20));
            $textColor = imagecolorallocate($image, 45, 55, 65);
            imagefill($image, 0, 0, $backgroundColor);
            imagefilledrectangle($image, 100, 165, 700, 435, $panelColor);

            $label = mb_strlen($itemName) > 28 ? mb_substr($itemName, 0, 25) . '...' : $itemName;
            $font = 5;
            $labelWidth = imagefontwidth($font) * strlen($label);
            imagestring($image, $font, max(12, (800 - $labelWidth) / 2), 270, $label, $textColor);
            $photoLabel = 'Photo ' . $number;
            $photoWidth = imagefontwidth(4) * strlen($photoLabel);
            imagestring($image, 4, (800 - $photoWidth) / 2, 315, $photoLabel, $textColor);

            $absolutePath = $disk->path($path);
            if (! imagejpeg($image, $absolutePath, 88)) {
                imagedestroy($image);
                throw new \RuntimeException("Could not save placeholder image: {$path}.");
            }

            imagedestroy($image);
            $createdFiles[] = $path;
        }

        return $paths;
    }
}
