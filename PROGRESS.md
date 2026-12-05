# Progress: Sign-up with admin approval
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| 0 Inspect | done | PROGRESS.md | Filament v5.12.0; 3 migrations ran; only default users columns exist; 4/10 file-map targets exist |
| 1 Database | done | 2026_11_27_022627_add_application_fields_to_users_table.php | Migration ran (DONE); awaiting user tinker admin confirmation |
| 2 Access and files | done | app/Models/User.php, routes/web.php | php -l passed on both; applicant.file route registered |
| 3 Sign-up and login | done | AppPanelProvider.php, Login.php, Apply.php, apply.blade.php, bootstrap/providers.php | php -l passed; optimize:clear ok; 5 app routes registered |
| 4 Admin review | done | UserResource.php, ManageUsers.php | php -l passed; optimize:clear ok; admin/users route registered |
| 5 Test | done | | All manual tests confirmed passed by user |

Next step: All phases complete.
Blockers: None

## Update 2: Address, ID photo, admin view, cues
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| U0 Inspect | done | PROGRESS.md | 4 migrations ran; no barangays table, model, or seeder exists |
| U1 Database and barangays | done | 2026_11_27_031141_add_signup_updates.php, Barangay.php, BarangaySeeder.php | Migration ran; BarangaySeeder ran twice; count stayed 95 |
| U2 Sign-up form | done | User.php, Apply.php, routes/web.php | php -l passed on all 3; optimize:clear ok; applicant.file route registered |
| U3 Admin previews | done | applicant-file.blade.php, UserResource.php | php -l passed; optimize:clear ok |
| U4 Admin cues | done | UserResource.php | php -l passed; optimize:clear ok |
| U5 Test | done | | All manual tests confirmed passed by user |

Next step: All Update 2 phases complete.
Blockers: None

## Feature 3: User items
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| I0 Inspect | done | PROGRESS.md | 5 migrations ran; no categories/items migrations, models, policies, or resource folders exist; Barangay.php exists; discovery paths match |
| I1 Database, models, access | done | 2026_11_27_043343_create_categories_and_items_tables.php, Category.php, Item.php, User.php, ItemPolicy.php, CategoryPolicy.php, CategorySeeder.php | php -l passed on all 7; migration DONE; CategorySeeder ran twice, count stayed 11 |
| I2 Admin categories | done | CategoryResource.php, ManageCategories.php | php -l passed; optimize:clear ok; admin/categories route registered |
| I3 User items | done | ItemResource.php, ItemForm.php, CreateItem.php, EditItem.php, ItemsTable.php, routes/web.php | php -l passed on all 7; optimize:clear ok; item.photo and 3 app/items routes registered; user tested create/edit |
| I4 Admin item monitoring | done | Admin ItemResource.php, ManageItems.php, item-photos.blade.php | php -l passed; optimize:clear ok; admin/items route registered |
| I5 Test | done | | All manual tests confirmed passed by user |

Next step: All Feature 3 phases complete.
Blockers: None

## Feature 4: Admin Users panel
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| M0 Inspect | done | PROGRESS.md | 6 migrations ran; FKs to users: reviewed_by, items.user_id, items.hidden_by; User has no SoftDeletes/events; Members, UserPolicy, middleware, action do not exist |
| M1 Database and permissions | done | 2026_11_27_054822_add_account_deactivation.php, User.php, UserPolicy.php | Migration ran successfully; columns/table/FKs verified read-only; php -l passed on all 3; optimize:clear passed; no database backup was made (user accepted risk) |
| M2 Deactivated account behavior | done | Login.php, LogoutDeactivatedUser.php, AppPanelProvider.php, UserResource.php | php -l passed on all 4; optimize:clear passed; app routes registered |
| M3 Users list, user page, items | done | MemberResource.php, ListMembers.php, ViewMember.php, ItemsRelationManager.php | php -l passed on all 4; optimize:clear passed; admin/members index and view routes registered; admin/users Account Requests route remains |
| M4 Deactivate and reactivate | done | ViewMember.php | php -l passed; optimize:clear passed; deactivated badge color and filter already present |
| M5 Permanent delete | done | PermanentlyDeleteUser.php, ViewMember.php | php -l passed on both; optimize:clear passed; user and item file fields/folders matched; action not run |
| M6 Test | done | | All M6 manual tests confirmed working by user |

Next step: All Feature 4 phases complete.
Blockers: None

