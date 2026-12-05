# Codex Task: Demo Data Seeder (10 users, 10 items)

You are a senior Laravel developer working on **Pahiram**, a neighborhood equipment rental app for Lopez, Quezon (Laravel 13, PHP 8.4, Filament v5.12, MySQL via XAMPP).
Create a **DemoDataSeeder** that adds 10 demo members, each with 1 item (10 items total), including generated placeholder photos. Follow this file exactly.

**Do not read or edit `PROGRESS.md` for this task.** The user chose not to log it there.

---

## 1. Locked decisions (do not re-ask, do not change)

| Topic | Decision |
|---|---|
| Delivery | One seeder class: `database/seeders/DemoDataSeeder.php`, run manually with `php artisan db:seed --class=DemoDataSeeder`. |
| `DatabaseSeeder` | **Do not edit it.** The demo seeder must never run automatically. |
| Factories | None. Users are hand-written and fixed. Items come from a hand-written **pool of 20**, and the seeder **picks randomly** from it. |
| Users | 10 members, all **approved, email-verified and active**, none are admins. |
| Items | 10 items, **one per user**, each user gets a **randomly picked** item from the pool. No item is used twice. All available and visible. |
| Photos | Generated placeholder images (PHP GD). No downloads, no external URLs. |
| Database schema | **No migration.** Use existing columns only. |
| Safe re-runs | Running the seeder twice must not create duplicates **and must not reshuffle** items already assigned. Randomness applies only when an item is first created. |

---

## 2. Reading budget (important)

**Do NOT scan or read the whole project.** Never open `vendor/`, `node_modules/` or `database/migrations/`.

Use only these:

| File or command | Why |
|---|---|
| `php artisan db:table users` and `php artisan db:table items` | Exact column names, types, nullability and defaults. This replaces reading migrations. |
| `app/Models/User.php` | Fillable fields, casts (is `password` cast as `hashed`?), whether it uses `MustVerifyEmail`. |
| `app/Models/Item.php` | Fillable, casts (`photos`), relationship names (category, barangay, tags), accepted `condition` values. |
| `app/Filament/App/Resources/Items/` (use `ls -R` on this folder only), then the item form file | The disk and directory used for item photo uploads, the allowed condition options, and the photo limits (1 to 5). |
| `routes/web.php` | Only the `item.photo` route, to confirm how a stored path is resolved. |
| `database/seeders/` (use `ls`), then **one** existing seeder such as `TagSeeder.php` | Copy the code style. |
| `php artisan tinker --execute="..."` | Print the names of categories, tags and a sample of barangays (id and name), and count each table. |
| `extension_loaded('gd')` via tinker or `php -m` | Confirm GD is available. |

If you need any other file, **stop and ask** in the final report.

## 3. Files you may create or edit

**Create:** `database/seeders/DemoDataSeeder.php`

**Do not touch:** `DatabaseSeeder.php`, any model, migration, Filament resource, view, route, `.env`, `composer.json`, `PROGRESS.md`, or any other seeder.

## 4. Environment constraints

- **Node and npm are not installed.** No Vite, no packages. Do not install anything.
- If GD is **not** available, stop and report. Do not install it or switch to downloaded images.
- PHP 8.4, PSR-12, typed code, no unused imports, no `dd()` or `dump()`.
- Never run `migrate:fresh`, `migrate:refresh`, `migrate:rollback` or `db:wipe`. The only database writes allowed are from running this seeder.
- Do not fire the `Registered` event or send any notification or email. Create records directly so no mail is sent.

---

## 5. Seeder requirements

### 5.1 Guards
- Refuse to run in production: `if (app()->environment('production')) { ... abort with a clear message }`.
- Before creating anything, confirm `barangays`, `categories` and `tags` each contain rows. If any is empty, stop with a clear message telling the user which seeder to run first (`BarangaySeeder`, `CategorySeeder`, `TagSeeder`). Do **not** seed those tables yourself.
- Wrap the database writes in a transaction. File writes happen alongside, so on failure report which files were already created.

### 5.2 Users (10)
Hand-write these 10 members. Names are fictional.

| # | Name | Email |
|---|---|---|
| 1 | Maria L. Santos | demo01@pahiram.test |
| 2 | Juan P. Dela Cruz | demo02@pahiram.test |
| 3 | Ana M. Reyes | demo03@pahiram.test |
| 4 | Pedro S. Ramos | demo04@pahiram.test |
| 5 | Liza C. Mendoza | demo05@pahiram.test |
| 6 | Carlo D. Bautista | demo06@pahiram.test |
| 7 | Rosa A. Villanueva | demo07@pahiram.test |
| 8 | Mark T. Aquino | demo08@pahiram.test |
| 9 | Grace R. Fernandez | demo09@pahiram.test |
| 10 | Ramon B. Garcia | demo10@pahiram.test |

