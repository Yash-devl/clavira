# Clavira — Handover & Setup Guide for the New Team

_Written 2026-08-19; **rewritten 2026-08-24 — the plan changed.** The earlier version
of this file assumed the `marketing-ankan` account would be abandoned and the code
moved to a brand-new repo. That is NOT the plan any more. If you have an old copy of
this document, throw it away; several of its instructions are now actively wrong._

> ### ⚠️ SUPERSEDED IN PART — read this before Part B or C (2026-12-14)
>
> This file warns you above that its 2026-08-19 version went stale. It has now done
> the same thing itself. Two things changed after it was written:
>
> 1. **The repo is `github.com/Yash-devl/clavira`, not `marketing-ankan/clavira`.**
>    Everywhere below that tells you to clone, set, or verify a `marketing-ankan`
>    remote is wrong, including the instruction telling Claude to refuse to continue
>    if the remote is anything else. Corrected in place.
> 2. **The live server moved to a different Hostinger account on 2026-11-22**, and
>    the deploy cron there is NOT this repo's `deploy/hostinger-deploy.sh`. The
>    account, path and schedule are infrastructure identifiers and this repo is
>    public, so they are not written here — get them from Ankan or
>    `docs/CREDENTIALS.local.md` (git-ignored). Pushing to `main` still deploys, and
>    now does so within about a minute.
>
> Everything else below (Part B local setup, the branch discipline, the owner-blocked
> list) was NOT re-verified on 2026-12-14. Treat an unverified step as a question for
> Ankan, not as fact.

## State at handover — 2026-12-14

Written as the previous developer stepped off the project. Everything in this
section was checked on the day; everything *outside* it was not.

### Where the code stands

`main` = `dev` = `origin/main` = `ec9b4c5`. Nothing unmerged, no uncommitted work,
75 tests / 325 assertions passing, and the deploy was confirmed reaching the live
site about 90 seconds after a push. **Nothing is half-finished** — you are not
inheriting a broken branch.

Two releases shipped that day, seven commits, all from auditing this repo's own
documentation against the code rather than trusting it. Several of the claims in
these docs turned out to be wrong, which is the main thing to take from this
section: **verify a doc claim before you build on it, including this one.**

| Fixed | Why it mattered |
|---|---|
| Scheduler used `Schedule::command()` | Dispatches via Symfony Process, which needs `proc_open` — disabled on this server. Adding the cron entry alone would have run nothing and exited 0. Now `Schedule::call()`, which runs in-process. |
| Admin revoke was a silent no-op | `update(['is_admin' => false])` with `is_admin` deliberately outside `$fillable`; the key was dropped, the endpoint returned ok, the revoked admin kept access. |
| Gold rate was deadlocked | The move guard refused any jump over 20%, and the stale baseline made every catch-up larger than that — so it could never recover. The band now widens with the baseline's age. |
| Demo checkout marked orders `paid` | `paid` feeds dashboard revenue, the verified-purchase review gate and invoice eligibility, so zero-rupee demo orders inflated revenue, earned review badges, and could mint a real GST invoice. Now stays `pending`. |
| Order numbers raced | `max('id') + 1` with no lock — two concurrent checkouts built the same `order_no` and the second got a 500 with no order and an uncleared cart. Now `lockForUpdate()`. |
| Refunds could stay `pending` for ever | The webhook never handled `refund.processed` / `refund.failed`, and pending refunds count against the refundable balance — so a rejected refund held its amount hostage with no admin path to release it. |
| No security headers | Added; see §9 of `ADMIN-ACCESS-AND-DEPLOY.md` before touching them. |

### Three things open on the SERVER (none of them are in git)

These need hPanel or SSH. They are the first things worth doing.

1. **The `schedule:run` cron entry has never been added.** Nothing in the schedule
   has ever run. The proof is `https://clavira.in/api/health` reporting
   `"backup": "no backup found"`. Confirm the live path in hPanel first — the path
   in older notes is from the pre-November server — then add it to run every minute.