## Fix 1: Relationships and N+1
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| R0 Inspect | done | PROGRESS.md | M6 done; audit findings confirmed; existing relationships partially present; working tree contains uncommitted changes |
| R1 Model relationships | done | app/Models/User.php, Item.php, Barangay.php, AccountDeletion.php | php -l and optimize:clear passed; Tinker verified all ten relationship foreign keys |
| R2 Item selectors | done | app/Filament/App/Resources/Items/Schemas/ItemForm.php | php -l and optimize:clear passed; user confirmed tests passed |
| R3 Sign-up selector | done | app/Livewire/Auth/Apply.php | php -l and optimize:clear passed; user confirmed tests passed |
| R4 Name check N+1 | done | app/Providers/AppServiceProvider.php, app/Filament/Resources/Users/UserResource.php | php -l and optimize:clear passed; user confirmed query comparison passed; no baseline taken; temp code removed; cleanup search passed |
| R5 Test | done | | User confirmed checklist tests passed |

Next step: Fix 1 complete.
Blockers: Existing uncommitted changes are present in PROGRESS.md, User.php, UserResource.php, Login.php, AppPanelProvider.php, account-deactivation feature files, and task/handoff files.

## Feature 5: Member profile and account settings
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| P0 Inspect | done | PROGRESS.md | users table already has contact_number, profile_photo_path, barangay_id, street_address, address; no migration needed; sign-up stores photos on the private local disk (applicants/photos) |
| P1 Profile page | done | app/Filament/App/Pages/EditProfile.php, app/Providers/Filament/AppPanelProvider.php | Page registered with ->profile(); opens at /app/profile; first name, middle initial, last name, email, contact number, barangay, street address, password fields load and save |
| P2 Sync with sign-up rules | done | EditProfile.php | name rebuilt as "First M. Last"; address rebuilt as "street, Barangay X, Lopez, Quezon"; contact number normalized to 09XXXXXXXXX and unique; user confirmed saves work |
| P3 Private photo and avatar | done | EditProfile.php, app/Models/User.php, routes/web.php | Photo stored on local disk in applicants/photos; User implements HasAvatar; profile.photo route (/my-photo) serves only the logged-in user's own photo; top-right avatar shows the photo |
| P4 Password reset | done | AppPanelProvider.php | ->passwordReset() enabled; Forgot password link shows on /app/login; reset email arrives through Gmail SMTP and the new password works; user confirmed |
| P5 Test | done | | User confirmed profile page loads, saves, and shows the photo in the form and the top-right icon |

Next step: Feature 5 complete. Open items: confirm the admin Users preview still shows photos changed from Profile, and add Pest tests for login and access rules.
Blockers: None. Changes are on branch feature/profile-account and need a pull request into main.

## Setup notes (fresh clone)
- Run composer install, copy .env.example to .env, then php artisan key:generate
- Set DB_CONNECTION=mysql and DB_DATABASE=pahiram, and start MySQL in XAMPP
- Run php artisan migrate
- DatabaseSeeder does not call the seeders. Run php artisan db:seed --class=BarangaySeeder, php artisan db:seed --class=CategorySeeder, and php artisan db:seed --class=TagSeeder separately
- Create an admin in Tinker with is_admin = true and status = approved (use forceCreate, since those fields are not fillable)
- Admin signs in at /admin and members at /app

## Feature 6: Blade landing page
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| L0 Inspect | done | PROGRESS.md | Default welcome page still on /; Node and npm not installed, so Tailwind loads from the CDN instead of Vite; categories table has is_active; items table has no public photo route |
| L1 Page and routing | done | resources/views/landing.blade.php, routes/web.php | / now returns the landing view; navbar and hero render; Log in goes to /app/login, Sign up goes to /app/apply; navbar shows Go to Dashboard when logged in |
| L2 Categories | done | landing.blade.php, routes/web.php | Active categories load live from the database (11 shown); Categories link scrolls to the section |
| L3 Stats and How it works | done | landing.blade.php, routes/web.php | Counters pull from the database (visible and available items, approved non-admin members, active categories); How it works scrolls with scroll-mt-20 so the sticky navbar does not cover it |
| L4 FAQ and footer | done | landing.blade.php | Four FAQ items open and close; footer links work |
| L5 Test | done | | User confirmed all sections render in the browser |

Next step: Feature 6 mostly complete. Open items: confirm the How it works section keeps its side margins after the scroll-mt-20 edit, test the layout on a narrow (mobile) window, add the Featured items section once listings exist (needs a public photo route that serves only visible items, since item.photo requires login), and optionally add a Home link inside the panels.
Blockers: None. Changes are on branch feature/landing-page and need a pull request into main.

