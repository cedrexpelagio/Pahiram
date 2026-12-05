# Codex Task: Optimize the Item Feed Load Time

You are a senior Laravel/Filament developer working on **Pahiram** (Laravel 13, PHP 8.4, Filament v5.12, MySQL via XAMPP).
The member **Item Feed** page (`/app/item-feed`, infinite scroll) is slow on first load: the user waits a long time **before any card appears**. Measure first, fix what the measurements show, then measure again. Follow this file exactly and update `PROGRESS.md` after every phase.

---

## 1. Locked decisions (do not re-ask, do not change)

| Topic | Decision |
|---|---|
| Problem | Slow **first page load** (before any card appears). |
| Photos | Add **cache headers** to the item photo route **and** serve **smaller thumbnails** in the feed. |
| Database | A migration adding **indexes** is allowed, but only indexes justified by `EXPLAIN` (section 5, P2). |
| Behavior | The feed must look and behave exactly as before: same cards, same filters on who/what is visible, newest first, infinite scroll. Do not change features. |
| Page size | Change to **6 initial, 6 per load, max 90** (smaller first page = less HTML and fewer image requests). |
| Security | Thumbnails must use the **same access rules** as the original photo route. No public photo URLs. |
| Out of scope | Search, filters, new features, redesign, caching the feed result in `Cache::remember`, and column `select()` micro-optimizations (not worth it for a small table unless profiling proves otherwise). |

---

## 2. Reading budget (important)

**Do NOT scan or read the whole project.** Never open `vendor/`, `node_modules/` or `storage/` contents (except the thumbnail folder you create).

You may use **only** these:

| File or command | Why |
|---|---|
| `PROGRESS.md` | Read it **fully, first**. Use the next free feature number. You will append to it. |
| `app/Filament/App/Pages/ItemFeed.php` | The feed query and paging logic. |
| `resources/views/filament/app/pages/item-feed.blade.php` | The card markup, image tags, scroll sentinel. |
| `php artisan route:list --name=item.photo` | Find the action behind the photo route. Then open **only** `routes/web.php` (the photo route) or the controller it names. |
| `app/Policies/ItemPolicy.php` | **Read only**, to copy how the photo route authorizes. Do not edit it. |
| `app/Models/Item.php` | **Read only**: relationship names, casts, soft deletes. Do not edit it. |
| `.env` | **Only** these keys, with `grep -E "^(APP_DEBUG\|APP_ENV\|SESSION_DRIVER\|CACHE_STORE\|QUEUE_CONNECTION\|LOG_LEVEL)=" .env`. **Never print or open the rest of `.env`** (it holds the Gmail App Password). |
| `php artisan tinker --execute="..."` | Timing, query counts, `SHOW INDEX FROM items`, `EXPLAIN`, GD checks. No files are needed for this. |
| `php artisan list filament` | Check whether `filament:optimize` exists in this version. |
| `php -i` filtered for `opcache` | Report only, see P5. |

If you need any other file, **stop and ask** in the final report.

## 3. Files you may create or edit

**Create:**
1. `app/Services/ItemPhotoThumbnailer.php` (small class that builds and caches thumbnails)
2. One migration: `php artisan make:migration add_feed_indexes_to_items_table --table=items` (only if P2 justifies it)

**Edit:**
- `app/Filament/App/Pages/ItemFeed.php`
- `resources/views/filament/app/pages/item-feed.blade.php`
- `routes/web.php` **or** the controller behind `item.photo` (cache headers, and the new thumbnail route)
- `PROGRESS.md` (append only)

**Do not touch:** `Item.php`, `ItemForm.php`, `ItemsTable.php`, `ItemPolicy.php`, `User.php`, any seeder, `.env`, `composer.json`, `php.ini`, `host.blade.php`, the landing page, or any admin-panel file. `Item.php` and the item form and table are shared with a teammate.

## 4. Environment constraints

