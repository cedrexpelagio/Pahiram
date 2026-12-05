# Codex Task: Non-Blocking Email Verification in the Member Panel

You are a senior Laravel/Filament developer working on **Pahiram**, a neighborhood equipment rental app (Laravel 13, PHP 8.4, Filament v5.12, MySQL via XAMPP).
Change email verification so members **can log in and use the app without verifying**, and verify later from inside the app. Follow this file exactly. Work in the phases below, and update `PROGRESS.md` after every phase.

---

## 1. Locked decisions (do not re-ask, do not change)

| Topic | Decision |
|---|---|
| Verification method | The emailed **verification link** (signed URL). Clicking it opens the app and verifies the member. No 6-digit code. |
| Login | A member can log in and use `/app` **without** a verified email. Verification is no longer a gate. |
| What an unverified member can do | **Everything**, including listing items, **except booking**. |
| Booking restriction | Bookings do not exist yet. **Build no booking code.** Only record the rule (see section 6) so the future booking feature enforces it with `$user->hasVerifiedEmail()`. |
| Reminder | A **card on the member dashboard** with a "Resend verification email" button. It disappears once verified. |
| Admin approval | **Unchanged.** A member still needs `status = approved` to use the app. Email verification and admin approval stay independent. |
| Admin panel | **Unchanged.** Do not edit `AdminPanelProvider` or any admin-panel file. |
| Database | **No migration.** Use the existing `users.email_verified_at`. |

---

## 2. Reading budget (important)

**Do NOT scan or read the whole project.** Never open `vendor/` (except the one lookup below), `node_modules/`, `storage/` or `database/migrations/`.

You may read **only** these, and only the parts you need:

| File or lookup | Why |
|---|---|
| `PROGRESS.md` | Read it **fully, first**. Learn what exists, past decisions, open items. You will append to it. Use the next free feature number. |
| `app/Providers/Filament/AppPanelProvider.php` | Find how email verification is configured and how widgets are registered or discovered. |
| `app/Models/User.php` | Only confirm whether it implements `MustVerifyEmail` and what `canAccessPanel()` checks. |
| One targeted search: `grep -rn "email_verified_at\|hasVerifiedEmail\|MustVerifyEmail\|emailVerification\|EmailVerif" app routes config` | Finds every place verification is enforced. Open **only** the files it reports, and only the relevant parts. |
| One vendor lookup: `grep -rn "function emailVerification" vendor/filament/filament/src/Panel` | Confirm whether `emailVerification()` accepts an `isRequired` argument. Read only the signature and its docblock. |
| One existing widget in `app/Filament/App/Widgets/` (if any) | Only to copy the code style. If the folder does not exist, skip it. |

If you need any other file, **stop and ask** in your final report instead of exploring.

## 3. Files you may create or edit

**Create:**
1. `app/Filament/App/Widgets/VerifyEmailCard.php`
2. `resources/views/filament/app/widgets/verify-email-card.blade.php`

**Edit:**
- `app/Providers/Filament/AppPanelProvider.php` (make verification non-blocking; register the widget only if the panel does not auto-discover widgets)
- `app/Models/User.php` **only** to add `implements MustVerifyEmail` if it is missing. Make no other change.
- Any **member-side** class the grep reveals that blocks unverified users (for example a custom Login or Register page, or a middleware). Change only the blocking lines. Do not edit anything that belongs to the admin panel.
- `PROGRESS.md` (append only, see section 7)

**Do not touch:** `AdminPanelProvider.php`, `Item.php`, `ItemForm.php`, `ItemsTable.php`, any migration, any seeder, `.env`, `composer.json`, the landing page, or the host profile view.

## 4. Environment constraints

