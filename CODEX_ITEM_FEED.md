# Codex Task: Item Feed ("For You") in the Member Panel

You are a senior Laravel/Filament developer working on **Pahiram**, a neighborhood equipment rental app (Laravel 13, PHP 8.4, Filament v5.12, MySQL via XAMPP).
Build a Facebook-style scrolling feed of items for logged-in members. Follow this file exactly. Work in the phases below, and update `PROGRESS.md` after every phase.

---

## 1. Locked decisions (do not re-ask, do not change)

| Topic | Decision |
|---|---|
| Location | Member panel only, as a Filament **Page** at `/app/item-feed`. No public route. |
| Ordering | Newest first (`created_at` desc, then `id` desc). No personalization or randomness. |
| Scrolling | **Infinite scroll**: more cards load automatically as the user nears the bottom. |
| Layout | One centered column of cards, like a social feed. Mobile-first. |
| Database | **No migration.** No schema change. |
| Scope | Display only. No booking, favorites, search, filters or item detail page. |

---

## 2. Reading budget (important)

**Do NOT scan or read the whole project.** Do not run `tree`, recursive `grep` or `find` across the repo, and never open `vendor/`, `node_modules/`, `storage/` or `database/migrations/` except as stated below.

You may read **only** these files, and only the parts you need:

| File | Why |
|---|---|
| `PROGRESS.md` | Read it **fully, first**. It is the project history: what exists, which decisions were made, open items and known issues. Use it to avoid repeating or contradicting earlier work, and to copy its table format. You will append to it. |
| `app/Providers/Filament/AppPanelProvider.php` | Confirm the page discovery path and the panel id. |
| `app/Models/Item.php` | Fillable fields, casts (`photos`), relationships, soft deletes. |
| `app/Policies/ItemPolicy.php` | Confirm whether another approved member may view a visible item. |
| `routes/web.php` | Find the `item.photo` route and its authorization, and the `/hosts/{user}` route name. |
| `app/Filament/App/Resources/Items/Tables/ItemsTable.php` | Reference only: how photo URLs, tags, rates and badges are rendered today. |
| `resources/views/host.blade.php` | Reference only: how rates and the weekly discount are displayed. |
| `app/Models/User.php` | Only the relationship names and the fields `status`, `is_admin`, `deactivated_at`. |

One targeted lookup in `vendor/` is allowed: a single `grep -rl "x-intersect" vendor/filament/support/resources/views` (or similar) to confirm Alpine's intersect plugin ships with Filament. Do not read anything else there.

If you need a file that is not on this list, **stop and ask** in your final report instead of exploring.

## 3. Files you may create or edit

**Create (2 files):**
1. `app/Filament/App/Pages/ItemFeed.php`
2. `resources/views/filament/app/pages/item-feed.blade.php`

**Edit:**
- `PROGRESS.md` (append only, see section 7)
- `routes/web.php` **only if** the photo route blocks other members (see Phase F1)
- `app/Policies/ItemPolicy.php` **only if** Phase F1 proves it is required

**Do not touch:** `Item.php`, `ItemForm.php`, `ItemsTable.php`, `User.php`, `host.blade.php`, `landing.blade.php`, any migration, any seeder, `.env`, `composer.json`, or any admin-panel file. A teammate edits the shared item files, so keep the feed query inside the Page class. If you think a model scope is needed, do **not** add it; list it under "Needs confirmation" in `PROGRESS.md`.

## 4. Environment constraints

- **Node and npm are not installed.** No Vite, no custom Tailwind build, no `npm` commands. Do not add JS packages.
- Filament's panel CSS only contains the Tailwind classes Filament itself uses, so arbitrary utility classes in custom Blade may silently do nothing. Build the layout with **Filament Blade components** (`<x-filament::section>`, `<x-filament::badge>`, `<x-filament::button>`, `<x-filament::loading-indicator>`) plus small **inline `style` attributes** for sizing and spacing.
- Run PHP commands from inside the `Pahiram` project folder.
- Do not install or modify packages. Do not run migrations or seeders.
- Use PHP 8.4 syntax and follow the existing code style (PSR-12, typed properties, no unused imports).

---

## 5. Phases