- **Node and npm are not installed.** No Vite, no packages. Do not install anything.
- Thumbnails use **PHP GD** only. Check GD first. If GD is missing, skip P4's generation and fall back to serving the original (still with cache headers), and report it.
- Filament's compiled CSS only has the classes Filament uses. Keep inline `style` attributes and Filament components in the view. Do not rely on arbitrary Tailwind classes.
- Run PHP commands from inside the `Pahiram` project folder.
- Run `php artisan migrate` **once** (only for your new migration). Never run `migrate:fresh`, `migrate:refresh`, `migrate:rollback` or `db:wipe`.
- PHP 8.4, PSR-12, typed code, no unused imports, no `dd()`/`dump()` leftovers. Escape all output.

---

## 5. Phases

### P0. Inspect and baseline (do this before changing anything)
Read the files in section 2. Then measure the **current** behavior with demo or existing data (log in as an approved member with `Auth::login(...)` inside the tinker command; if no member has items from others, say so):
1. **Query count and time** for the feed's initial load (`DB::listen` or `DB::enableQueryLog()`), and whether the same query runs more than once per request.
2. **Per-card cost:** any filesystem call, extra query, or heavy helper inside the Blade loop (for example `Storage::exists`, `getimagesize`, lazy-loaded relations).
3. **Photo route cost:** the number of queries it runs, and whether it sends any cache headers (`Cache-Control`, `ETag`, `Last-Modified`).
4. **Size of the photos on disk** for the feed items (KB each).
5. **Config signals (read only):** the `.env` keys above, plus `SHOW INDEX FROM items`.
6. Optional: if you can time a full in-process request to `/app/item-feed` within a few attempts, do so. If it is awkward, skip it and rely on items 1 to 4. **Do not spend long on this.**

Write the baseline into `PROGRESS.md` as a table (see section 7). State your **hypothesis** of what is slow, based on numbers, before fixing anything.

### P1. Page-level fixes (`ItemFeed.php` and the Blade view)
Fix only what P0 showed, and always apply these:
1. Set page size constants: initial 6, step 6, max 90 (replace the earlier 9 and 90). Keep the `hasMore` logic (fetch size + 1).
2. The item query must run **once** per request. If the Blade view or Livewire re-evaluates it (for example calling a method several times), compute it once and reuse it (a `#[Computed]` property or `getViewData()`).
3. No N+1: every relation used in the view is eager loaded. No lazy loading inside the loop.
4. Remove any filesystem or image-inspection call from the loop. The view must not touch the disk.
5. Keep the visibility rules and ordering exactly the same.
6. Image tags: `loading="lazy"` and `decoding="async"` on every card image **except the first two**, which use `loading="eager"` (and `fetchpriority="high"` on the first). Keep the fixed aspect ratio so the layout does not jump.

Do **not** add `wire:init` skeleton loading in this phase. Consider it only in P6, if measurements still show the initial HTML is slow after P1 to P5.

### P2. Indexes (only if justified)
1. Run `SHOW INDEX FROM items` and `EXPLAIN` on the feed query (use the SQL from `DB::getQueryLog()`).
2. Add an index **only if** `EXPLAIN` shows a full table scan or a filesort on `items` that an index would remove, **or** the table is expected to grow and the index matches the query (equality columns first, then the sort column). A likely candidate is a composite index covering `deleted_at`, `hidden_at`, `is_available`, `created_at` (confirm the order with `EXPLAIN`).
3. Add at most **2** indexes. Check existing indexes first so you never duplicate one (foreign keys already have indexes). Give indexes explicit names such as `items_feed_idx`.
4. The migration must have a working `down()` that drops exactly what `up()` adds.
5. With only a handful of rows MySQL may ignore an index. If so, still add it when the reasoning in step 2 holds, and say honestly in `PROGRESS.md` that it will not show a speedup on small data. If you cannot justify any index, **skip the migration** and say why.
6. Run `php artisan migrate` once and confirm with `SHOW INDEX FROM items` and a fresh `EXPLAIN`.