- **Node and npm are not installed.** No Vite, no custom Tailwind build, no JS packages.
- Filament's compiled CSS only has the classes Filament uses. Build the card with **Filament Blade components** (`<x-filament::section>`, `<x-filament::button>`, `<x-filament::icon>`) and small **inline `style` attributes**. Do not rely on arbitrary Tailwind classes.
- Run PHP commands from inside the `Pahiram` project folder.
- No new packages. No migrations. No seeders. Never run `migrate:fresh`, `migrate:refresh`, `migrate:rollback` or `db:wipe`.
- Use PHP 8.4 syntax and PSR-12. No unused imports, no `dd()`/`dump()` leftovers.

---

## 5. Phases

### V0. Inspect
Read `PROGRESS.md` in full first, then only the items in section 2. Record in `PROGRESS.md`:
- how verification is enforced today (the `emailVerification()` call, a custom class, a middleware, or several);
- where the verification email is sent (registration, login, or both);
- the name of the Filament **verify route** and what happens after a successful click (where it redirects);
- whether `emailVerification()` supports `isRequired: false` in this Filament version;
- whether the member panel has a Dashboard page and whether widgets are auto-discovered.

### V1. Make verification non-blocking
Goal: unverified members reach the dashboard and every other member page, **and the verify link still works**.
1. Preferred approach: keep `->emailVerification()` on the member panel but pass `isRequired: false` (if V0 confirms it is supported). This keeps the signed verify route, the email, and the resend logic, while removing the forced "verify your email" prompt page.
2. If `isRequired` is **not** supported, do not rebuild verification by hand. **Stop and report** with what you found, and propose the smallest alternative.
3. Remove or relax any custom code the grep found that blocks unverified members (login checks, redirects, middleware). Do not delete code that **sends** the verification email.
4. Confirm the verification email is still sent on registration.
5. Confirm `canAccessPanel()` still requires admin approval (`status = approved`) and deactivation checks. Do not weaken these.

### V2. Dashboard card widget
Create `VerifyEmailCard` (a Filament widget for the **member panel**):
- Visible only when the logged-in user is **not** an admin and `! $user->hasVerifiedEmail()`. Implement through `canView()`.
- Placement: first on the dashboard (`$sort = -1`), full width (`columnSpan = 'full'`).
- Content (use `x-filament::section`, warning/amber tone):
  - Title: **"Verify your email"**
  - Text: "You can keep using Pahiram, but you will need a verified email before you can book items. We sent a link to {{ masked email }}."
  - Mask the address (for example `ce****@gmail.com`). Never print the full address.
  - Button: **"Resend verification email"** (wire action).
- Resend behavior:
  - Call `$user->sendEmailVerificationNotification()`.
  - **Rate-limit** to 1 send per 60 seconds per user (`Illuminate\Support\Facades\RateLimiter`, key includes the user id). If limited, show a warning notification: "Please wait N seconds before requesting another email."
  - Wrap the send in `try/catch`. On failure, log the exception (`report($e)`) and show a danger notification: "We could not send the email. Please try again later." Never show the exception message to the user. Gmail SMTP can fail, and the page must not crash.
  - On success, show a success notification: "Verification email sent. Check your inbox."
  - Use Filament notifications (`Filament\Notifications\Notification`).
- Register the widget in the member panel only if widgets are not auto-discovered. Do not remove existing default widgets.

### V3. Verify (you run these)
Record real results in `PROGRESS.md`:
1. `php -l` on every PHP file you created or changed.
2. `php artisan optimize:clear`
3. `php artisan route:list --path=app` and confirm the verify route (name from V0) is still listed.
4. `git status --short` and confirm no file outside section 3 changed. Files that were already modified before you started are not yours; note them and leave them alone.

### V4. Manual test checklist (for the user)
Write this into `PROGRESS.md` as "Pending user tests". Only the user can mark it done.
1. Register a new member, approve them in `/admin`, then log in at `/app` **without** clicking the email link. They reach the dashboard with no forced prompt page.
2. The dashboard shows the "Verify your email" card with a masked address.
3. The unverified member can open My Items, create an item and edit a profile (everything works).
4. "Resend verification email" sends an email. Pressing it again right away shows the wait message.
5. Clicking the link in the email while **logged in** verifies the member, lands them in `/app`, and the card disappears.
6. Clicking the link while **logged out** asks them to log in and then verifies, or fails with a clear message. Record the actual behavior in `PROGRESS.md`.
7. A tampered or expired link is rejected (403 or an "invalid link" message). It never verifies.
8. A member who is already verified never sees the card.
9. Admins never see the card, and the admin panel login behaves exactly as before.
10. Registration still sends a verification email, and password reset still works.
11. A member who is **not yet approved** still cannot get in (admin approval is unchanged).

