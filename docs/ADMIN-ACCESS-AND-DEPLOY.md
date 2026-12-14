# Clavira — Admin Access & Deployment Guide

_A practical, keep-handy reference for the owners (Dinesh & Seema) and whoever deploys._

---

## 1. The admin dashboard — where to go

| | URL |
|---|---|
| **Admin login (LIVE)** | `https://clavira.in/admin` |
| Same site via the temp URL (still works) | `https://olivedrab-butterfly-264768.hostingersite.com/admin` |

**Owner accounts:** `dinesh@winquestonline.com` and `seema@winquestonline.com`.
Passwords are **not** written in this file (it's in a public git repo) — they live in
`docs/CREDENTIALS.local.md` on the development machine (git-ignored, never pushed).

Bookmark it. It is **deliberately not linked** anywhere on the public shop — a normal shopper never sees it.

> If the "secret door" is switched on (see §4), `/admin` will show **404**. In that case bookmark your
> secret knock URL instead: `https://YOUR-DOMAIN/<your-secret-key>` — opening it reveals the login.

---

## 2. First-time sign-in (owners)

There is **no default password** by design. Each owner sets their own via a one-time link.

1. On the server, after deploy, the admin seeder prints a **set-password link** for each owner
   (`dinesh@winquestonline.com`, `seema@winquestonline.com`). It looks like:
   `https://YOUR-DOMAIN/admin/set-password/XXXXXXXX`
2. Open your link, choose a password, submit — your account is now active.
3. Go to `/admin`, sign in with your email + the password you just set.

To re-issue a link at any time, run on the server:
```bash
php artisan db:seed --class=AdminSeeder --force   # prints fresh links for owners who haven't set a password
```

---

## 3. Adding another admin (invite-only)

Only owners can add admins, and only **@winquestonline.com** email addresses are allowed.

1. Sign in → **Admins** in the sidebar → **Invite an admin**.
2. Enter their name + company email → **Send invite**.
3. They receive a set-password link by email (once SMTP is live — see §5). Until email is configured,
   the link is also shown to you in the panel so you can share it securely.
4. Owners (Dinesh & Seema) can never be revoked; anyone else can be revoked from the same page.

---

## 4. Security features (all optional, safe defaults)

Set these in the server `.env` (see §5 for the full list):

- **Login alerts** — `ADMIN_LOGIN_ALERTS=true` (default). Both owners get an email on every admin sign-in
  (who, when, IP, device). Needs SMTP to actually deliver.
- **Secret admin URL** — `ADMIN_GATE_KEY=some-secret-path`. When set, `/admin` returns 404 until you first
  open `https://YOUR-DOMAIN/some-secret-path` (which quietly unlocks it for your browser for 30 days).
  Leave **blank** to keep `/admin` reachable directly. Set-password invite links always work regardless.

> Do **not** host the admin on a separate domain — it breaks the same-origin session/CSRF setup on shared
> hosting for no real security gain. The secret URL + server-side allowlist already lock it down.

---

## 5. Production `.env` — the values to set on the server

Everything below lives ONLY in the server's `.env` (never in git). Full templates are in `.env.example`.

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR-DOMAIN

# Database (from hPanel → Databases)
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

# Admin allowlist (who may EVER be an admin)
ADMIN_OWNERS=dinesh@winquestonline.com,seema@winquestonline.com
ADMIN_ALLOWED_DOMAINS=winquestonline.com
ADMIN_LOGIN_ALERTS=true
ADMIN_GATE_KEY=            # optional secret path, e.g. studio-9f3a

# Email (create a mailbox in hPanel, e.g. noreply@clavira.in)
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=noreply@clavira.in
MAIL_PASSWORD=...          # the mailbox password
MAIL_FROM_ADDRESS="noreply@clavira.in"
MAIL_FROM_NAME="Clavira"

# Payments — set when going live with real payments
RAZORPAY_ENABLED=false
RAZORPAY_KEY_ID=
RAZORPAY_KEY_SECRET=
RAZORPAY_WEBHOOK_SECRET=

# Brand contact
CLAVIRA_WHATSAPP=919XXXXXXXXX   # intl format, no + or spaces; blank hides the WhatsApp button
CLAVIRA_PHONE="+91 9XXXX XXXXX"
CLAVIRA_EMAIL=care@clavira.in
```

After editing `.env`, always run:
```bash
php artisan config:cache && php artisan route:cache
```

Verify email works:
```bash
php artisan clavira:mail-test you@example.com          # plain test
php artisan clavira:mail-test you@example.com --invite # branded sample
```

---

## 6. Deploying / updating the live site

The app deploys from **git** — Hostinger has no Composer or Node, so `vendor/` and `public/build` are
committed to the repo and shipped as-is.

**Pipeline:** work on `dev` → merge to `main` → the server's cron pulls `main` and updates automatically.

- **Update the live site** = get the new code onto `main` and pushed:
  ```bash
  git checkout main
  git merge dev            # fast-forward when dev is ahead
  git push origin main
  ```
  The cron on Hostinger (`deploy/hostinger-deploy.sh`) then runs `git pull`, applies any new migrations,
  refreshes the built assets, and rebuilds caches — within a minute or two.

- **First-time server setup** (once): `deploy/hostinger-setup.sh` writes `.env`, generates the app key,
  migrates + seeds, wires the web root to `laravel/public`, and blocks the app folder from the web.

- **After a deploy that adds an admin/owner or changes the allowlist**, re-run the admin seeder on the
  server to (re)issue owner set-password links (§2).

---

## 7. Quick reference — day-to-day

| Task | Where |
|---|---|
| Sign in | `/admin` (or your secret knock URL) |
| Add/edit products, prices, images | Admin → Products |
| See & update orders | Admin → Orders |
| Publish the day's gold rate | Admin → Settings |
| Approve customer reviews | Admin → Reviews |
| See consultation bookings & subscribers | Admin → Consultations |
| Add another staff admin | Admin → Admins |
| Verify a certificate (public) | `/verify` |

_Section 8 updated 2026-12-14 (scheduler fixed for the Cloud server's `proc_open`
restriction; the cron entry it needs is still not added). Rest last updated
2026-07-16 and predates the November server move — treat CLAUDE.md section 8 as
current where the two disagree._

_Originally: 2026-07-16 (live domain clavira.in; owner passwords set directly — see the
git-ignored `docs/CREDENTIALS.local.md` on the dev machine)._

---

## 8. Scheduled jobs — the second cron entry

> **Status 2026-12-14: this entry has never been added.** `/api/health` reports
> `"backup": "no backup found"`, which is the proof — nothing in the schedule has
> ever run on live. The paths below are from the old (pre-November) server;
> confirm the real Laravel root in hPanel before pasting anything.

The deploy cron only pulls and rebuilds. Laravel's own scheduled jobs need a
**separate hPanel cron entry**, running every minute:

```bash
cd ~/domains/clavira.in/laravel && php artisan schedule:run
```

Send the output to a file rather than `/dev/null` for the first few days — this
has never run here, so you want to see it working:

```bash
cd ~/domains/clavira.in/laravel && php artisan schedule:run >> storage/logs/schedule.log 2>&1
```

Without it, none of these ever fires:

| Job | When | What breaks without it |
|---|---|---|
| `clavira:gold-rate-fetch` | 09:15 daily | **The live rate is already stuck** at ₹7,450 / 2026-07-15 (the seeder's fallback). See the warning below — this job alone will not unstick it. |
| `clavira:fx-fetch` | 05:45 daily | FX also refreshes lazily on read, and has no sanity cap, so this one is freshness only. |
| `clavira:backup` | 02:30 daily | **No database backups at all.** |

### The gold rate is deadlocked — the cron entry will not fix it

Live has served `rate_24k` **7450**, `rate_date` **2026-07-15**, `source` `"manual"`
since launch, with an empty `/api/gold-rate/history` series. That is
`CatalogSeeder`'s fallback value: no fetch has ever succeeded in production.

It cannot recover on its own. `GoldRateService::ensureFresh()` calls `publish()`
**without** `force`, and `publish()` rejects any move beyond
`clavira.gold_rate.max_move` (0.20). The real rate is around ₹12,400 — a ~66%
move against 7450 — so every fetch is rejected by the sanity guard and logged.
The guard compares against the stale value, so it locks harder over time.

This is customer-facing: it drives the "Today's Gold Rate" figure and the
per-gram metal rate in every product's price breakup.

**Unsticking it** needs a one-off forced publish against live, e.g. a single
`GoldRate::fromPure()` publish with `force: true`, or temporarily raising
`GOLD_RATE_MAX_MOVE`. Day-to-day moves sit well inside 20%, so once it is
current the scheduled job keeps it there.

### Demo-mode orders already in the live database

Until 2026-12-14 a demo checkout wrote `order.status = 'paid'` having collected
nothing. `paid` feeds reported revenue, the verified-purchase badge on reviews,
and the GST invoice series, so **every demo order since launch has been telling
those three things it was real money.** The code no longer does this, but rows
already written are untouched.

To size up the backlog, on the server:

```bash
php artisan clavira:demo-audit
```

**Strictly read-only** — it runs SELECTs and prints. It reports demo orders by
status, how much of the dashboard's revenue figure is demo, which invoice
numbers they have consumed, how many are still one click from consuming
another, and any verified review badges resting only on a demo order.

There is deliberately no `--fix`. What the right correction is — void the
orders, cancel them, restate the invoice series, strip the review badges — is
an accounting and tax question for the owners, not something a command should
guess. The invoice series is gapless by design, so removing numbers leaves
holes.

### Why the schedule uses `Schedule::call`, not `Schedule::command`

This server disables `exec`/`shell_exec`/`proc_open` for PHP CLI. Laravel runs a
`Schedule::command()` entry by building a shell line and handing it to Symfony
`Process` (`Event::execute` → `Process::fromShellCommandline`), which needs
`proc_open`. **On this host every `Schedule::command()` entry fails to spawn and
`schedule:run` exits 0 having done nothing.**

`routes/console.php` therefore registers each job as
`Schedule::call(fn () => Artisan::call(...))->name(...)`, which runs in-process.
Do not convert them back — it breaks only in production, because XAMPP allows
`proc_open` and a reverted entry looks fine locally.
`tests/Feature/ScheduleTest.php` guards this.

### Backups

> **`clavira:backup` cannot succeed on the current server, cron entry or not.**
> It dumps by invoking `mysqldump` through Symfony `Process` — the very thing
> `proc_open` being disabled blocks. Adding the cron entry above makes the job
> *run*, then fail at the dump and log `Database backup FAILED`. It is left
> scheduled deliberately, as an honest daily record of an unsolved problem.
>
> Two ways out, neither done yet:
> 1. **Use hPanel's own automated backups** (Cloud Professional includes them)
>    and retire this command. Least work; check they are enabled and that
>    someone knows the restore path.
> 2. **Rewrite the dump in pure PHP** (PDO `SELECT` → `INSERT` statements, no
>    shelling out) so it works under the restriction.
>
> Until one of those lands, the only safety net before a migration is the owner
> taking a manual backup — and every deploy runs `migrate --force` on live.

Dumps are written to `storage/backups/` (outside the web root, git-ignored) and
the newest 14 are kept — change with `BACKUP_KEEP_DAYS`. If `mysqldump` is not on
`PATH`, set `BACKUP_MYSQLDUMP_PATH=/usr/bin/mysqldump`.

Run one by hand at any time:

```bash
php artisan clavira:backup
```

A failed backup emails every address in `ADMIN_OWNERS` and logs the reason —
but **the email will not arrive until the SMTP password is in the server `.env`**,
so right now the log is the only channel. Mail failure is swallowed on purpose so
it cannot mask the real error.
**Copy dumps off the server periodically** — a backup that only exists on the
machine it is backing up is not a backup.

### Uptime monitoring

`GET /api/health` returns **200** when the shop is healthy and **503** when it is
not, so any pinger (UptimeRobot, Better Stack) can alert on the status code
alone. Point one at `https://clavira.in/api/health`.

It reports three checks — `database`, `storage`, `backup`. A stale or missing
backup is reported as `warn` and does **not** fail the endpoint: it is urgent for
an owner, but it is not the shop being down and should not page anyone at 3am.

---

## 9. Response security headers (added 2026-12-14)

`app/Http/Middleware/SecurityHeaders.php` is appended to the global middleware
stack in `bootstrap/app.php`, so every response — pages, API and webhooks — carries:

| Header | Value | Why |
|---|---|---|
| `X-Content-Type-Options` | `nosniff` | Stops a browser second-guessing a declared MIME type. Matters here because `routes/web.php` hand-serves `.wasm`, `.glb` and `sw.js`. |
| `X-Frame-Options` | `SAMEORIGIN` | Clickjacking. Razorpay does not frame us — it opens its own frame on our page — so this is safe. |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | Keeps order ids and admin paths out of the `Referer` sent to third parties. |
| `Permissions-Policy` | `camera=(self), microphone=(), geolocation=()` | **`camera=(self)` is load-bearing.** `resources/js/components/JewelleryTryOn.jsx` calls `getUserMedia`; drop it and the try-on dies with a permission error and nothing in the server log. |
| `Strict-Transport-Security` | `max-age=31536000` | `http://clavira.in` already 301s to https. No `includeSubDomains` (not every subdomain is known to be HTTPS) and no `preload` (that one is genuinely hard to undo). |

Sent unconditionally rather than behind `$request->secure()`: the app is behind the
host's proxy and Laravel trusts no proxy by default, so `secure()` can read false on
a request the client made over HTTPS. Browsers must ignore an STS header delivered
over plain http, so the unconditional form is safe and proxy-independent.

### Why the app sends no Content-Security-Policy

The host already injects `Content-Security-Policy: upgrade-insecure-requests` in
front of the app (confirmed with `curl -sI https://clavira.in/` on 2026-12-14).
Browsers enforce the **intersection** of every CSP header on a response, so a second
policy from the app would combine with that one rather than replace it — a
half-tuned policy here breaks things in ways that look like the host's fault.

If you add one, do it as `Content-Security-Policy-Report-Only` first and collect
real violations. **Do not** write it from the table below and switch it straight on:
this list came from grepping the source on 2026-12-14, not from observed traffic,
and the cost of being wrong is Razorpay failing at the moment of payment.

| Directive | Must admit | Source |
|---|---|---|
| `script-src` | `'self'`, `checkout.razorpay.com`, `www.googletagmanager.com`, `connect.facebook.net`, `'wasm-unsafe-eval'`, **and inline** | `app.blade.php:75` loads Razorpay; `resources/js/analytics.js:43,60` injects GTM and the Meta pixel at runtime; MediaPipe needs wasm; the shell sets `window.__CLAVIRA` in an inline `<script>`, so this needs a nonce or `'unsafe-inline'` |
| `style-src` | `'self'`, `fonts.googleapis.com`, and inline | `app.blade.php:72-74`; React/Tailwind emit inline styles |
| `font-src` | `fonts.gstatic.com` | `app.blade.php:73` |
| `frame-src` | Razorpay's checkout origins | the payment modal is an iframe |
| `worker-src` / `media-src` | `blob:` | MediaPipe workers and the camera stream |
| `img-src` | `'self'`, `data:`, pixel beacon origins | product images, inline SVG, Meta pixel |

`resources/views/welcome.blade.php` also references `fonts.bunny.net`, but that is
Laravel's stock welcome page and the SPA never serves it — check whether it is
reachable before adding that origin.

### `ADMIN_GATE_KEY` is not a defect when blank

It is listed as unset in some audits. That is the **documented default** (§4): blank
leaves `/admin` reachable directly, and `config/admin.php` says so. Real
authentication plus the server-side allowlist still apply — the gate key is an
obscurity layer on top, not the lock. Setting it is a cheap extra and costs nothing
but a bookmark; leaving it blank is not a hole.
