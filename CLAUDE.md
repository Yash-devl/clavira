# CLAUDE.md — Clavira project instructions

_This file is read automatically by Claude Code at the start of every session in this
repo. It is the single source of truth for how to work on Clavira. Written 2026-08-19
during handover from the original developer to a new two-person team. Sections 2 and 4–8
last checked against the code on 2026-12-28 (`main` at pull request #79)._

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
  `exec`/`shell_exec`/`proc_open`. Anything built on Symfony `Process` cannot run there,
  including `Schedule::command()` — `routes/console.php` uses `Schedule::call()` instead,
  and `tests/Feature/ScheduleTest.php` guards it. (`clavira:backup` is plain PHP since
  pull request #35, so it no longer has this problem.)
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

**Start new branches from `main`, not `dev`.** All work since 15 December went straight from
feature branches into `main`; `dev` has not moved since 14 December and is far behind.
Two people release to `main`, so `git fetch` and merge `origin/main` into your branch before
building. If `public/build` conflicts, re-run `npm run build`; never merge it by hand.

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
php artisan clavira:backup                     # dump the database to storage/backups
php artisan clavira:price-compare              # CSV: current vs pricing-engine prices
```

**A fresh local database does not look like live.** The migration that hides the older
products runs before the seeder, so locally all ~93 seeded products show next to the CAD
designs. On live they are hidden (see §8).

`php artisan test` needs an `APP_KEY`; without one nearly every test fails with
`MissingAppKeyException`. Copy `.env.example` to `.env` and run `php artisan key:generate`.

Local `.env`: `DB_HOST=127.0.0.1`, `DB_DATABASE=clavira`, `DB_USERNAME=root`, empty
password (default XAMPP). `MAIL_MAILER=log` locally — emails land in
`storage/logs/laravel.log`, nothing is really sent.

## 6. Codebase map

- `routes/web.php` — all routes (single file; API-ish endpoints included).
  `routes/console.php` — scheduled jobs.
- `app/Http/Controllers/` — Catalog, Cart, Checkout, CustomerAuth, Account, Wishlist,
  Review, Consultation, Enquiry, Newsletter, Certificate (IGI/BIS verification), Repair,
  DesignRequest, RateAlert, Content (offers + journal), Similar (photo search), Delivery,
  PhotoIngest, Sitemap, Health; `Admin/` subfolder holds the whole admin panel.
- `app/Models/` — Product / ProductVariant / ProductImage / Category / Collection
  (the "Edits"), Cart / CartItem, Order / OrderItem / Payment / Refund / Invoice,
  User / Address / WishlistItem, Review, Consultation, Enquiry, Certificate,
  GoldRate / FxRate / RateAlert, DesignRequest, Offer, Post, NewsletterSubscriber,
  AdminInvitation, RepairRequest.
- `app/Services/` — PricingService (the pricing engine, switched off), GoldRateService,
  RateAlertService, FxService, DatabaseDumper (backups), InvoiceService, RazorpayGateway.
- `app/Support/` — CadDesigns (the made-to-order designs), Ranges (sub-brands), Contact
  (footer contact details), Seo, Unsubscribe.
- `config/` — `cad_showcase.php` (hand-picked designs and their 3D models), `clavira.php`
  (contact, gold rate, pricing, sub-brands), `countries.php` (shipping), `viewer3d.php`
  and `tryon.php` (which products get a 3D view / try-on).
- `resources/js/` — React SPA: `App.jsx` (page routes), `pages/`, `components/`, `admin/`
  (admin UI), `store.jsx` (state), `api.js`, `currency.jsx` (NRI multi-currency display),
  `policies.js` (policy, FAQ and Help-assistant text), `consent.jsx` (GA4/Pixel consent
  gate), `sw-register.js` (PWA).
- `resources/data/` — `cad-catalog.json` (design code → category), `cad-index.json` and
  `similar-index.json` (photo-search fingerprints).
- `public/images/` — catalog + uploaded imagery (the SOURCE; served on prod via an
  `images` symlink so admin uploads appear instantly).
- `scripts/` — `cad-stage.py` (CAD design pictures), `showcase-cards.py` (category carousel
  cards, 800 px and up to 2600 px, made from the `cad-zoom` pictures), `piece-stage.py` (product photos),
  `generate-guides.py` (jewellery guide data from the owners' workbook).
- `deploy/` — `hostinger-setup.sh` (one-time, DESTRUCTIVE — see rule 5),
  `hostinger-deploy.sh` (the OLD server's cron script, no longer used), `set-domain.sh`
  (safe domain switch), `n8n/` (photo ingest, and `stl-to-glb.mjs` for CAD → 3D).
- `docs/` — see index below.

**How the CAD designs work.** The storefront's main catalogue is 1,631 supplier CAD
designs (rings, earrings, pendants, bracelets, necklaces), each with a page at
`/design/{CODE}`. They are **not database products**: no price, no stock, no cart. A
shopper asks for a quote ("Get this made"). `app/Support/CadDesigns.php` lists every code
in `cad-catalog.json` that has a `public/images/cad-stage/{CODE}.jpg`. Each picture has
four sizes, made by `scripts/cad-stage.py`:

| Folder in `public/images/` | Size | Used for |
|---|---|---|
| `cad-stage/` | 600 px JPG | category ring, link previews (required: no file, no listing) |
| `cad-card/` | 1200 px WebP | category and shop lists |
| `cad-hd/` | 1800 px WebP | design page |
| `cad-zoom/` | 2600 px WebP | close-up, loaded only on tap |

The three WebP sizes are optional and are used only where the file exists. Vikash's
instruction is that the jewellery itself is never retouched, only the background.

Also built: Angara-style product configurator (metal/purity/diamond type/size),
product and design search with filters, search with a photo (runs in the shopper's
browser), 3D view for 39 designs, six named sub-brands plus Clavira itself, old-gold
exchange calculator, gold-rate alerts, custom design / makeover / repair requests, offers,
journal, help assistant (answers from `policies.js` only), signed unsubscribe links, GST
for India + zero-rated exports with duties note, 7-market indicative currency display
(charging stays INR), moderated reviews, consultation booking, wishlist with guest→login
merge, invite-only admin (@winquestonline.com only, owner allowlist, optional secret-URL
gate via `ADMIN_GATE_KEY`), admin CSV product upload, `/api/health` for uptime pingers,
installable PWA, JSON-LD SEO.

## 7. Documentation index (`docs/`)

Anything marked ⚠️ below predates the Hostinger Cloud move and the December release,
in whole or in part. Read those as history and take §8 of this file as current.

| File | What it holds |
|---|---|
| `LOCALHOST-SETUP.md` | New-PC setup, step by step with screenshot checkpoints. Current — and its "repoint your remote off `marketing-ankan`" step is about **your clone**, which is still right. |
| `HANDOVER-NEW-TEAM.md` | The Aug 2026 handover: system overview and boss checklist. ⚠️ **Partly stale.** Part A2's "live is running pre-upgrade code" and Part C's server repoint both describe the decommissioned server, and it says backups cannot work, which pull request #35 changed. Its 14 Dec notes on the cron, demo-order audit and gold rate are still useful background. `dev` has a longer runbook version that never reached `main`. |
| `ADMIN-ACCESS-AND-DEPLOY.md` | Admin panel access, owner sign-in, invites, security features, production `.env` reference — all still accurate. ⚠️ Its **deploy (§6) and cron (§8) sections are stale (5 Aug)**: they describe `deploy/hostinger-deploy.sh` on the old server. How deploys work now is §2 above. |
| `ROADMAP.md` | Phase status and what's blocked on whom. ⚠️ **Stale (5 Aug):** predates try-on shipping and the December release, and its test count (39/169) is long overdue. |
| `BUILD-LOG.md` | History of completed work. ⚠️ **Stale (15 Jul):** nothing since is recorded. |
| `cad/` | CSV indexes of the supplier CAD files (which code came from which file) |
| `Jewellery_Master_Classification.xlsx` | Owners' master workbook: product codes and the jewellery guide data |
| `CREDENTIALS.local.md` | **Git-ignored; NOT in the repo.** Owner credentials — must be handed over privately |
| `TRYON-MODELS.md` | 3D try-on asset notes (the CAD-to-GLB pipeline and the converted ring lot) |

## 8. Current state & pending work (as of 2026-12-28)

`main` is at pull request #79. The test suite is **167 tests**, all passing, on sqlite
`:memory:` — `php artisan test` (never `config:cache` first).

**Seen on the live site, 2026-12-28 10:50 UTC** (public pages only): the gold rate is
today's, from the automatic daily feed; one product is active; the newest backup is from
25 December (37 tables, complete); no phone, WhatsApp or email is set.

**What changed since the 14 December release (pull requests #7–#79)**
- **The shop now shows CAD designs instead of the older products** (#57–#59). Migration
  `2026_12_25_000001` switched off every product except the Oval Lab Grown Ring (CAD
  design SR-61). Nothing was deleted: `down()` restores them, or switch single products
  back on in Admin > Products.
- Maroon/navy redesign, category rings, new header and footer, phone layout fixes.
- Website plan: `/shop`, search, new arrivals, bridal, men, offers, journal, gold-rate
  alerts, design and makeover requests, CSV product upload, search with a photo.
- Sub-brands: Noorvira, Hemvira, Taravira, Rajvira, Navira, Powermark. Admin > Settings >
  Brand ranges shows or hides each one.
- Backups rewritten in plain PHP (#35), so they no longer need a shell.
- The gold rate updates itself once a day (#73, #79). See the decisions below.
- All 1,631 design pictures remade from the supplier's large originals (#67–#78).

**In progress:** no pull requests were open on 28 December. The other developer has been
working on the CAD designs and the gold rate feed, so ask before changing
`scripts/cad-stage.py`, `CadDesigns.php`, `public/images/cad-*`, the design and category
pages, `GoldRateService.php` or `GoldFeed.php`.

**Decisions already made — don't undo them without asking**
(Reasons are in the pull requests and code comments, usually marked "Vikash, <date>".)
- **The gold rate comes from a free daily feed**, set in Admin > Settings > "Daily gold rate
  feed". It is xaus.com's international price plus 15% import duty, labelled "Indicative" on
  `/gold-rate` because it is not IBJA's published rate.
  - The rate day starts at 2:00 am IST. While the scheduler cron is off, the first visit
    after that triggers the fetch.
  - A rate typed in by staff wins for that day. It has **no sanity check**, so a typo
    publishes instantly. Fetched rates are checked and refused if they look wrong.
  - If the government changes the import duty, update `GOLD_RATE_IMPORT_DUTY`
    (`config/clavira.php`), or every rate will be off by the difference.
  - goldprice.org is blocked and must stay so: it ran about 13% below IBJA. IBJA's own rates
    need a paid subscription and its written consent to show them. A licensed feed can be
    pasted into the same settings card.
- **The pricing engine is off** (`PRICING_ENGINE=false`) until the owners compare prices
  and approve it.
- No cancellation once paid. No cash on delivery; full payment in advance.
- Shipping is by BVC at BVC's rates. No charge is made at checkout until `SHIPPING_<CODE>`
  is set in the server `.env`.
- Customer email, phone and WhatsApp stay hidden until real ones are entered in
  Admin > Settings > Contact details.
- No Corporate Gifting page.
- A product gets a 3D view or try-on only if the model is that exact piece.

**Easy to trip over**
- `/api/health` returns 503 when there are no active products. With the older products
  hidden, the Oval Lab Grown Ring is the only active one: switching it off would make the
  site report itself as down.
- The products set up for try-on in `config/tryon.php` are among the hidden ones, so
  try-on does not appear until one is switched back on.
- The repo is large: the design pictures added about 650 MB, so `git clone` and the next
  `git pull` are slow. Remaking them again would add a similar amount to the history for
  good, so agree it first.
- The comments in `routes/console.php` saying `clavira:backup` cannot work on live are
  older than #35.
- A migration that changes live data can take its own backup first and stop if that fails.
  `2026_12_25_000001` is the pattern to copy. This is an extra safety net and does not
  replace rule 7.

**Open — blocked on the owners (not on you):**
- Phase 10 payments go-live: live Razorpay keys in the server `.env`, webhook secret
  in the Razorpay dashboard, then `RAZORPAY_ENABLED=true` and real payment tests.
  Until then the site cannot take money.
- `SELLER_GSTIN` and the other `SELLER_*` vars in the server `.env`. Until they are
  set every tax invoice prints watermarked **PROVISIONAL**, so this wants doing in the
  same pass as the Razorpay keys, before the first real order.
- SMTP mailbox password in the server `.env`. Order confirmations, admin invites, login
  alerts, rate alerts and offers are built and will not send until it is there.
- Real contact details, company details and social links (Admin > Settings).
- Diamond rate chart and product weights, before the pricing engine can be approved.
- BVC's pincode list (CSV, Admin > Settings) and shipping charges.
- IBJA subscription and consent, only if they want its official rate instead of the
  indicative one.
- Final prices/SKUs, real product photography, legal review of policy copy.

**Open — ours:**
- **The scheduler cron.** Scheduled jobs (nightly backup, rate alerts, currency rates) run
  only if hPanel runs `php artisan schedule:run` every minute. It does not appear to be
  running: on 28 December the newest live backup was three days old, taken by a migration.
  So there are **no nightly backups** until this is added. The backup itself works on live.
- `php artisan clavira:demo-audit` (read-only) had not been run on live as of 14 December.
  It counts leftover demo orders. What to do about any is the owners' decision.
- Cross-browser QA, Safari/iOS in particular. The last unticked item in phase 14.
- Refresh `docs/ROADMAP.md`, `docs/BUILD-LOG.md` and `docs/HANDOVER-NEW-TEAM.md`. Treat
  this section as the current picture until then.
- Obtain `docs/CREDENTIALS.local.md` and hPanel access from the boss if you do not
  have them.

**The repo cannot tell you what is running on live.** This section describes the code on
`main`. The server, its `.env` and its deploy log are outside the repo, and the owners hold
the hosting account. Confirm live facts by opening https://clavira.in or
https://clavira.in/api/health (which reports the newest backup), or with whoever holds hPanel.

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