## Notes for the team (found while inspecting items)
- items uses price_per_hour, minimum_hours and quantity. The original plan assumed daily and weekly rates, so decide before building bookings whether to keep hourly pricing or add price_per_day.
- items has no deposit, rental rules or pickup detail columns, no tags table (needed for a belongsToMany relationship), and no block-off dates. Admin moderation hides listings after the fact (hidden_at, hidden_reason, hidden_by) and does not approve them before they go live.
- Node and npm are not installed on this machine. Anything needing npm install or Vite will not work until Node.js is installed.

## Feature 7: Email verification and Gmail mail
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| E0 Inspect | done | PROGRESS.md | Members had no email verification; MAIL_MAILER was log; QUEUE_CONNECTION was database |
| E1 Model and panel | done | app/Models/User.php, app/Providers/Filament/AppPanelProvider.php | User implements MustVerifyEmail; ->emailVerification() enabled on the member panel only |
| E2 Gmail SMTP | done | .env (not committed) | Gmail App Password used; MAIL_MAILER=smtp, host smtp.gmail.com, port 587; Tinker test mail reached the inbox |
| E3 Queue fix | done | .env (not committed) | Verification emails sat in the jobs table; QUEUE_CONNECTION changed to sync so they send immediately |
| E4 Test | done | | New approved member with no email_verified_at saw the Verify your email address page; the email arrived; the link opened the dashboard; user confirmed it worked |

Next step: Feature 7 complete. Password reset email confirmed working with the same Gmail settings. Open item: decide whether to keep QUEUE_CONNECTION=sync or run php artisan queue:work for the demo.
Blockers: None.

## Mail setup notes (each teammate)
- .env is not shared through GitHub, so each person needs their own Gmail App Password
- Required .env values: MAIL_MAILER=smtp, MAIL_SCHEME=tls, MAIL_HOST=smtp.gmail.com, MAIL_PORT=587, MAIL_USERNAME and MAIL_FROM_ADDRESS set to the Gmail address, MAIL_PASSWORD set to the 16-character App Password with no spaces
- Use QUEUE_CONNECTION=sync, or keep a terminal running php artisan queue:work, otherwise emails wait in the jobs table
- Run php artisan config:clear after editing .env
- Gmail + tags (for example name+test1@gmail.com) are a way to test with a new unverified account

## Feature 8: Public host profile
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| H0 Inspect | done | PROGRESS.md | Sign-up photos are admin-only (applicant.file); item.photo requires login; no public member page existed |
| H1 Routes | done | routes/web.php | /hosts/{user} and /hosts/{user}/photo added; only approved, non-admin, non-deactivated members resolve, everything else returns 404 |
| H2 Page | done | resources/views/host.blade.php | Shows name, barangay, member-since date, photo, item count, and available items (visible and not paused); never shows email, contact number, street address, or ID photos |
| H3 Test | done | | /hosts/3 renders for a logged-out visitor; ratings box shows No reviews yet |

Next step: Feature 8 complete. /hosts/{admin id} and an unknown id both return 404. Open items: show item photos once a public item photo route exists, show ratings once reviews exist, and link to the host profile from item pages and the landing page.
Blockers: None.

## Feature 9: Item tags (belongsToMany)
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| T0 Inspect | done | PROGRESS.md | items had no tags; Item.php and ItemForm.php use relationship selects for category and barangay; no belongsToMany relationship existed |
| T1 Database and model | done | 2026_12_01_071229_create_tags_and_item_tag_tables.php, app/Models/Tag.php | Migration ran (DONE); tags (name unique, is_active) and item_tag (item_id, tag_id, unique pair, cascade on delete) tables created |
| T2 Relationship | done | app/Models/Item.php, app/Models/Tag.php | Item::tags() and Tag::items() belongsToMany with timestamps |
| T3 Item form | done | app/Filament/App/Resources/Items/Schemas/ItemForm.php | Tags multi-select (active tags only, max 5, searchable) added between Category and Description; saves through the relationship with no extra code |
| T4 Seeder | done | database/seeders/TagSeeder.php | TagSeeder ran (DONE, 300 ms); about 55 starter tags across audio, tools, outdoor, home, electronics, vehicles, farm, family and general; firstOrCreate so it is safe to run twice |
| T5 My Items cards | done | app/Filament/App/Resources/Items/Tables/ItemsTable.php | tags eager loaded (no N+1); Tags badge column added under Category; Tag filter added; first item (JBL speaker) saved from the form |
| T6 Admin Tags page | pending | | Not started; admins cannot add, rename, or hide tags without Tinker yet |