2. **`php artisan clavira:demo-audit` has never been run on live.** It is read-only
   and does not shell out, so it works on this server. It reports how many demo
   orders exist, how much of the reported revenue is fake, and which invoice numbers
   they consumed. **Nobody knows the count** — it could be zero. The code fix stops
   new ones; it does not correct rows already written.
3. **Backups do not exist and `clavira:backup` cannot create one.** It shells to
   `mysqldump` through the same disabled `proc_open`. It is left scheduled on purpose
   so the failure stays on the record. The real fix is the host's own backup feature,
   or a PDO-only dump. **Take a backup before merging any migration.**

### One thing that was simply waiting on a clock

At handover the live gold rate still read ₹7,450 dated 2026-07-15. The fix was
deployed and running; `ensureFresh()` just holds a 60-minute cooldown between fetch
attempts. If it has not corrected itself by the time you read this, something else is
wrong — but first check whether an admin published a rate by hand, which is the quick
fix: **Admin → Settings → Gold Rates** writes directly and bypasses the move guard
entirely. Note that this also means the manual path has no sanity check at all: a
typo there publishes instantly.

### The order to do the open items in — runbook

Written 2026-12-14 for the next working session. **The order matters.** Items 5 and 6
change live data or live config, and item 3 tells you whether item 4 is even needed.
Doing these out of order is the way this goes wrong.

#### 0. First, take a database backup. Not optional.

hPanel → Backups. Nothing below should be attempted without one, because
`clavira:backup` **cannot make one for you** (see above). Confirm the backup actually
exists and note its timestamp before moving on. This is also the standing rule for
any migration: back up before it merges.

#### 1. Check whether the gold rate fixed itself (30 seconds, zero risk)

```
curl https://clavira.in/api/gold-rate
```

The fix was deployed 2026-12-14 and the lazy-refresh cooldown expired about 15:28Z
that day.

- **Moved off 7450** → the automatic path works. Nothing to do. This also proves the
  feed is reachable from the server.
- **Still 7450** → publish by hand: **Admin → Settings → Gold Rates**.
  ⚠️ That path writes straight to the table and has **no sanity check at all** — a
  mistyped figure publishes instantly to every price on the site.

Do this one first because it is the only item that might already be done, and the
answer tells you whether the fetch works *before* you wire up the scheduler.

#### 2. Add the `schedule:run` cron entry

hPanel → Cron Jobs, **every minute**:

```
cd <live-laravel-path> && php artisan schedule:run >> storage/logs/schedule.log 2>&1
```

- **Confirm the live path in hPanel first.** Older notes in this repo carry the
  pre-November path and it is wrong.
- Verify: wait two minutes, then check `storage/logs/schedule.log` exists and is
  being written to.
- **Expect `clavira:backup` to fail every night.** It is left scheduled on purpose so
  the failure stays visible. That is not a new bug you introduced.

#### 3. Run the demo-order audit (read-only — changes nothing)

```
php artisan clavira:demo-audit
```

Reports how many demo orders exist, how much of the reported revenue is fake, which
invoice numbers they consumed, and how many are still one click from consuming
another. **Run this before deciding anything** — the count may be zero, which would
make the next item moot.

#### 4. Decide what happens to any demo orders — owner's call, not a developer's

Voiding, cancelling or restating them is an accounting and tax decision. The audit
command deliberately has no `--fix` flag for this reason. **Do not let anyone "just
delete them"** — invoice numbering is gapless by design and deletions show up.

#### 5. Razorpay live keys — the one that actually opens the shop

Until these are set the shop cannot take money, and checkout stays in demo mode.

- After editing the server `.env`, **make sure the config cache is rebuilt**.
  Production runs `config:cache`, so an `.env` edit on its own can change nothing at
  all. Check what the server's deploy script does about caches before assuming.
