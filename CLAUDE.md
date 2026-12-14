# CLAUDE.md — Clavira project instructions

_This file is read automatically by Claude Code at the start of every session in this
repo. It is the single source of truth for how to work on Clavira. Written 2026-08-19
during handover from the original developer to a new two-person team._

---

## 1. What this project is

**Clavira** is a luxury jewellery e-commerce site for the Indian market (NRI-ready):
lab-grown IGI-certified diamonds and Jadau Kundan heritage pieces in BIS-hallmarked
gold. It is **LIVE in production at https://clavira.in** (since 2026-07-16), owned by
Dinesh & Seema (WinQuest). The same deployment also answers on the temp URL
`olivedrab-butterfly-264768.hostingersite.com`.

- **Backend:** Laravel 12, PHP 8.2, MySQL
- **Frontend:** React 19 + Vite 7 SPA, Tailwind CSS 4, Framer Motion
- **Payments:** Razorpay behind a gateway abstraction (currently **demo mode** —
  `RAZORPAY_ENABLED=false` until the owners provide live keys)
- **Local dev:** XAMPP on Windows, site at `http://localhost:8801`

## 2. The deployment model — understand this before touching anything

```
Developer PC (XAMPP)  →  GitHub  →  Hostinger shared hosting (LIVE clavira.in)
   edit on `dev`          `main` = production    a cron job pulls `main` every
                                                 ~5 min and deploys automatically
```

- A cron job on the server runs `deploy/hostinger-deploy.sh` every ~5 minutes:
  `git pull --ff-only origin main` → if changed: `php artisan migrate --force`,
  refresh `<docroot>/build` from `public/build`, rebuild caches. Log:
  `storage/logs/deploy.log` on the server.
- **There is no deploy button. Pushing to `main` IS deploying to the live shop.**
- Hostinger disables the `proc_*` PHP functions, so the server **cannot run Composer
  or Node**. Therefore `vendor/` and `public/build` are **committed to git** and ship
  via the repo. Only `node_modules/` is git-ignored.
- The Laravel app lives at `<docroot>/laravel` on the server; the web root serves
  `laravel/public` via a patched `index.php`, a copied `build/` folder, and an
  `images` symlink (all wired by the setup script — already done, don't redo).

## 3. Hard rules (non-negotiable)

1. **Work on `dev`. Push to `dev` by default.** Never commit to, merge into, or push
   `main` unless the developer explicitly says "merge to main" / "deploy" in the
   current conversation. `main` goes live within ~5 minutes, unreviewed.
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
6. **`deploy/hostinger-deploy.sh` git-pulls itself while running.** Any edit to it
   must be **append-only** — every earlier byte must stay identical — or bash can
   misread the running script mid-deploy.
7. **Migrations must be additive and safe on live data.** The cron applies them with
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

## 4. The merge-to-main procedure (only on explicit instruction)

```bash
git checkout main
git pull --ff-only origin main
git merge dev
git push origin main
git checkout dev
```

Then tell the developer: verify **https://clavira.in** after ~5–10 minutes. If it
looks wrong, check `storage/logs/deploy.log` on the server (SSH port 65002 — if the
connection hangs, the ISP may block that port; a phone hotspot works).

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
  `hostinger-deploy.sh` (the cron script), `set-domain.sh` (safe domain switch).
- `docs/` — see index below.

Key behaviors already built: Angara-style product configurator (metal/purity/diamond
type/size → 1,296 variants), live gold-rate ticker (auto-fetched), GST for India +
zero-rated exports with duties note, 7-market indicative currency display (charging
stays INR), moderated reviews, consultation booking, wishlist with guest→login merge,
invite-only admin (@winquestonline.com only, owner allowlist, optional secret-URL
gate via `ADMIN_GATE_KEY`), nightly `clavira:backup` with 14-day retention,
`/api/health` for uptime pingers, installable PWA, JSON-LD SEO.

## 7. Documentation index (`docs/`)

| File | What it holds |
|---|---|
| `LOCALHOST-SETUP.md` | New-PC setup, step by step with screenshot checkpoints |
| `HANDOVER-NEW-TEAM.md` | Full handover: system overview, **server repoint procedure (Part C)**, boss checklist |
| `ADMIN-ACCESS-AND-DEPLOY.md` | Admin panel access, owner sign-in, invites, security features, production `.env` reference |
| `ROADMAP.md` | Phase status — what's done, what's pending and on whom |
| `BUILD-LOG.md` | Detailed history of completed work |
| `CREDENTIALS.local.md` | **Git-ignored; NOT in the repo.** Owner credentials — must be handed over privately |
| `TRYON-MODELS.md` | 3D try-on asset notes |

## 8. Current state & pending work (as of 2026-08-19)

**Done:** phases 1–9, 11, 12 (SEO/PWA/analytics), 13 (NRI), 15 (live deploy),
16 (backups/monitoring); admin hardening; accessibility AA pass.

**Open — blocked on the owners (not on you):**
- Phase 10 payments go-live: live Razorpay keys in the server `.env`, webhook secret
  in the Razorpay dashboard, then `RAZORPAY_ENABLED=true` and real payment tests.
- Phase 7: real product photography, final prices/SKUs, legal review of policy copy.
- International shipping figures in `config/countries.php` are placeholders pending
  courier quotes.

**Open — handover tasks (do these before anything else):**
- **Repoint the live server's git remote to the new repo** (it still points at the
  abandoned `marketing-ankan` account). Full procedure: `docs/HANDOVER-NEW-TEAM.md`
  Part C. Until done, pushes to `main` in the new repo NEVER reach clavira.in.
- Obtain `docs/CREDENTIALS.local.md` and hPanel/SSH access from the previous
  developer / boss.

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
  is visible on **https://clavira.in** (allow ~5–10 minutes for the cron).
