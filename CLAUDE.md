# CLAUDE.md — Clavira project instructions

_This file is read automatically by Claude Code at the start of every session in this
repo. It is the single source of truth for how to work on Clavira. Written 2026-08-19
during handover from the original developer to a new two-person team._

---

## 1. What this project is

**Clavira** is a luxury jewellery e-commerce site for the Indian market (NRI-ready):
lab-grown IGI-certified diamonds and Jadau Kundan heritage pieces in BIS-hallmarked
gold. It is **LIVE in production at https://clavira.in** (since 2026-07-16), owned by
Dinesh & Seema (WinQuest). Since 22 Nov 2026 it runs on Hostinger's Cloud Professional
plan (moved from the old Agency plan, which is switched off).

- **Backend:** Laravel 12, PHP 8.2, MySQL
- **Frontend:** React 19 + Vite 7 SPA, Tailwind CSS 4, Framer Motion
- **Payments:** Razorpay behind a gateway abstraction (currently **demo mode** —
  `RAZORPAY_ENABLED=false` until the owners provide live keys)
- **Local dev:** XAMPP on Windows, site at `http://localhost:8801`

## 2. The deployment model — understand this before touching anything

```
Developer PC (XAMPP)  →  GitHub (Yash-devl/clavira)  →  Hostinger Cloud (LIVE clavira.in)
   work on a branch       merging to `main` = release     a server cron pulls `main`
                                                          every minute and deploys
```

- **Merging or pushing to `main` deploys to the live site within ~1 minute.** There is
  no deploy button and no staging.
- **Every deploy runs `php artisan migrate --force` on the LIVE database.** Migrations
  must be safe and reversible; never drop or rename columns that hold data without a
  plan. **Ask the owner for a database backup before merging anything with a migration.**
- The server runs **no Composer and no npm**. Commit `vendor/` after composer changes
  and commit `public/build/` after `npm run build`. Only `node_modules/` is git-ignored.
- The server runs **PHP 8.5 with shell functions disabled for artisan**: no
  `exec`/`shell_exec`/`proc_open`. Anything built on Symfony `Process` (for example
  `clavira:backup`) cannot run there.
- **Do not add `.htaccess` or `hostinger` at the repo root.** The server already has
  them, and the deploy would fail.
- **The web root publishes only `/build` and `/images` from `public/`.** Everything else
  there (`sw.js`, `offline.html`, `manifest.webmanifest`, `models/`, `mediapipe/`) is
  served by the whitelisted route just above the SPA catch-all in `routes/web.php`. **Any
  new top-level file or folder in `public/` must be added to that route's pattern**, or on
  live it silently comes back as the SPA's HTML. `tests/Feature/PublicFilesTest.php`
  guards it.
- The deploy script lives on the server, outside this repo. `deploy/hostinger-deploy.sh`
  and `storage/logs/deploy.log` belong to the old pre-move server and say nothing about
  live deploys now.

## 3. Hard rules (non-negotiable)

1. **Work on a branch and open a pull request into `main`; merging it is the release.**
   Push to `dev` or a feature branch by default. Never merge into or push to `main`
   unless the developer explicitly says "merge to main" / "deploy" in the current
   conversation. `main` goes live within ~1 minute.
2. **Frontend change ⇒ `npm run build` ⇒ commit the changed `public/build` files in
   the same commit.** The server serves exactly what git carries; skipping this means
   the live site silently keeps the old UI.
3. **Never hand-edit anything inside `public/build`.** `vite build` deletes and
   regenerates that folder — manual edits there are destroyed without warning.
   Sources of truth: `resources/` (code), `public/images` (images).
4. **`composer install` only — never `composer update`** unless explicitly asked to
   upgrade a dependency. `vendor/` is committed; an update ships a huge, unreviewed
   diff straight to production.
5. **Never run `deploy/hostinger-setup.sh` on the server again.** It runs
   `migrate:fresh --seed` and **wipes the live database** (orders, admins, customers).
   Domain changes use `deploy/set-domain.sh` (non-destructive).
6. **`deploy/hostinger-deploy.sh` is the old server's script and no longer deploys the
   site.** Editing it has no effect on live; the live deploy script is on the server.
7. **Migrations must be additive and safe on live data, and the owner must take a
   database backup before one is merged.** Every deploy applies them with
   `migrate --force` automatically. Never write a migration that drops, truncates, or
   renames existing tables/columns without an explicit, confirmed instruction.
8. **Secrets never enter git.** The server `.env`, `docs/CREDENTIALS.local.md`
   (git-ignored), Razorpay keys, SMTP passwords. If a task appears to require
   committing a secret, stop and ask.
9. **Product data, prices, and claims are OWNER-owned.** Current prices/SKUs are
   pending the owners' sign-off and imagery is curated placeholders awaiting real
   photography. Report inconsistencies; don't invent or "fix" prices, ratings, or
   product claims on your own.
10. **On the server:** `DB_HOST=localhost` (not `127.0.0.1`) and `SESSION_DOMAIN=null`
    are correct — do not "fix" them.