### F0. Inspect
Read `PROGRESS.md` in full first, then only the other files in section 2. Note any earlier decision or open item that affects the feed (for example, the public photo route, tag badge overflow, deactivated tags still showing). Then record in `PROGRESS.md`: the panel discovery path, the relationship names on `Item`, whether `ItemPolicy` lets another approved member view a visible item, and how `item.photo` authorizes.

### F1. Photo access check (security gate)
The feed shows **other members' items**, so their photos must load.
1. Read the `item.photo` route and `ItemPolicy`. Determine if an approved, non-deactivated, non-admin member who does not own the item can fetch its photo.
2. If **yes**, change nothing.
3. If **no**, make the smallest possible change so the photo is served when **all** of these hold:
   - viewer is logged in, `status = approved`, `deactivated_at` is null;
   - the item is not soft-deleted, `is_available` is true and `hidden_at` is null;
   - the item's owner is approved, not deactivated and not an admin.
   Owners and admins keep their current access. Anything else returns 404/403 as before.
4. Never expose private files (IDs, selfies) and never loosen `applicant.file`.
5. Record exactly what you changed and why.

### F2. Feed Page class (`ItemFeed.php`)
- Extends `Filament\Pages\Page`, in the member panel (it must be discovered under `app/Filament/App/Pages`).
- Navigation: label **"Item Feed"**, a heroicon (e.g. `heroicon-o-rectangle-stack`), `navigationSort` so it appears first, title **"Item Feed"**, slug `item-feed`. Do not change the panel's default home page.
- Public properties: `public int $perPage = 9;`
- Methods:
  - `loadMore(): void` adds 9 to `$perPage`, capped at **90**.
  - A query/computed method returning the items, plus a `hasMore` flag. Fetch `$perPage + 1` rows and use the extra row only to set `hasMore`, then display `$perPage`.
- Query rules (all required):
  - `is_available = true`, `hidden_at` is null, soft-deleted rows excluded (default behavior).
  - Owner must be: `status = 'approved'`, `is_admin = false`, `deactivated_at` is null (use `whereHas`).
  - **Exclude the current user's own items.**
  - Order: `created_at` desc, then `id` desc.
- **Prevent N+1:** eager load `user:id,first_name,last_name,barangay_id,profile_photo_path`, `user.barangay`, `category`, `barangay`, `tags` (use the real relationship names from `Item.php`; add `select()` column lists only if safe). Query count for the page must not grow with the number of cards.
- Guard against a missing `photos` value (JSON array of 1 to 5; may be null or empty).

### F3. Blade view (`item-feed.blade.php`)
Use `<x-filament-panels::page>` as the wrapper and a centered column (`max-width: 640px; margin: 0 auto;` inline).

Each card (one `x-filament::section`, `wire:key="item-{{ $item->id }}"`):
- **Header:** host name, host barangay, relative time ("2 hours ago"). The host name links to the host profile route (`/hosts/{user}`), using the real route name found in F0. Show a small avatar only if it can be served safely through the existing public host photo route; otherwise show initials.
- **Photo:** first photo only, via the existing `item.photo` route, fixed ratio (`aspect-ratio: 4/3; object-fit: cover; width: 100%; border-radius`), `loading="lazy"`, meaningful `alt`. If there is more than one photo, show a small "+N photos" badge. If no photo, show a neutral placeholder box.
- **Body:** item name, category badge, up to **3** tag badges (add "+N" if more; make sure badges wrap and never overflow the card, since overflow is a known open issue), condition, and a short description truncated to about 120 characters.
- **Pricing:** `₱X / hour` always. If `price_per_day` is set, show `₱Y / day`. If `weekly_discount_percent > 0`, show a badge like `Weekly -10%`. Format numbers with `number_format`.
- **Pickup area:** the item's barangay only. Never show street address, email or contact number.
- **No booking button** (bookings do not exist yet). Add one secondary link, "View host", to the host profile.
- Escape everything with `{{ }}`. Never use `{!! !!}` for user data.

States:
- **Empty:** a friendly message ("No items to show yet. Check back soon.") with no broken layout.
- **Loading:** `wire:loading` indicator near the bottom while `loadMore` runs.
- **End of feed:** when `hasMore` is false and at least one card shows, display "You're all caught up."
- **Cap reached (90):** show "That's all for now."