- Verify with a **real low-value payment end-to-end, then refund it.** That exercises
  the capture path, the confirmation email, the invoice, and the refund webhook in
  one go.
- Note the behaviour change: real payments mark orders `paid` again. The `pending`
  behaviour you may have read about is demo mode being honest, not a bug.

#### 6. The remaining owner-supplied values

- **SMTP mailbox password** — unblocks admin invites, order confirmations and login
  alerts. Until it is set, an invited admin cannot receive their set-password link.
- **`SELLER_*` GST fields** — required for invoices to be correct.
- **Brand phone** — the placeholder `+91 90000 00000` is live on every page right now.

#### 7. Device QA (needs real hardware, not a browser)

The virtual try-on has only ever been exercised against a faked camera. Test it with
a real camera on a real phone, and do a Safari/iOS pass on the storefront.

#### Rules for the day

- **Never re-run `deploy/hostinger-setup.sh`** — `migrate:fresh --seed` wipes live.
- `composer install`, **never** `composer update`.
- **Merging to `main` deploys in about 90 seconds.** There is no undo except another
  deploy.
- The rest of the traps are in the section directly below. Read it first.

### Traps that cost real time — read before your first push

- **`git push origin` can resolve to the wrong GitHub identity** and fail with a 403
  naming an account you have never heard of. Push with the account in the URL
  instead, from a real terminal so the credential helper can prompt.
- **`gh pr create` may fail with "must be a collaborator"** even when pushing works.
  Check `gh auth status` against your actual repo permissions.
- **`composer install` only, never `composer update`**, unless explicitly asked.
- **Never re-run `deploy/hostinger-setup.sh`.** It runs `migrate:fresh --seed` and
  wipes the live database.
- **Never hand-edit anything in `public/build`** — `vite build` destroys it. Edit
  source, rebuild, commit the result (the server has no Node or Composer).
- **A new top-level path in `public/` must be added to the whitelisted file route in
  `routes/web.php`**, or on live it falls through to the SPA and returns HTML. This
  has already silently broken the try-on runtime, the service worker and the offline
  page once.
- **`proc_open` / `exec` are disabled for PHP CLI on this server.** Anything that
  shells out fails quietly. Check this before writing a command that calls a binary.

### Not in git — must be handed over person-to-person

`docs/CREDENTIALS.local.md` (git-ignored, holds admin passwords), hPanel access for
the account the site moved to in November 2026, the server `.env`, and a GitHub
collaborator invite. **This repo is public** — if a task looks like it needs a secret
committed, stop and ask.

### Still blocked on the owners, not on development

Live Razorpay keys (**the shop cannot take money until these are set** — checkout
runs in demo mode and now honestly reports orders as `pending` rather than falsely
claiming payment), the SMTP mailbox password, the `SELLER_*` GST fields, and the
brand phone number, which is still the placeholder `+91 90000 00000` on every page.

---

**The current plan:**

- **Yash takes over Clavira development**, working with Claude (Claude Code).
- **Ankan keeps push/deploy control.** `main` deploys itself to the live shop, and
  only Ankan pushes or merges to `main`. Developers work on `dev` and feature
  branches; deploying is Ankan's call, every time.
- **The repo is `github.com/Yash-devl/clavira`** (public). [Corrected 2026-12-14 — the
  2026-08-24 text said `marketing-ankan/clavira`.] On 2026-08-24 the
  live server was switched to pull from it directly (verified in the deploy log).
  The temporary second repo (`yashwinquest-cell/clavira`) is **retired** — nobody
  works there, nothing pulls from it.
- The boss takes over IndiaTutors — a separate project that lives on the **same
  Hostinger account** as a different website. When in hPanel, always check the
  "Website name" dropdown: Clavira is **clavira.in** (site id `fLlafAQ5m`);
  indiatutorsonline.com (site id `YFZg32xAC`) is NOT Clavira. Keys, crons and
  databases added under the wrong site silently do nothing for this project.