Next step: Build the admin Tags page (mirroring CategoryResource). Open items: show tags on the host profile and landing page, and add tag filtering to browse and search.
Blockers: None. Tags are managed by admins only for now, so members choose from a fixed list and cannot create their own, which avoids duplicates like Speaker and speakers.

## Feature 10: Item rates (daily rate and weekly discount)
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| R0 Inspect | done | PROGRESS.md | items only had price_per_hour; Item.php uses $fillable and a casts() method |
| R1 Database | done | add_daily_rate_and_weekly_discount_to_items_table migration | Migration ran (DONE); price_per_day (nullable decimal) and weekly_discount_percent (0 to 50, default 0) added; existing items unaffected |
| R2 Model | done | app/Models/Item.php | Both fields added to $fillable and casts |
| R3 Form | done | app/Filament/App/Resources/Items/Schemas/ItemForm.php | Optional daily price and weekly discount (0 to 50) fields added; user saved 800 and 10% and both persisted |
| R4 Card and profile | done | ItemsTable.php, resources/views/host.blade.php | Daily rate and weekly discount badge show on My Items and the public host profile |

Next step: Feature 10 complete. The booking price calculation must use these fields: hourly by default, the daily rate when a rental reaches a full day (if set), and the weekly discount at 7 days or more. Open items: add deposit, rental rules, and pickup details to items.
Blockers: None.
## Feature 11: Item feed (member panel, infinite scroll)
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| F0 Inspect | done | PROGRESS.md; AppPanelProvider.php; Item.php; ItemPolicy.php; routes/web.php; ItemsTable.php; host.blade.php; User.php | App panel id is app and pages are discovered under app/Filament/App/Pages; Item relationships: user, category, barangay, hider, tags; ItemPolicy denies other members; item.photo uses Gate::authorize(view), so other members are denied; host route is host.show and safe avatar route is host.photo; x-intersect lookup returned no matches, use Load more button fallback |
| F1 Photo access check | done | routes/web.php; PROGRESS.md | Existing policy allows admins and eligible owners only. Extended item.photo route to also allow approved, active non-admin members to fetch photos only for available, non-hidden items owned by approved active non-admin members; existing Gate access remains intact. |
| F2 Feed page class | done | app/Filament/App/Pages/ItemFeed.php; PROGRESS.md | Added discovered member panel Page with required filters, eager loading, newest-first ordering, batches and 90-item cap; adjusted navigationIcon type after Filament runtime compatibility check. php -l passed. |
| F3 Blade view | done | resources/views/filament/app/pages/item-feed.blade.php; PROGRESS.md | Added centered responsive cards, safe host/item photo links, wrapped tag badges, rates, pickup barangay, empty/end/cap states and Load more button fallback (x-intersect lookup had no matches). |
| F4 Verify | done | PROGRESS.md | php -l passed on ItemFeed.php and routes/web.php; optimize:clear passed on approved rerun after sandbox MySQL socket denial; route:list --path=app/item-feed listed filament.app.pages.item-feed; git status --short showed only PROGRESS.md, routes/web.php and the two new feature paths changed by this task (CODEX_ITEM_FEED.md is user-provided and remains untracked). |
| F5 User tests | pending | | Waiting for user confirmation |

Next step: User runs the F5 manual test checklist below, then commits on a new branch such as feature/item-feed.
Blockers: None.
Needs confirmation: None.
Observations: None.