**Infinite scroll mechanism**
- If `hasMore` is true, render a sentinel element after the last card:
  `<div wire:key="feed-sentinel-{{ $perPage }}" x-data x-intersect="$wire.loadMore()"></div>`
- The sentinel's `wire:key` must change with `$perPage` so it re-mounts and triggers again after each load. Do not use `.once`.
- Use `x-intersect` only if F0's grep confirms it is available. If it is not, fall back to a visible **"Load more"** button calling `wire:click="loadMore"`, and say so in `PROGRESS.md`.

### F4. Verify (you run these)
Run each and record the result in `PROGRESS.md`:
1. `php -l` on every PHP file you created or changed.
2. `php artisan optimize:clear`
3. `php artisan route:list --path=app/item-feed` (the route must be listed).
4. Confirm no file outside section 3 was modified (`git status --short` is allowed; do not commit, stash, reset or add).

### F5. Manual test checklist (for the user)
Write this checklist into `PROGRESS.md` as "Pending user tests". The user will confirm each item:
1. Log in at `/app` as an approved member. "Item Feed" appears first in the sidebar.
2. Cards show items from **other** members, newest first. Own items do not appear.
3. Paused, hidden (admin) and archived items do not appear. Items from deactivated members do not appear.
4. Photos load for items owned by other members. A logged-out visitor still cannot open `/item-photos/...`.
5. Scrolling to the bottom loads the next 9 automatically, with no duplicates and no jump to the top.
6. With zero visible items, the empty message appears.
7. On a narrow (mobile-width) window, cards fit and tag badges wrap.
8. No email, contact number, street address or ID photo appears anywhere in the feed.
9. Quick N+1 check (optional): with 9 cards and then 27 cards the number of queries is about the same.

---

## 6. Quality bar

- Code must be readable and short. Add comments only where the reason is not obvious (for example, the changing sentinel key).
- No dead code, no debug output, no `dd()`/`dump()`/`Log::` leftovers.
- No hard-coded user IDs. No raw SQL when Eloquent works.
- Do not "improve" unrelated code. If you notice a problem elsewhere, list it under "Observations" in `PROGRESS.md` and leave it.

## 7. Progress reporting (mandatory)

**Append** the block below to the end of `PROGRESS.md`. Do not rewrite or reformat earlier sections. Create it at the start of F0 with every phase set to `pending`, then update each row as soon as that phase finishes (not all at the end).

```markdown
## Feature 11: Item feed (member panel, infinite scroll)
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| F0 Inspect | pending | PROGRESS.md | |
| F1 Photo access check | pending | | |
| F2 Feed page class | pending | app/Filament/App/Pages/ItemFeed.php | |
| F3 Blade view | pending | resources/views/filament/app/pages/item-feed.blade.php | |
| F4 Verify | pending | | |
| F5 User tests | pending | | Waiting for user confirmation |

Next step: <one line>
Blockers: <none or description>
Needs confirmation: <model scope, index suggestion, or anything you were not allowed to change>
Observations: <issues noticed elsewhere, not fixed>
```

Status values: `pending`, `in progress`, `done`, `blocked`. "Check result" must contain real command outcomes (for example, "php -l passed on 1 file; route listed"), never guesses. Do not mark F5 `done`. Only the user can confirm it.

## 8. Stop conditions

Stop and report instead of improvising if:
- a required file from section 2 does not exist or differs a lot from this description;
- the photo fix in F1 would need more than a small route or policy change;
- you believe a migration, a new package, or an edit to a "do not touch" file is required;
- `x-intersect` is unavailable **and** the fallback button also fails.

## 9. Final report (your last message)

Reply with:
1. A list of files created or changed, one line each.
2. What F1 found and whether you changed the photo route or policy (and exactly how).
3. Which scroll mechanism is in use (`x-intersect` or the button fallback).
4. The results of the F4 commands.
5. Anything under "Needs confirmation" or "Observations".
6. A reminder that the user must run the F5 checklist, then commit on a new branch such as `feature/item-feed` (you must not commit yourself).