### P3. Photo route: cache headers and conditional requests
Edit the existing `item.photo` route (or its controller). Keep its authorization **exactly as is**.
1. Add `Cache-Control: private, max-age=86400` (private, because the files are access-controlled; **never** `public`).
2. Add `ETag` and `Last-Modified` from the file, and answer a matching conditional request with **304 Not Modified** (for example `$response->setAutoEtag()`, `setAutoLastModified()`, then `if ($response->isNotModified($request)) return $response;`).
3. Make the route cheap: load the item with only what authorization needs, and avoid extra queries.
4. A missing file must return 404, not a 500.
5. Do not change who is allowed to see a photo.

### P4. Feed thumbnails
Create `app/Services/ItemPhotoThumbnailer.php`:
- Input: the original path on the private `local` disk and a target width (use **480 px**, height proportional, JPEG quality **75**).
- Output: the path of a cached thumbnail on the same private disk, in a dedicated folder such as `item-thumbs/`.
- **Cache key** = a hash of the original path, its last-modified time and the width, so replacing a photo automatically produces a new thumbnail (no stale thumbnails).
- Supported inputs: JPEG, PNG, WebP (and GIF if GD supports it). Convert transparency to a white background when saving JPEG.
- Skip enlarging: if the original is already 480 px wide or smaller, return the original path.
- Memory safety: read dimensions first with `getimagesize`; if the pixel count is above about 40 million, or GD cannot read the file, **fall back to the original** and `report()` the problem. Never let one bad image cause a 500.
- Write to a temp file, then rename, so a half-written thumbnail is never served.
- Create the folder if missing.

Add a route `GET /item-photos/{item}/{index}/thumb`, name `item.photo.thumb`:
- **Same middleware and same authorization** as `item.photo` (copy it exactly).
- Validate that `{index}` is an integer that exists in the item's `photos` array, else 404.
- Serve the thumbnail with the same cache headers and conditional-request handling as P3.
- If thumbnail generation fails, serve the original photo through the same response path.

In the feed Blade view, use `route('item.photo.thumb', ...)` for card images. Leave all other places (My Items table, host profile, forms) on the original `item.photo` route. Give the `<img>` the same `alt` text as before.

Never commit generated thumbnails. They live under `storage/`.

### P5. Framework caches and config review (report only)
1. Run `php artisan optimize` and, if it exists (check `php artisan list filament`), `php artisan filament:optimize`. Measure the effect on the in-process timing from P0 if you have one.
2. **Then run `php artisan optimize:clear`** (and `php artisan filament:optimize-clear` if it exists), so cached config and routes do not go stale for the team during development. Do not leave caches enabled.
3. **Report, do not change**, these findings so the user can decide: `APP_DEBUG` value, `SESSION_DRIVER` and `CACHE_STORE` (database drivers add queries to every request, including every photo request), whether OPcache is enabled (`php -i`), and your measurement of whether many image requests are queuing. State clearly if the evidence is only a hypothesis (for example, a single-process `php artisan serve` handling one request at a time).
4. Give the user a short "demo day" command list: what to run before presenting, and how to clear caches afterwards.

### P6. Measure again and decide
Repeat the P0 measurements with the same data and compare. If the initial HTML or query is **still** the bottleneck, and **only then**, you may add a lightweight loading state: render the page shell with 3 skeleton cards and load the items with `wire:init`. Justify it with numbers in `PROGRESS.md`. Otherwise do not add it.

### P7. Manual test checklist (for the user)
Write this into `PROGRESS.md` as "Pending user tests". Only the user can mark it done.
1. Open `/app/item-feed` with browser DevTools, Network tab. Record the Document load time, the number of image requests, and the total image size. Compare with the numbers recorded in `PROGRESS.md` before the changes.
2. Feed images use the `/thumb` URLs and are clearly smaller than the originals.
3. Reload the page: images come from the browser cache or answer 304, not a full download.
4. Scrolling to the bottom still loads the next 6 cards, with no duplicates and no jump.
5. A logged-out visitor cannot open a `/item-photos/.../thumb` URL.
6. The thumbnail of a paused, hidden or archived item, or an item of a deactivated owner, is denied by the same rule as the original photo.
7. My Items and the host profile still show the original photos correctly.
8. Replace an item's photo, then reload the feed: the new photo appears, not the old one.
9. An item whose photo file is missing shows the placeholder or 404 for that image, never a server error.
10. The feed shows the same items in the same order as before the change.