**How to use this file:** read Part A (and A2 — it describes real, live problems),
then follow Part B step by step **with Claude**, one checkpoint at a time. Claude:
treat Part D as your standing rules for this project, and do not move past any
📸 CHECKPOINT until the developer has shown you the screenshot/output it asks for and
you have confirmed it looks right.

---

## Part A — How the whole system works (read this first)

There are three copies of Clavira, and changes flow in one direction:

```
Your PC (XAMPP, localhost)  →  GitHub: Yash-devl/clavira      →  Hostinger (LIVE clavira.in)
        you edit here             dev branch = daily work            a cron job pulls `main`
                                  main branch = LIVE                 every minute and      
                                  (Ankan controls main)              deploys automatically
```

The three facts that explain everything else:

1. **Pushing to `main` IS deploying.** A cron job on the Hostinger server runs
   a deploy script every minute. (Until 2026-11-22 that was this repo's
   `deploy/hostinger-deploy.sh` every ~5 minutes; after the server move it is a
   script on the server itself, which is not in this repo — ask Ankan.) It does
   `git pull origin main`; if
   anything changed it runs migrations, refreshes the built assets, and rebuilds
   caches. There is no "deploy button" — merging to `main` is the button.
   Therefore: **all daily work happens on the `dev` branch**, and `main` is only
   touched by Ankan (or with Ankan's explicit, per-release approval).

2. **`vendor/` and `public/build` are committed to git on purpose.** Hostinger shared
   hosting cannot run Composer or Node (the `proc_*` PHP functions are disabled), so
   the PHP dependencies (`vendor/`) and the compiled frontend (`public/build`) ship
   inside the repo. This means: after changing any React/CSS/JS file you must run
   `npm run build` and **commit the changed files in `public/build` too**, or the live
   site will not show your change. To avoid build-file merge conflicts, prefer
   building once, right before a release, rather than on every dev commit.

3. **The stack:** Laravel 12 (PHP 8.2+), MySQL, React 19 + Vite 7 SPA, Tailwind
   CSS 4, Razorpay payments. Locally it runs under XAMPP at `http://localhost:8801`.

### Things that exist but are NOT in the repo (must be handed over separately)

- `docs/CREDENTIALS.local.md` — admin/owner credentials file. It is **git-ignored**,
  so it is NOT in the repo. Get it directly from Ankan and keep it out of git —
  **the repo is public**; anything committed is world-readable forever.
- The server's `.env` (database password, mail password, Razorpay keys when they go
  live). It lives only on the Hostinger server.
- **Hostinger hPanel access.** Access is via a collaborator login on the
  `connect@winquestonline.com` account. The boss/owner adds new collaborators.
  Without hPanel + SSH access you cannot administer the server.
- Note for SSH: Hostinger SSH uses **port 65002**, and at least one local ISP
  blocked that port — if `ssh` hangs forever, retry on a **phone hotspot**. The
  SSH host/username/password are on hPanel → (clavira.in) → Advanced → SSH Access.

---

## Part A2 — Current state of LIVE + open items (2026-08-24). Read before your first task.

> **Partly superseded — see "State at handover — 2026-12-14" at the top of this file.**
> That section is the current open-items list. Keep reading here for the history of how
> each item arose, but where the two disagree, the 2026-12-14 one was verified; this
> one was not.

This section is a snapshot of real, unresolved problems. Whoever fixes one should
update this section.

1. **The live site is running the PRE-UPGRADE code.** On 2026-08-21 a 34-commit
   release ("virtual try-on" and more, `0cde245` → `1c94d2f`) was pushed, but the
   deploy failed on the server and live was **rolled back** with commit `fa3e97b`
   ("Restore live to pre-upgrade tree (deploy failed at migrate)"). So: the tip of
   `main` describes a rollback, and the try-on work exists in history (and on `dev`)
   but is **not live**. Do not assume clavira.in shows what `dev` shows.