### Pending user tests
1. Log in at `/app` as an approved member. "Item Feed" appears first in the sidebar.
2. Cards show items from other members, newest first. Own items do not appear.
3. Paused, hidden (admin) and archived items do not appear. Items from deactivated members do not appear.
4. Photos load for items owned by other members. A logged-out visitor still cannot open `/item-photos/...`.
5. With the Load more button fallback, clicking it loads the next 9 without duplicates or a jump to the top.
6. With zero visible items, the empty message appears.
7. On a narrow (mobile-width) window, cards fit and tag badges wrap.
8. No email, contact number, street address or ID photo appears anywhere in the feed.
9. Optional N+1 check: with 9 cards and then 27 cards, the number of queries is about the same.
## Feature 12: Security deposit
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| D0 Inspect | done | PROGRESS.md; app/Models/Item.php; app/Filament/App/Resources/Items/Schemas/ItemForm.php; app/Filament/App/Resources/Items/Tables/ItemsTable.php; database/migrations/2026_12_02_045147_add_daily_rate_and_weekly_discount_to_items_table.php; resources/views/host.blade.php; resources/views/filament/app/pages/item-feed.blade.php | Feature 11 is latest; deposit belongs after weekly_discount_percent. Rate display locations: member ItemsTable, host profile, and existing feed view. Feed view exists. Related member form/table are nested under Schemas/Tables. |
| D1 Migration and model | done | database/migrations/2026_12_02_124558_add_security_deposit_to_items_table.php; app/Models/Item.php; PROGRESS.md | Migration ran once and completed (DONE); added security_deposit DECIMAL(10,2) NOT NULL default 0 after weekly_discount_percent; Item fillable and decimal:2 cast added. |
| D2 Form | done | app/Filament/App/Resources/Items/Schemas/ItemForm.php; PROGRESS.md | Added optional numeric deposit input after rates with peso prefix, 0�50000 bounds, up to 2 decimals, default/dehydration to 0 when blank, label and helper text. |
| D3 Display | done | app/Filament/App/Resources/Items/Tables/ItemsTable.php; resources/views/host.blade.php; resources/views/filament/app/pages/item-feed.blade.php; PROGRESS.md | Added toggle-hidden member table deposit column and deposit/no-deposit display beside rates on the host profile and feed cards. |
| D4 Verify | done | PROGRESS.md | php -l passed on all four changed PHP files; optimize:clear passed; migrate:status shows 2026_12_02_124558_add_security_deposit_to_items_table [4] Ran; git status --short listed only the expected feature edits plus the pre-existing untracked CODEX_ITEM_FEED.md (an accidental command artifact was removed). |
| D5 User tests | pending | | Waiting for user confirmation |
| D6 Commit | done | PROGRESS.md; migration, model, member form/table, host profile and feed view | Committed on feature/item-deposit with the requested message; staged paths were exactly the seven Feature 12 files. |

Next step: User completes the D5 checklist, then I will stage and commit only deposit feature files on feature/item-deposit.
Blockers: None.
Needs confirmation: None.
Observations: None.

### Pending user tests
1. Create an item with a deposit of 500; it saves and shows "?500.00 refundable deposit".
2. Create an item with the field blank; it saves as 0 and shows "No deposit".
3. A negative number and a value above 50000 are rejected with a clear message.
4. Editing an old item (created before this change) works, and its deposit shows "No deposit".
5. The deposit appears on the host profile (`/hosts/{id}`) and on item feed cards.
6. Nothing else on the form or item table changed or broke.
## Feature 13: Non-blocking email verification
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| V0 Inspect | done | PROGRESS.md; AppPanelProvider.php; User.php; targeted verification search; vendor HasAuth.php signature; app route:list | `rg` found only panel `->emailVerification()` plus `MustVerifyEmail` and `email_verified_at`; no custom member verification blocker. User already implements MustVerifyEmail. `canAccessPanel()` requires non-admin + approved for app (no deactivation check in that method). Filament `emailVerification()` accepts `isRequired`; member provider has Dashboard and `discoverWidgets()`. Verify route `filament.app.auth.email-verification.verify` is registered; Feature 7 E4 records email arrival and successful link to dashboard. Search found no explicit send call or login-side check; only prior registration-flow result is documented. |
| V1 Non-blocking verification | done | app/Providers/Filament/AppPanelProvider.php | `rg` confirms `->emailVerification(isRequired: false)`; verification route remains configured. `canAccessPanel()` still checks non-admin + approved. Feature 7 E4 previously records email arrival and successful link; no explicit login-side send was found in the authorized search. |
| V2 Dashboard card widget | done | app/Filament/App/Widgets/VerifyEmailCard.php; resources/views/filament/app/widgets/verify-email-card.blade.php | `rg` confirms widget discovery, Dashboard, full-width sort -1 placement, unverified non-admin visibility, 60-second per-user limiter and resend action. |
| V3 Verify | done | app/Filament/App/Widgets/VerifyEmailCard.php; app/Providers/Filament/AppPanelProvider.php; PROGRESS.md | `php -l` passed on both changed PHP files; `php artisan optimize:clear` passed on approved retry (all caches DONE); `php artisan route:list --path=app` passed and listed `filament.app.auth.email-verification.verify`; `git status --short` listed PROGRESS.md, AppPanelProvider.php, the new widget/view folders, and pre-existing untracked CODEX_EMAIL_VERIFICATION.md and CODEX_ITEM_FEED.md. No other files were changed by this task. |
| V4 User tests | pending | | Waiting for user confirmation |
| V5 Commit | done | PROGRESS.md; app/Filament/App/Widgets/VerifyEmailCard.php; app/Providers/Filament/AppPanelProvider.php; resources/views/filament/app/widgets/verify-email-card.blade.php | On `feature/inapp-email-verification`; requested commit message used. `git diff --cached --name-only` matched exactly these four files. Not pushed. |

