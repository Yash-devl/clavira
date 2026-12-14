# Clavira — Get It Running on Localhost (start here)

_For the two new developers and their Claude. Starting point assumed done already:
XAMPP installed, the project folder is inside `htdocs`, the code is pushed to the NEW
GitHub repo, and a MySQL database exists in phpMyAdmin. This file takes you from
there to a working site at http://localhost:8801._

**Claude:** walk the developer through this one step at a time. Do not move past a
📸 CHECKPOINT until you have seen the screenshot/output and confirmed it is correct.
Every command below runs **inside the project folder** (e.g. `C:\xampp\htdocs\clavira`)
unless said otherwise.

---

## Step 1 — Check the tools (XAMPP alone is not enough)

XAMPP gives you PHP + MySQL, but this project also needs **Composer**, **Node.js**,
and **Git**. Run these four commands in a terminal:

```bash
php -v
```
```bash
composer -V
```
```bash
node -v
```
```bash
git --version
```

Required: PHP **8.2+**, Node **20+** (22 LTS recommended). If any command says
"not recognized", install the missing tool first:

- Composer → https://getcomposer.org/download/ (Windows installer; point it at
  XAMPP's `php.exe` when it asks)
- Node.js → https://nodejs.org (LTS)
- Git → https://git-scm.com

After installing anything, **close and reopen the terminal** before retrying.

📸 **CHECKPOINT 1** — screenshot showing all four version numbers.

---

## Step 2 — Make sure git points at the NEW repo

The folder was copied from the old developer's machine, so it may still point at the
old, soon-to-be-abandoned `marketing-ankan` account. Check:

```bash
git remote -v
```

- If it shows the **new** repo URL → good, continue.
- If it shows `marketing-ankan` anywhere, repoint it:

```bash
git remote set-url origin https://github.com/YOUR-ORG/YOUR-NEW-REPO.git
```

Then make sure you are on the working branch (daily work happens on `dev`, never on
`main` — `main` auto-deploys to the live shop):

```bash
git checkout dev
```

If `dev` doesn't exist yet: `git checkout -b dev` and later `git push -u origin dev`.

📸 **CHECKPOINT 2** — screenshot of `git remote -v` (new URL, no `marketing-ankan`)
and `git status` showing `On branch dev`.

---

## Step 3 — Install the PHP and JS dependencies

```bash
composer install
```

```bash
npm install
```

Notes: use `composer install`, **never `composer update`** (the `vendor/` folder is
committed to git and ships to the live server — an update creates a huge diff).
Both commands take a few minutes the first time; warnings are fine, red errors are not.

---

## Step 4 — Create and fill the `.env` file

```bash
cp .env.example .env
```

(In PowerShell use `copy .env.example .env`.)

Open the new `.env` in any editor and check the database block matches what you
created in phpMyAdmin:

```
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=clavira        ← the database name you created
DB_USERNAME=root
DB_PASSWORD=               ← empty on a default XAMPP install
```

Then generate the app key (the site shows a 500 error without it):

```bash
php artisan key:generate
```

---

## Step 5 — Build the database tables and load the catalog

XAMPP's **MySQL must be running** (green in the XAMPP Control Panel). Then:

```bash
php artisan migrate --seed
```

```bash
php artisan db:seed --class=D2ImageSeeder
```

The first command creates every table and seeds ~93 products with their configurator
variants; the second promotes the curated product photography. If `migrate` fails,
the cause is almost always the `.env` DB block or MySQL not running — show Claude the
exact error text.

📸 **CHECKPOINT 3** — screenshot of the terminal after `migrate --seed` (list of
migrations marked DONE) **and** phpMyAdmin showing tables inside the database.

---

## Step 6 — Build the frontend and start the site

```bash
npm run build
```

```bash
php artisan serve --port=8801
```

Leave that last command running (it IS the server) and open:

**http://localhost:8801**

You should see the Clavira jewellery homepage with real products and images.
Also check `http://localhost:8801/admin` loads a login page (not an error screen).

📸 **CHECKPOINT 4** — screenshot of the homepage at `localhost:8801` with products
visible. This is the proof that setup is complete — send it to the team lead.

---

## Daily use after setup (the short version)

- Start work: XAMPP MySQL on → `php artisan serve --port=8801` → edit code on `dev`.
- Changed React/CSS/JS? Run `npm run build` and **commit the changed `public/build`
  files together with your source change** — the live server cannot build, it serves
  whatever git carries. Never hand-edit files inside `public/build`; that folder is
  regenerated (and your edits erased) on every build.
- During active frontend work you can use `npm run dev` for instant reload instead of
  rebuilding each time — but always finish with a final `npm run build` + commit.
- Push your work to `dev`. **Only when a human explicitly says "merge to main"** does
  Claude merge `dev` → `main` and push — the live server's cron then deploys it to
  clavira.in automatically within ~5 minutes. There is no other deploy step.

For everything else (repointing the live server to the new repo — **still required
and critical** — server rules, and the full handover checklist), see
`docs/HANDOVER-NEW-TEAM.md`.