Rules:
- Fill first name, last name and middle initial from the table (plus a `name` column if `db:table users` shows one).
- `email_verified_at` = now; `status` = `approved`; `is_admin` = false; `deactivated_at` and the other deactivation fields null; `rejection_reason` null; `submitted_at` and `reviewed_at` = now; `reviewed_by` = the id of the first admin if one exists, else null.
- `barangay_id`: choose **real ids from the seeded barangays**, using 10 **different** barangays (pick them deterministically, for example by a fixed offset, not randomly). Fill `address` and `street_address` with short fictional text such as "Purok 3, Sitio Maligaya".
- `contact_number`: fictional Philippine mobile numbers in `09170000001` to `09170000010` format (`demo01` gets `...001`).
- Password: one shared demo password, stored in a class constant (`private const PASSWORD = 'Demo@12345';`). Hash it correctly: if the `User` model casts `password` as `hashed`, assign the plain value; otherwise use `Hash::make()`. Never double-hash. Print the demo password once in the console output at the end.
- `valid_id_path` and `id_selfie_path`: if the columns are nullable, leave them null. If they are NOT NULL, generate placeholder images the same way as the item photos (5.4) and store them on the private disk under the folder convention the existing sign-up uploads use (check with `ls` on the private storage root, names only). Never commit or display these.
- `profile_photo_path`: null.
- Use `email` as the lookup key (`updateOrCreate`), so re-running does not duplicate users. Use `forceFill`/`forceCreate` if the model's fillable list blocks a column.

### 5.3 Items (10, one per user)
**Random assignment.** Hand-write the pool below as a PHP array inside the seeder. For each of the 10 users, pick **one item at random** from the pool (for example by shuffling the pool once with `Collection::shuffle()` and taking the first 10, so no item repeats). Prices are in pesos. "Daily" blank means no daily rate.

| Item | Hourly | Daily | Weekly discount | Qty | Min hours |
|---|---|---|---|---|---|
| Videoke Set with 2 Microphones | 150 | 1000 | 10 | 1 | 3 |
| Folding Table (6-seater) | 15 | 80 | 0 | 20 | 2 |
| Monobloc Chairs | 5 | 30 | 0 | 50 | 2 |
| Portable Generator 3kVA | 200 | 1200 | 10 | 1 | 3 |
| Party Canopy Tent 3x6m | 120 | 700 | 15 | 2 | 4 |
| Mountain Bike 26" | 60 | 350 | 10 | 3 | 2 |
| Pressure Washer | 100 | 600 | 0 | 1 | 2 |
| Extension Ladder 12ft | 40 | 200 | 5 | 2 | 1 |
| Wireless PA Speaker with Mic | 130 | 800 | 10 | 1 | 3 |
| Camping Tent (4-person) | 70 | | 20 | 4 | 4 |
| Electric Fan (Stand Type) | 20 | 100 | 0 | 6 | 2 |
| Lechon Roasting Rack and Pit Set | 90 | 500 | 10 | 1 | 4 |
| Cordless Power Drill Set | 50 | 250 | 5 | 2 | 2 |
| Projector with Screen | 140 | 900 | 10 | 1 | 3 |
| Gas Stove with Big Pots Set | 80 | 450 | 10 | 2 | 3 |
| Water Dispenser (Hot and Cold) | 25 | 120 | 0 | 3 | 2 |
| Lawn Mower (Gas-Powered) | 110 | 650 | 10 | 1 | 2 |
| Cooler Box (100L) | 30 | 150 | 0 | 5 | 2 |
| Wheelbarrow | 25 | 120 | 0 | 4 | 1 |
| LED Party Light Set | 60 | 350 | 5 | 2 | 3 |

Rules:
- `user_id` = that user; `barangay_id` = the owner's barangay (pickup area).
- **Category:** pick the best match **by name** from the seeded categories (print the list first with tinker). If no good match exists, use any active category and note it in the final report. Never hard-code category ids.
- **Tags:** attach 2 to 4 **active** tags that fit the item (match by name; if a name does not exist, skip it). Never exceed 5. Use `sync` so re-runs do not duplicate pivot rows.
- **Condition:** use only values accepted by the item form and model (check them). Pick each item's condition **at random** from the accepted values, but weight toward good ones (most items good, a few fair).
- **Description:** 2 to 3 plain sentences per item, no hype, no emojis, mention what is included (for example "Includes 2 microphones, cables and a carrying bag"). Fictional but believable.
- `is_available` = true; `hidden_at`, `hidden_reason`, `hidden_by` null.
- **Optional newer columns:** if `db:table items` shows extra columns such as `security_deposit`, `rental_rules` or pickup details, fill them with sensible demo values. If they do not exist, ignore them. Never create columns.
- **Dates:** set `created_at` and `updated_at` explicitly, giving each of the 10 items a **different random day** within the last 10 days (no two items on the same day), so any "newest first" list looks natural.
- **Re-run rule (important):** before picking, check whether the user already owns an item (`withTrashed()`) whose name is in the pool. If so, **skip that user**: keep the item as it is, do not pick another, do not reshuffle. Only users with no pool item get a new random pick. The random pick must also avoid pool items already owned by other demo users.