Next step: User runs the V4 manual test checklist; V4 remains pending.
Blockers: None.
Needs confirmation: User must run and confirm the V4 manual test checklist; V4 remains pending.
Observations: None.
Rule: A member must have a verified email (`$user->hasVerifiedEmail()`) to create a booking. Everything else (browsing, listing, profile) does not require verification. Enforce the booking rule in the booking policy and show a clear message that links back to the dashboard card.

### Pending user tests
1. Register a new member, approve them in `/admin`, then log in at `/app` without clicking the email link. They reach the dashboard with no forced prompt page.
2. The dashboard shows the "Verify your email" card with a masked address.
3. The unverified member can open My Items, create an item and edit a profile.
4. "Resend verification email" sends an email. Pressing it again right away shows the wait message.
5. Clicking the link in the email while logged in verifies the member, lands them in `/app`, and the card disappears.
6. Clicking the link while logged out asks them to log in and then verifies, or fails with a clear message. Record the actual behavior.
7. A tampered or expired link is rejected (403 or an "invalid link" message). It never verifies.
8. A member who is already verified never sees the card.
9. Admins never see the card, and the admin panel login behaves exactly as before.
10. Registration still sends a verification email, and password reset still works.
11. A member who is not yet approved still cannot get in.

## Feature 14: Item feed performance
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| P0 Inspect and baseline | done | PROGRESS.md | PHP 8.4.25; Laravel 13.44.1; approved member id 3; 9 feed cards: 6 queries, 9.7 ms DB time, 63.7 ms query+hydration wall time; primary feed SQL ran once; eager loads ran 5 batched queries. First image per card: 9 files, avg 14.7 KB. Photo action: 1 query (item binding adds 1), 1.54 ms SQL; Cache-Control private, no-store; no ETag/Last-Modified. View does no filesystem/image inspection. GD available. items has 6 indexes; EXPLAIN uses items_hidden_at_index, scans range (12 rows), Using filesort; see P2. .env selected keys: APP_ENV=local, APP_DEBUG=true, SESSION_DRIVER=database, CACHE_STORE=database, QUEUE_CONNECTION=sync, LOG_LEVEL=debug. Full request timing skipped.
| P1 Page-level fixes | done | app/Filament/App/Pages/ItemFeed.php, resources/views/filament/app/pages/item-feed.blade.php | Set initial and load-more sizes to 6 (max 90); view stores the computed item collection once and reuses it; first two feed images eager, first high priority, all async decoded; query and visibility/order unchanged. P6 tinker measurement will verify the revised query.
| P2 Indexes | done | database/migrations/2026_12_03_062618_add_feed_indexes_to_items_table.php | `php artisan migrate` completed once (DONE). `SHOW INDEX` confirms `items_feed_idx` on is_available, hidden_at, deleted_at, created_at, id. Fresh EXPLAIN uses items_feed_idx and reports `Using where`, no filesort; estimates 12 rows, so no small-table speed claim.
| P3 Photo cache headers | done | routes/web.php | Tinker route-action check: 200 response, 2 bounded queries (item fields needed for authorization/photo plus owner fields), Cache-Control `max-age=86400, private`, ETag and Last-Modified present; matching If-None-Match returned 304. File paths are checked and missing files abort 404.
| P4 Thumbnails | done | app/Services/ItemPhotoThumbnailer.php, routes/web.php, resources/views/filament/app/pages/item-feed.blade.php | `route:list --name=item.photo` shows both original and thumb routes. GD route-action check served a 480x344 JPEG with private cache headers and 2 bounded queries (item and owner). First six originals averaged 15.71 KB; thumbnails averaged 8.33 KB (47% smaller). Route authorization is shared with original.
| P5 Caches and config review | done | PROGRESS.md | `php artisan optimize`, `php artisan filament:optimize`, then `php artisan optimize:clear` and `php artisan filament:optimize-clear` all succeeded; caches are cleared. With caches enabled, three same-query tinker runs were 63.75/26.64/25.91 ms wall (9.3–12.8 ms SQL); warm-run difference is not attributable to caches alone. Filtered CLI `php -i` returned no OPcache entries. `.env`: APP_DEBUG=true, APP_ENV=local, SESSION_DRIVER=database, CACHE_STORE=database, QUEUE_CONNECTION=sync, LOG_LEVEL=debug. Browser image-request queuing was not measured; a single-worker server queue remains a hypothesis.
| P6 Measure again | done | PROGRESS.md | Same viewer/data: 6 cards plus one hasMore row; 6 queries, primary query once, 9.68 ms DB time, 63.40 ms query+hydration. Both photo routes use 2 bounded queries (item and owner) and have private max-age, ETag and Last-Modified; matching thumb If-None-Match returned 304. First six originals avg 15.71 KB; thumb avg 8.33 KB (47% reduction). No full HTTP document timing available.
| P7 User tests | pending | | Waiting for user confirmation |
| P8 Commit | done | PROGRESS.md; app/Filament/App/Pages/ItemFeed.php; resources/views/filament/app/pages/item-feed.blade.php; routes/web.php; app/Services/ItemPhotoThumbnailer.php; database/migrations/2026_12_03_062618_add_feed_indexes_to_items_table.php | Commit created on feature/feed-performance; exact six task paths verified; not pushed. P7 remains pending. |