### P8. Commit (after P6 passes; do not wait for P7)
1. Run `git branch --show-current`. If it is not `feature/feed-performance`, switch to it (`git checkout feature/feed-performance`) or create it (`git checkout -b feature/feed-performance`). Do not run `git pull`, `merge`, `rebase`, `stash`, `reset`, `clean` or `push`.
2. Run `git status --short`. Leave alone any changes that are not yours.
3. Stage **only** your files, by exact path. Never use `git add .` or `git add -A`:
   - `app/Services/ItemPhotoThumbnailer.php`
   - `app/Filament/App/Pages/ItemFeed.php`
   - `resources/views/filament/app/pages/item-feed.blade.php`
   - `routes/web.php` and/or the photo controller, only if you changed it
   - the new migration, only if you created it
   - `PROGRESS.md`
4. Run `git diff --cached --name-only` and confirm the list matches. `.env`, thumbnails, screenshots, logs and anything under `storage/` must never appear. If something unexpected is staged, run `git restore --staged <path>` and report it.
5. Commit with the message: `perf: speed up item feed with thumbnails, photo caching and indexes`
6. Run `git log --oneline -3`. Do not push. The user pushes and opens the pull request.

---

## 6. Quality bar

- Measure, then change. Every change must be traceable to a number from P0, or to a rule in this file.
- Short, readable code. Comments only where the reason is not obvious (for example, why the thumbnail key includes the modified time).
- No dead code, no debug output, no unrelated refactors. Problems elsewhere go under "Observations" in `PROGRESS.md`; leave them.
- Be honest in the report: if something did not help, or cannot be measured here, say so.

## 7. Progress reporting (mandatory)

**Append** this block to the end of `PROGRESS.md` at the start of P0, all rows `pending`, and update each row right after its phase finishes. Do not rewrite earlier sections. Use the next free feature number.

```markdown
## Feature N: Item feed performance
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| P0 Inspect and baseline | pending | PROGRESS.md | |
| P1 Page-level fixes | pending | | |
| P2 Indexes | pending | | |
| P3 Photo cache headers | pending | | |
| P4 Thumbnails | pending | | |
| P5 Caches and config review | pending | | |
| P6 Measure again | pending | | |
| P7 User tests | pending | | Waiting for user confirmation |
| P8 Commit | pending | | Branch feature/feed-performance; not pushed |

### Baseline vs after
| Metric | Before | After |
|---|---|---|
| Queries on initial load | | |
| Query time (ms) | | |
| Queries per photo request | | |
| Cache headers on photos | none / ... | ... |
| Avg photo size served in feed (KB) | | |
| In-process request time (ms), if measured | | |

Hypothesis of the main cause: <one line>
Next step: <one line>
Blockers: <none or description>
Needs confirmation: <anything you were not allowed to change>
Observations: <issues noticed elsewhere, not fixed; config findings from P5>
```

Status values: `pending`, `in progress`, `done`, `blocked`. "Check result" holds real command outcomes, never guesses. Never mark P7 `done`.

## 8. Stop conditions

Stop and report instead of improvising if:
- `ItemFeed.php` or the feed Blade view does not exist on the current branch (the feed must be merged or checked out first);
- the photo route's authorization cannot be copied exactly to the thumbnail route;
- you believe a package, an edit to a "do not touch" file, or a change to `.env` or `php.ini` is required;
- a change makes the feed show different items or a different order;
- `php artisan migrate` fails.

## 9. Final report (your last message)

Reply with:
1. Files created or changed, one line each.
2. The **Baseline vs after** table and your conclusion about what was actually slow.
3. Which indexes were added (or why none), with the `EXPLAIN` before and after.
4. How the photo route and the thumbnail route are protected (same authorization), and the cache headers now sent.
5. The P5 findings (config, OPcache, caches) and the demo-day command list. Mark each as measured fact or hypothesis.
6. Anything under "Needs confirmation" or "Observations".
7. The branch name, the commit hash, and the files in the commit.
8. A reminder that the user must run the P7 checklist, then push the branch and open the pull request (you must not push).