### 5.4 Placeholder photos
- Generate with PHP **GD** only. Each image: 800x600 JPEG, a solid pastel background (pick a color at random from a fixed list of 8 pastel colors), a slightly darker rounded or plain rectangle in the middle, and the item name drawn with `imagestring` (built-in font, centered; shorten long names if they overflow).
- Each item gets **1 to 3** photos (pick the count at random for each item). Photos of the same item use different background colors and the labels "Photo 1", "Photo 2", and so on, under the name.
- Save on the **private `local` disk**, in the **same directory the item form uses** for uploads. Use deterministic file names such as `demo-videoke-set-1.jpg`.
- Store in `items.photos` the **same format** the item form stores (a JSON array of relative paths on that disk). Confirm by reading the form and the `item.photo` route.
- If a file already exists, skip regenerating it. The `photos` array must always point to files that exist.
- Free GD resources (`imagedestroy` or let PHP 8 handle it) and create the folder if it does not exist.

### 5.5 Output
At the end, print with `$this->command->info()`: the number of users and items created or updated, the demo password, and the login URL hints (`/app` for members).

---

## 6. Phases

### S0. Inspect
Run the commands and read the files in section 2 only. Note in your head (not in `PROGRESS.md`) the column list, condition values, photo directory, category and tag names, and GD availability.

### S1. Write the seeder
Create `database/seeders/DemoDataSeeder.php` following section 5. Run `php -l` on it.

### S2. Run and verify (you run these)
1. `php artisan optimize:clear`
2. `php artisan db:seed --class=DemoDataSeeder` (first run)
3. Verify with tinker:
   - exactly 10 users with emails `demo01@pahiram.test` to `demo10@pahiram.test`, all `status = approved`, verified, `is_admin = false`, `deactivated_at` null, each with a valid `barangay_id`;
   - exactly 10 items for those users, each with a category, a barangay, 2 to 4 tags, a price, and `photos` containing 1 to 3 paths;
   - every path in `photos` exists on the `local` disk (use `Storage::disk('local')->exists(...)`);
   - items have different `created_at` days.
4. Run the seeder a **second time** and confirm the counts are still 10 users and 10 items, **each user still owns the same item as after the first run** (record user email and item name for all 10 after run 1 and compare after run 2), and there are no duplicate tag rows.
5. Confirm no existing real users, items, categories, tags or barangays were changed.

### S3. Commit
1. Run `git branch --show-current`. If it is not `feature/demo-data`, switch to it (`git checkout feature/demo-data`) or create it (`git checkout -b feature/demo-data`). Do not run `git pull`, `merge`, `rebase`, `stash`, `reset`, `clean` or `push`.
2. Run `git status --short`. Leave alone any changes that are not yours.
3. Stage **only** `database/seeders/DemoDataSeeder.php`, by exact path. Never use `git add .` or `git add -A`.
4. Run `git diff --cached --name-only`. It must list exactly that one file. The generated images live under `storage/` and must **not** be staged. `.env` must never appear.
5. Commit with the message: `chore: add demo data seeder (10 users, 10 items)`
6. Run `git log --oneline -3` and report the hash. Do not push.

---

## 7. Stop conditions

Stop and report instead of improvising if:
- GD is not available;
- `barangays`, `categories` or `tags` is empty;
- the photo storage convention (disk, directory or stored format) cannot be determined from the form and the `item.photo` route;
- a required column has no sensible value you can supply from this file;
- you think a migration, a package, or an edit to a file outside section 3 is required;
- verification in S2 fails, or the second run creates duplicates.

## 8. Final report (your last message)

Reply with:
1. The file created, and the commit branch and hash.
2. The demo login: the 10 emails, the shared password, and the URL (`/app`).
3. A table: user, item, category used, tags attached, number of photos.
4. The S2 verification results, including the second-run result.
5. Any category or tag that had to be substituted, and any optional columns you filled.
6. Reminders for the user: this data lives in the **local** database only; to remove it, delete the users with emails `demo%@pahiram.test` (their items go with them if the foreign keys cascade, so check before deleting); push the branch and open the pull request yourself.