### Baseline vs after
| Metric | Before | After |
|---|---|---|
| Queries on initial load | 6 (9 cards) | 6 (6 cards; main query once) |
| Query time (ms) | 9.70 | 9.68 |
| Queries per photo request | 2 incl. item binding (1 in route action) | 2 incl. item binding (1 in route action) |
| Cache headers on photos | `private, no-store`; no ETag/Last-Modified | `private, max-age=86400`; ETag + Last-Modified; matching ETag returns 304 |
| Avg photo size served in feed (KB) | 14.68 (first 9 items) | 8.33 (first 6 items; 47% below same-image 15.71 KB baseline) |
| In-process request time (ms), if measured | Full HTTP request not measured; query+hydration 63.71 | Full HTTP request not measured; query+hydration 63.40 |

Hypothesis of the main cause: The largest measured improvement is six instead of nine initial image requests and 47% fewer bytes per first-page image; the measured database query is already fast and remained about 9.7 ms.
Next step: P8 commit the completed implementation on feature/feed-performance. P7 remains pending until user browser checks.
Blockers: None.
Needs confirmation: None currently. P7 manual checks remain user-owned.
Observations: Database-backed session and cache drivers can add request queries. No browser/network measurement of concurrent image queuing was available. OPcache status is measured only for CLI; web SAPI may differ.

### Pending user tests
1. Open `/app/item-feed` with browser DevTools, Network tab. Record the Document load time, number of image requests, and total image size; compare with the baseline above.
2. Feed images use `/thumb` URLs and are clearly smaller than the originals.
3. Reload the page: images come from browser cache or answer 304, not a full download.
4. Scrolling to the bottom loads the next 6 cards, with no duplicates and no jump.
5. A logged-out visitor cannot open an `/item-photos/.../thumb` URL.
6. The thumbnail of a paused, hidden or archived item, or an item of a deactivated owner, is denied by the same rule as the original photo.
7. My Items and the host profile still show the original photos correctly.
8. Replace an item photo, then reload the feed: the new photo appears, not the old one.
9. An item whose photo file is missing shows the placeholder or 404 for that image, never a server error.
10. The feed shows the same items in the same order as before the change.

## Fix: feed malformed UTF-8 error
- Root cause: `resources/views/filament/app/pages/item-feed.blade.php` contained standalone Windows-1252 bytes `B7` (middle dot) and `85` (ellipsis), which made the rendered Livewire JSON invalid; both are now valid UTF-8 symbols.
- Files changed: `resources/views/filament/app/pages/item-feed.blade.php`, `PROGRESS.md`.
- Verification: UTF-8 scan found no feed-item or relation offenders; first 12 and all 12 rendered feed items passed `json_encode`; Livewire `loadMore` passed; item order remained `9, 2, 6, 7, 1, 5, 11, 4, 3, 10, 8, 12`; `php artisan optimize:clear` passed.