11. **UI changes: check responsiveness before any merge to main** — the site is built
    to hold 360→2560px; at minimum eyeball mobile (~375px), 768px, 1024px, desktop.

## 4. Releasing (only on explicit instruction)

1. The change is on a branch pushed to GitHub, with `public/build` and `vendor/`
   committed where needed.
2. If it contains a migration, ask the owner for a fresh database backup first.
3. Open a pull request into `main` (`gh pr create --base main`) for the developer to
   review.
4. Merging the pull request is the release. It is live within ~1 minute.

Then check **https://clavira.in** straight away. The server's deploy log can't be reached
from the repo; if anything looks wrong, tell the developer immediately (the owner holds the
hosting account).

The December 2026 release (pull requests #2 schema, #3 code) is live, and `dev` contains
`main`'s history, so a normal pull request from `dev` carries only new work.

## 5. Running locally

First-time machine setup lives in **`docs/LOCALHOST-SETUP.md`** (step-by-step with
screenshot checkpoints — follow it exactly for a new PC). Daily loop:

```bash
# XAMPP MySQL must be running (green in XAMPP Control Panel)
php artisan serve --port=8801     # the site: http://localhost:8801
npm run dev                        # optional: hot reload while editing frontend
npm run build                      # ALWAYS before committing frontend work
```

Useful:

```bash
php artisan migrate --seed                     # full schema + ~93-product catalog
php artisan db:seed --class=D2ImageSeeder      # promote curated photography
php artisan db:seed --class=AdminSeeder --force  # (re)prints owner set-password links
php artisan clavira:mail-test                  # test the mail pipeline
```

Local `.env`: `DB_HOST=127.0.0.1`, `DB_DATABASE=clavira`, `DB_USERNAME=root`, empty
password (default XAMPP). `MAIL_MAILER=log` locally — emails land in
`storage/logs/laravel.log`, nothing is really sent.

## 6. Codebase map

- `routes/web.php` — all routes (single file; API-ish endpoints included).
- `app/Http/Controllers/` — Catalog, Cart, Checkout, CustomerAuth, Account, Wishlist,
  Review, Consultation, Enquiry, Newsletter, Certificate (IGI/BIS verification),
  Repair, Sitemap, Health; `Admin/` subfolder holds the whole admin panel.
- `app/Models/` — Product / ProductVariant / ProductImage / Category / Collection
  (the "Edits"), Cart / CartItem, Order / OrderItem / Payment / Refund / Invoice,
  User / Address / WishlistItem, Review, Consultation, Enquiry, Certificate,
  GoldRate / FxRate, NewsletterSubscriber, AdminInvitation, RepairRequest.
- `resources/js/` — React SPA: `App.jsx`, `pages/`, `components/`, `admin/` (admin
  UI), `store.jsx` (state), `api.js`, `currency.jsx` (NRI multi-currency display),
  `consent.jsx` (GA4/Pixel consent gate), `sw-register.js` (PWA).
- `public/images/` — catalog + uploaded imagery (the SOURCE; served on prod via an
  `images` symlink so admin uploads appear instantly).
- `deploy/` — `hostinger-setup.sh` (one-time, DESTRUCTIVE — see rule 5),
  `hostinger-deploy.sh` (the OLD server's cron script, no longer used), `set-domain.sh` (safe domain switch).
- `docs/` — see index below.

Key behaviors already built: Angara-style product configurator (metal/purity/diamond
type/size → 1,296 variants), live gold-rate ticker (auto-fetched), GST for India +
zero-rated exports with duties note, 7-market indicative currency display (charging
stays INR), moderated reviews, consultation booking, wishlist with guest→login merge,
invite-only admin (@winquestonline.com only, owner allowlist, optional secret-URL
gate via `ADMIN_GATE_KEY`), nightly `clavira:backup` with 14-day retention,
`/api/health` for uptime pingers, installable PWA, JSON-LD SEO.

## 7. Documentation index (`docs/`)

Anything marked ⚠️ below predates the Hostinger Cloud move and the December release,
in whole or in part. Read those as history and take §8 of this file as current.

| File | What it holds |
|---|---|
| `LOCALHOST-SETUP.md` | New-PC setup, step by step with screenshot checkpoints. Current — and its "repoint your remote off `marketing-ankan`" step is about **your clone**, which is still right. |
| `HANDOVER-NEW-TEAM.md` | The Aug 2026 handover: system overview and boss checklist. ⚠️ **Stale (24 Aug).** Part A2's "live is running pre-upgrade code" and Part C's server repoint both describe the decommissioned server — ignore them, see §8. |
| `ADMIN-ACCESS-AND-DEPLOY.md` | Admin panel access, owner sign-in, invites, security features, production `.env` reference — all still accurate. ⚠️ Its **deploy (§6) and cron (§8) sections are stale (5 Aug)**: they describe `deploy/hostinger-deploy.sh` on the old server. How deploys work now is §2 above. |
| `ROADMAP.md` | Phase status and what's blocked on whom. ⚠️ **Stale (5 Aug):** predates try-on shipping and the December release, and its test count (39/169) is long overdue. |
| `BUILD-LOG.md` | History of completed work. ⚠️ **Stale (15 Jul):** nothing since is recorded. |
| `CREDENTIALS.local.md` | **Git-ignored; NOT in the repo.** Owner credentials — must be handed over privately |
| `TRYON-MODELS.md` | 3D try-on asset notes (the CAD-to-GLB pipeline and the converted ring lot) |

## 8. Current state & pending work (as of 2026-12-14)

**Done:** phases 1–9, 11, 12 (SEO/PWA/analytics), 13 (NRI), 14 except cross-browser QA,
15 (live deploy), 16 monitoring (`/api/health`, automated gold-rate fetch),
17 (GST invoice PDF); admin hardening; accessibility AA pass; virtual try-on;
repair requests. The test suite is **54 tests / 245 assertions** on sqlite `:memory:`
— `php artisan test` (never `config:cache` first).

**The December 2026 release is out.** Four pull requests merged on 2026-12-14: #2
(database schema) and #3 (the code) split the release so the schema landed first,
then #4 fixed try-on on live by serving the public files the Cloud web root does not
publish (see §2), and #5 turned off Navratna's try-on, which was showing a ring the
customer could not buy. `dev` and `main` are level.

**The server-remote handover task is DONE — do not re-open it.** Earlier versions of
this section told you to repoint the live server's git remote away from the abandoned
`marketing-ankan` account before anything else. The move to Hostinger Cloud on
2026-11-22 replaced that server outright, and the December release proves the current
pipeline works end to end: `Yash-devl/clavira` → `main` → the Cloud cron. `Part C` of
`docs/HANDOVER-NEW-TEAM.md` describes the old server and no longer applies.

**Open — blocked on the owners (not on you):**
- Phase 10 payments go-live: live Razorpay keys in the server `.env`, webhook secret
  in the Razorpay dashboard, then `RAZORPAY_ENABLED=true` and real payment tests.
  Until then the site cannot take money — everything else about checkout is built.
- `SELLER_GSTIN` and the other `SELLER_*` vars in the server `.env`. Until they are
  set every tax invoice prints watermarked **PROVISIONAL**, so this wants doing in the
  same pass as the Razorpay keys, before the first real order.
- SMTP mailbox password in the server `.env`. Order confirmations, admin invites and
  login alerts are built and will silently not send until it is there.
- Phase 7: real product photography, final prices/SKUs, legal review of policy copy.
- International shipping figures in `config/countries.php` are placeholders pending
  courier quotes.

**Open — ours:**
- **Nightly database backups do not run on live.** `clavira:backup` dumps via
  `mysqldump` through Symfony `Process`, and this server disables `exec`/`shell_exec`/
  `proc_open` for artisan (§2), so the scheduled job cannot work there — phase 16
  shipped its monitoring half only. Meanwhile every deploy runs `migrate --force`
  against the live database, so rule 7's "the owner takes a backup first" is currently
  the only safety net, and it is manual. Fixing it means a PHP-only dump (PDO, no
  shelling out) or leaning on hPanel's own backups instead.
- Cross-browser QA, Safari/iOS in particular. The last unticked item in phase 14.
- `docs/ROADMAP.md` (29 Jul), `docs/BUILD-LOG.md` (15 Jul) and
  `docs/HANDOVER-NEW-TEAM.md` (24 Aug) all predate the Cloud move and the December
  release. Treat this section as the current picture and those three as history until
  someone refreshes them.
- Obtain `docs/CREDENTIALS.local.md` and hPanel access from the boss if you do not
  have them.

**What no session can check from here:** the live server, its `.env` and its deploy
log are all outside this repo, and the owners hold the hosting account. Anything about
what is actually running on clavira.in has to come from opening the site or from
whoever holds hPanel — never assume it from the repo.

## 9. Working with this team (beginner protocol)

The two developers are new to Laravel, React, and git. Standing behavior:

- **Session start:** run `git remote -v`, `git branch --show-current`, and
  `git status` first. If the remote mentions `marketing-ankan`, or the branch is
  `main`, or there are surprise uncommitted changes — stop and sort that out with the
  developer before any task.
- Before any risky step (anything touching `main`, the server, migrations, deletions),
  explain in one or two plain sentences what will happen and what could go wrong,
  and wait for their OK.
- **Verification is screenshot-driven.** After completing work, ask the developer to
  confirm with evidence before building on it or offering to merge:
  visual changes → screenshot of `localhost:8801` (and a ~375px-wide view for layout
  work); data/backend changes → screenshot of the relevant page, terminal output, or
  phpMyAdmin; setup steps → the specific checkpoint screenshots named in
  `docs/LOCALHOST-SETUP.md`. Actually inspect what they send; if it doesn't prove the
  step, say what's wrong and fix it before moving on.
- Never assume a step "probably worked". If a command's output wasn't shown, ask for
  it. If a checkpoint fails, debug it fully before stacking anything on top.
- Explain errors in plain language, then give the exact command or edit to fix them.
- After a merge to main, the job isn't done until the developer confirms the change
  is visible on **https://clavira.in** (it deploys within ~1 minute of the merge).
