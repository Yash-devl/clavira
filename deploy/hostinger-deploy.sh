#!/usr/bin/env bash
#
# Ongoing auto-deploy for Hostinger, run by cron.
# Pulls main; if anything changed, applies migrations, refreshes the
# built assets at the web root, and rebuilds caches. No Composer needed
# (vendor/ ships in the repo).
#
# Cron command:
#   /bin/bash /home/USER/websites/SITE/public_html/laravel/deploy/hostinger-deploy.sh
#
# NOTE: this script git-pulls itself mid-run, so edits must be APPENDED
# (keep all earlier bytes identical) or bash may misread the running file.
set -e
export PATH="/usr/local/bin:/usr/bin:/bin:$PATH"

LARAVEL_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DOCROOT="$(dirname "$LARAVEL_DIR")"
cd "$LARAVEL_DIR"

# Log to file here (Hostinger's cron field rejects shell redirects)
exec >> "$LARAVEL_DIR/storage/logs/deploy.log" 2>&1

BEFORE="$(git rev-parse HEAD)"
git pull --ff-only origin main
AFTER="$(git rev-parse HEAD)"

if [ "$BEFORE" = "$AFTER" ]; then
  exit 0   # nothing new — stay quiet
fi

echo "[$(date '+%Y-%m-%d %H:%M:%S')] deploying $BEFORE -> $AFTER"

# Apply any new migrations (safe: only runs pending ones — never fresh/refresh)
php artisan migrate --force

# Refresh built front-end assets exposed at the web root
rm -rf "$DOCROOT/build"
cp -r "$LARAVEL_DIR/public/build" "$DOCROOT/build"

# Keep the images symlink in place (admin uploads + catalog)
[ -L "$DOCROOT/images" ] || { rm -rf "$DOCROOT/images"; ln -sfn "$LARAVEL_DIR/public/images" "$DOCROOT/images"; }

# Rebuild caches against the new code
php artisan config:cache
php artisan route:cache
php artisan view:clear

echo "[$(date '+%Y-%m-%d %H:%M:%S')] deploy complete"

# --- appended (per the append-only rule above) ---------------------------
# Try-on runtime + 3D pieces live under laravel/public but must be reachable
# at the web root, same as images/. Symlinks survive future pulls, so this
# only has to succeed once. NOTE: on the deploy that first ships these lines
# bash is still executing the previous version of this file (old inode), so
# they take effect from the NEXT changed deploy onward — push any trivial
# commit after the main one to trigger it.
[ -L "$DOCROOT/models" ] || { rm -rf "$DOCROOT/models"; ln -sfn "$LARAVEL_DIR/public/models" "$DOCROOT/models"; }
[ -L "$DOCROOT/mediapipe" ] || { rm -rf "$DOCROOT/mediapipe"; ln -sfn "$LARAVEL_DIR/public/mediapipe" "$DOCROOT/mediapipe"; }
echo "[$(date '+%Y-%m-%d %H:%M:%S')] tryon runtime symlinks ensured"

# ---- appended 2026-12-03 (append-only — see NOTE at the top) ----------------
# Git replaces this file on pull, so the bash already running it finishes the
# OLD copy: anything appended here first runs on the deploy AFTER the one that
# delivers it. Everything below is idempotent for that reason.

# vendor/ ships in the repo and the server has no Composer, so nothing ever
# refreshed the package manifest — a newly added package (dompdf, for invoice
# PDFs) was never registered. Rebuild it, then re-cache against it.
php artisan package:discover
php artisan config:cache
php artisan route:cache

# Static files that live in public/ but are served from the web root. Only
# build/ and images/ were exposed before, so the PWA files fell through to the
# SPA shell (HTML with a 200). models/ and mediapipe/ are linked just above.
for f in sw.js manifest.webmanifest offline.html; do
  if [ -f "$LARAVEL_DIR/public/$f" ]; then cp -f "$LARAVEL_DIR/public/$f" "$DOCROOT/$f"; fi
done
# robots.txt is a route now; the static copy setup left at the web root shadows it.
if [ ! -f "$LARAVEL_DIR/public/robots.txt" ]; then rm -f "$DOCROOT/robots.txt"; fi

echo "[$(date '+%Y-%m-%d %H:%M:%S')] post-deploy sync complete"