## Feature 15: Real-photo demo item seeding
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| S0 Inspect | done | CLAUDE.md; AGENTS.md; PROGRESS.md; Item.php; item migrations; ItemForm.php; ItemsTable.php; Category, Tag, Barangay models and seeders | Current item columns confirmed: category_id, barangay_id, name, description, hourly/daily rates, weekly discount, security deposit, quantity, condition, minimum_hours, photos, is_available, hidden fields, timestamps and soft deletes. No rental-rule or pickup-detail columns exist. Existing category/tag names reused. |
| S1 Catalog and fetch command | done | database/seeders/DemoItemCatalog.php; app/Console/Commands/FetchDemoPhotos.php; database/seeders/photo-credits.md; .gitignore | Added 70 realistic item templates and a dry-run-capable Openverse command with CC0/PDM/CC BY filtering, rate-limit retries, image validation/resizing, cache reuse and credits output. No HTTP request was made. Cache/photo output folders are ignored by Git. |
| S2 Cache-only seeder | done | database/seeders/DemoItemSeeder.php | Added deterministic 10-template selection per eligible member, relationship-based creation, user/name firstOrCreate idempotency, member barangay, 1–3 cached photos, existing active taxonomy and current rate/deposit fields. Missing photos are reported and skipped. |
| S3 Verify | done | PROGRESS.md | PHP lint passed for all three new PHP files. Dry run listed all 70 templates without network requests. `php artisan optimize:clear` passed with approved localhost access. Temporary 1x1 JPEGs seeded two selected items for member 3; photo paths resolved, dates landed 24 and 9 days ago, and the second run kept the total at 3 items (one existing plus two test items). Both test records, their copied photos, and fixture cache folders were removed; the user is back to the original one item. Pint formatted only the three new PHP files. |

Next step: Run `php artisan demo:fetch-photos` on a connected computer, review `database/seeders/photo-credits.md`, then run the cache-only seeder.
Blockers: None.
Needs confirmation: None.
Observations: Openverse network access is intentionally not attempted per user instruction. The fetch command is implemented for the user to run on their own connected computer. The user's image build lacks `imagejpeg()` but supports `imagepng()`, so the fetcher writes resized PNGs as its supported fallback.

## Feature 16: Public host ratings
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| H0 Inspect | done | host.blade.php; routes/web.php; User.php; existing migrations | Host profile had a ratings placeholder. No review model or table existed, and the project has no booking records to verify a completed rental. |
| H1 Review data | done | app/Models/HostReview.php; app/Models/User.php; database/migrations/2026_12_05_035659_create_host_reviews_table.php | Added 1–5 star host reviews with optional comments, one review per reviewer/host pair, host/reviewer relationships, and cascading cleanup when either account is deleted. Migration applied successfully to the configured database. |
| H2 Submission and profile display | done | routes/web.php; resources/views/host.blade.php | Approved active members can submit or update a rating for another host. Admin, inactive/unapproved accounts, and self-ratings are rejected. Public host profiles show the average, count, and reviews; guests see a login link. |
| H3 Verify | done | app/Models/HostReview.php; app/Models/User.php; database/migrations/2026_12_05_035659_create_host_reviews_table.php; routes/web.php | PHP syntax checks passed for changed PHP files; Pint completed; `artisan route:list --name=host` listed `host.show`, `host.photo`, and `host.reviews.store`; migration completed. User's first browser submission exposed that `reviewer_id` was omitted by mass assignment; added the authenticated reviewer key to the model's fillable attributes. Retry is pending. Test suite not run. |
| H4 User checks | in progress | PROGRESS.md | User screenshot confirms a 3-star rating with no comment submitted successfully; profile showed 3.0 / 5, 1 rating, and the form changed to “Update your rating”. Remaining manual checks are listed below. |

Next step: User completes the remaining H4 manual checks.
Blockers: None.
Needs confirmation: Ratings are not tied to completed rentals because booking records do not exist yet; any approved active member may rate a host.
Observations: Laravel Boost was installed as required by AGENTS.md; Composer dependencies and generated agent configuration files changed during setup. Existing untracked notes and invoice data were not edited by this feature.

### Pending user tests
1. Open a host profile while logged out; the average, rating count, and submitted review display correctly.
2. Confirmed: an approved active member submitted a 3-star rating without a comment. Still check submission with a comment.
3. Submit a different rating for the same host; it updates the existing review and does not increase the review count.
4. Invalid ratings, self-ratings, and submissions by admins, unapproved members, or deactivated members are rejected.
5. A guest sees the login link, and the host profile remains usable at a narrow/mobile window width.