2. **Two TEMP commits are on `main` and must be reverted** once the pipeline is
   proven: `2935ba5` (a token-guarded route that tails the deploy log over HTTP —
   a security hole once active) and `6346384` (a web-root probe file,
   `public/images/deploy-probe.txt`). Revert them (`git revert`) — do not rewrite
   history; the server pull is `--ff-only` and force-pushes break it.

3. **The deploy pipeline is UNPROVEN.** The deploy log shows only ONE fully
   successful cron deploy ever (2026-07-15). The 2026-08-21 failure was never
   root-caused — the log doesn't even contain a "deploying" entry for that day,
   which means the cron script died before its first log line and the pulls/migrate
   that did happen were run by hand. Until a test deploy passes end-to-end
   (Part C), treat every push to `main` as an experiment that needs verifying.

4. **How to read the deploy log.** On the server:
   `storage/logs/deploy.log` under the Laravel dir. It is 99% three-line pull spam
   ("From … / branch main -> FETCH_HEAD / Already up to date."). To see only the
   interesting lines (deploys, errors):

   ```bash
   grep -n -v -E 'FETCH_HEAD|^From https|^Already up to date' storage/logs/deploy.log | tail -100
   ```

5. **Known symptom of the broken 08-21 deploy:** the server is serving a **stale
   route cache** — code at HEAD includes routes that the running app doesn't know.
   If routes behave impossibly on live, run the cache steps from
   `deploy/hostinger-deploy.sh` by hand (`php artisan config:cache && php artisan
   route:cache && php artisan view:clear`) and note what errors.

---

## Part B — One-time local setup (do this once per developer PC)

### B1. Install the required tools

- **XAMPP** with **PHP 8.2.x** (Laravel 12 needs PHP ≥ 8.2 — check with `php -v`).
- **Composer** (getcomposer.org) — PHP package manager.
- **Node.js 22 LTS** (nodejs.org) — needed for `npm run build` / `npm run dev`.
- **Git** (git-scm.com).

Open a terminal and run each of these; every one must print a version, not an error:

```bash
php -v
composer -V
node -v
git --version
```

📸 **CHECKPOINT 1** — screenshot of the terminal showing all four version numbers.
Claude: verify PHP is 8.2+ and Node is 20+ before continuing.

### B2. Get the project from the repo (not by pasting folders)

From inside `C:\xampp\htdocs` (or wherever your XAMPP htdocs is):

```bash
git clone https://github.com/Yash-devl/clavira.git clavira
```

If you were given a pasted/copied folder instead, verify its remote — inside the
project folder:

```bash
git remote -v
git branch -a
```

`origin` must be `https://github.com/Yash-devl/clavira.git` and you should see
`main` and `dev` branches. If the remote points anywhere else (in particular the
retired `yashwinquest-cell/clavira`), fix it:

```bash
git remote set-url origin https://github.com/Yash-devl/clavira.git
```

Then start your work from `dev`:

```bash
git checkout dev
git pull origin dev
```

📸 **CHECKPOINT 2** — screenshot of `git remote -v` and `git branch -a` output.
Claude: refuse to continue if the remote is anything other than
`Yash-devl/clavira` — that is the ONLY repo. [Corrected 2026-12-14; this line named
`marketing-ankan/clavira` until then, so a developer who followed it would have
repointed a working checkout at an abandoned account.]

Note for whoever pushes: on a machine where `gh` is signed in as a different account,
`git push origin` can resolve to the wrong identity and fail with a 403 naming it.
Pushing with the account in the URL — `git push https://<user>@github.com/Yash-devl/clavira.git <branch>`
— works, but needs a real terminal so the credential helper can prompt.

### B3. Database

In XAMPP Control Panel start **Apache** and **MySQL**, open
`http://localhost/phpmyadmin`, and create a database named **`clavira`**
(collation `utf8mb4_unicode_ci`). If you already created one under another name,
that's fine — just remember the name for the next step.