### V5. Commit (after V3 passes; do not wait for V4)
1. Run `git branch --show-current`. If it is not `feature/inapp-email-verification`, switch to it (`git checkout feature/inapp-email-verification`) or create it (`git checkout -b feature/inapp-email-verification`). Do not run `git pull`, `merge`, `rebase`, `stash`, `reset`, `clean` or `push`.
2. Run `git status --short`. Leave alone any changes that are not yours.
3. Stage **only** your files, by exact path. Never use `git add .` or `git add -A`:
   - `app/Filament/App/Widgets/VerifyEmailCard.php`
   - `resources/views/filament/app/widgets/verify-email-card.blade.php`
   - `app/Providers/Filament/AppPanelProvider.php`
   - `PROGRESS.md`
   - `app/Models/User.php` and any other member-side file from V1, **only** if you changed it
4. Run `git diff --cached --name-only` and confirm the list matches. `.env`, screenshots, logs and anything under `storage/` must never appear. If something unexpected is staged, run `git restore --staged <path>` and report it.
5. Commit with the message: `feat: make email verification non-blocking with dashboard reminder`
6. Run `git log --oneline -3` and report the hash. Do not push. The user pushes and opens the pull request.

---

## 6. Rule to record for future features

Add this line to `PROGRESS.md` under the new feature block, so the booking feature enforces it later:

> **Rule:** A member must have a verified email (`$user->hasVerifiedEmail()`) to create a booking. Everything else (browsing, listing, profile) does not require verification. Enforce the booking rule in the booking policy and show a clear message that links back to the dashboard card.

## 7. Progress reporting (mandatory)

**Append** the block below to the end of `PROGRESS.md`. Do not rewrite or reformat earlier sections. Create it at the start of V0 with every phase `pending`, then update each row as soon as that phase finishes. Use the next free feature number.

```markdown
## Feature N: Non-blocking email verification
| Phase | Status | Files changed | Check result |
|---|---|---|---|
| V0 Inspect | pending | PROGRESS.md | |
| V1 Non-blocking verification | pending | | |
| V2 Dashboard card widget | pending | | |
| V3 Verify | pending | | |
| V4 User tests | pending | | Waiting for user confirmation |
| V5 Commit | pending | | Branch feature/inapp-email-verification; not pushed |

Next step: <one line>
Blockers: <none or description>
Needs confirmation: <anything you were not allowed to change>
Observations: <issues noticed elsewhere, not fixed>
Rule: <the booking rule from section 6>
```

Status values: `pending`, `in progress`, `done`, `blocked`. "Check result" must contain real command outcomes, never guesses. Do not mark V4 `done`.

## 8. Stop conditions

Stop and report instead of improvising if:
- `emailVerification()` does not support a non-required mode **and** the alternative needs more than a small change;
- the verify link stops working after V1 (it must still verify the member);
- you believe a migration, a new package, or an edit to a "do not touch" file is required;
- the grep shows verification is also enforced in admin-panel code (report it; do not edit it);
- a required file from section 2 does not exist or differs a lot from this description.

## 9. Final report (your last message)

Reply with:
1. Files created or changed, one line each.
2. How verification was enforced before (from V0) and exactly what you changed to make it non-blocking.
3. Whether the verify link and the registration email still work, and how you know.
4. The results of the V3 commands.
5. Anything under "Needs confirmation" or "Observations".
6. The branch name, the commit hash, and the files in the commit.
7. A reminder that the user must run the V4 checklist, then push the branch and open the pull request (you must not push).