📸 **CHECKPOINT 3** — screenshot of phpMyAdmin showing the `clavira` database in the
left sidebar.

### B4. Configure and install — run inside the project folder

```bash
composer install
```

```bash
npm install
```

```bash
cp .env.example .env
```

Now open `.env` in an editor and check these lines (defaults are usually already
right for XAMPP):

```
DB_HOST=127.0.0.1
DB_DATABASE=clavira      ← your database name from B3
DB_USERNAME=root
DB_PASSWORD=             ← empty on default XAMPP
```

Then:

```bash
php artisan key:generate
```

```bash
php artisan migrate --seed
```

```bash
php artisan db:seed --class=D2ImageSeeder
```

`migrate --seed` builds all tables and loads the product catalog (~93 products);
`D2ImageSeeder` promotes the curated photography. If `migrate` fails, the error is
almost always the `.env` DB block — show Claude the exact error.

📸 **CHECKPOINT 4** — screenshot of the terminal after `migrate --seed` finishes
(the list of migrations with DONE), and phpMyAdmin now showing tables inside the DB.

### B5. Build the frontend and run the site

```bash
npm run build
```

```bash
php artisan serve --port=8801
```

Open **http://localhost:8801** — you should see the Clavira jewellery homepage with
products and images. Also try `http://localhost:8801/admin` (login page or 404-if-
gated is both fine — it just must not be a Laravel error screen).

📸 **CHECKPOINT 5** — screenshot of the homepage at `localhost:8801` showing real
products. This is the "setup complete" proof.

---

## Part C — Proving the deploy pipeline (the one server task still open)

**What was done on 2026-08-24:** the server's git remote was switched to the shared
repo and verified two ways — `git remote -v` on the server, and a fresh cron tick in
the deploy log. The repo is public, so the server needs no token to pull.

**Superseded 2026-11-22:** the site was moved to a different Hostinger account, so
that verification no longer describes the live box, and the deploy-log route
referenced below is frozen. Deploys from `main` were confirmed working again on
2026-12-14 by pushing and watching the live site stay healthy.

**What is NOT yet done:** nobody has proven a full deploy end-to-end since
2026-07-15 (see Part A2 #3). Before the first real release, run this test —
**Ankan does this**, since it touches `main`:

1. On the PC: make a harmless change (bump a comment or version string), commit to
   `dev`, merge to `main`, push.
2. Wait ~5–10 minutes.
3. SSH into the server (hPanel → clavira.in → Advanced → SSH Access; port 65002;
   phone-hotspot trick if it won't connect). The app lives at:

   ```bash
   cd ~/websites/fLlafAQ5m/public_html/laravel
   tail -40 storage/logs/deploy.log
   ```

   You must see a fresh `deploying <old-hash> -> <new-hash> … deploy complete`.
   If instead there's an error (or nothing new at all), STOP releasing and
   root-cause it with Claude — this exact silence is what ate the 2026-08-21
   release.

📸 **CHECKPOINT 6** — screenshot of the `deploy.log` tail showing a successful
deploy of the test commit. Until this passes, treat the pipeline as broken.

**Never do on the server:** do not run `deploy/hostinger-setup.sh` again — it runs
`migrate:fresh`, which **wipes the entire live database** (orders, admins,
everything). It was for first-time install only. To change the site's domain, the
safe tool is `deploy/set-domain.sh`.

---

## Part D — Standing rules for Claude (the daily workflow)

Claude: these are project rules from the previous maintainer, learned the hard way.
Follow them on every task in this repo.

### Branch & deploy discipline

- **Work on `dev`. Push to `dev` by default.** Never push, merge to, or commit on
  `main`. Deploys are **Ankan's call**: when a release is ready, tell the developer
  to ask Ankan to promote `dev` → `main`. Only skip this if the person in the
  conversation IS Ankan and explicitly says "merge to main" / "deploy this".
- The merge-to-main procedure, when explicitly requested by Ankan:

  ```bash
  git checkout main
  git pull --ff-only origin main
  git merge dev
  git push origin main
  git checkout dev
  ```

  Then verify **https://clavira.in** after ~1–2 minutes (it was ~5–10 before the
  2026-11-22 server move) AND check
  `storage/logs/deploy.log` on the server (Part C step 3) — a push that pulls but
  doesn't finish deploying fails **silently** on the website itself.
- Before any merge to main, confirm the change was seen working on localhost
  (ask for a screenshot if the change is visual).
- **Never force-push and never rebase published branches** — the server pull is
  `--ff-only`; rewritten history breaks deploys permanently until fixed by hand.

### Build & assets (the traps)

- **Frontend change ⇒ `npm run build` ⇒ commit `public/build` changes** in the same
  commit as the source change (or in the release-prep commit). The server cannot
  build; it serves what git carries.
- **Never hand-edit anything inside `public/build`** — `vite build` deletes and
  regenerates that folder, so manual edits there are silently destroyed. The source
  of truth is `resources/` (code) and `public/images` (images).
- **`vendor/` is committed.** Run `composer install` (honors the lock file), never
  `composer update`, unless explicitly asked to upgrade a dependency — a casual
  update produces a massive vendor diff that ships straight to production.
- `deploy/hostinger-deploy.sh` **git-pulls itself while it runs**. If it ever needs
  editing, changes must be **appended** to the end of the file — every earlier byte
  must stay identical — or bash can misread the running script mid-deploy.

### Server facts

- Live site: **https://clavira.in** (temp URL on the same docroot:
  `olivedrab-butterfly-264768.hostingersite.com`). Admin panel: `/admin`.
- Laravel dir on the server: `~/websites/fLlafAQ5m/public_html/laravel`.
- On the server, `DB_HOST=localhost` (not `127.0.0.1`) and `SESSION_DOMAIN=null` —
  do not "fix" these.
- Secrets (`.env`, `docs/CREDENTIALS.local.md`) never go into git — **the repo is
  public**. If a task seems to need a secret committed, stop and ask.
- Migrations must always be additive/safe — the cron runs `php artisan migrate
  --force` on live data. Never write a migration that drops or truncates existing
  tables without an explicit, confirmed instruction.

### Working with developers new to this stack

- Before any risky step (anything touching `main`, the server, migrations, or
  deletions), explain in one or two plain sentences what is about to happen and
  what could go wrong, then wait for their OK.
- At every 📸 CHECKPOINT in this document, ask for the screenshot/output and
  actually inspect it before proceeding. If a checkpoint fails, debug it fully
  before moving on — do not stack a new step on a broken one.
- After finishing any visual change, ask the developer to check it at
  `localhost:8801` themselves (and on a narrow/mobile width) before offering to
  hand it to Ankan for release.

---

## Part E — Handover completion checklist (for Ankan / the boss)

- [ ] `docs/CREDENTIALS.local.md` handed over privately (it is NOT in the repo)
- [ ] Yash added as hPanel collaborator and can open the **clavira.in** site pages
- [ ] Yash has GitHub access to `Yash-devl/clavira` (collaborator, so he can
      push `dev`/feature branches; `main` stays protected by Ankan's control)
- [ ] Yash completed Part B with all five screenshots
- [ ] Test deploy passed end-to-end (Part C, Checkpoint 6)
- [ ] The two TEMP commits reverted (Part A2 #2)
- [ ] The 2026-08-21 deploy failure root-caused, then the try-on release re-shipped
- [ ] `yashwinquest-cell/clavira` archived on GitHub (read-only; nothing points at
      it any more, but archiving prevents accidental pushes)
- [ ] Pending owner items known to the team: Razorpay live keys, SMTP mailbox
      password, product photography/prices (see `docs/ROADMAP.md`)
