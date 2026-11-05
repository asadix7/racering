---
name: deploy
description: Deploy Atorit to ParsPack shared hosting — build assets, package changed files into atorit.zip (app → ~/atorit) and public_html.zip (public/ → ~/public_html), upload and extract them through the ParsPack File Manager (مدیریت فایل). Use when the user says deploy, publish to server, upload to host, or "دیپلوی".
---

# Deploy Atorit to ParsPack

## Server layout
| Local | Server (File Manager → مدیریت فایل) |
|---|---|
| everything except `public/` | `atorit/` |
| contents of `public/` | `public_html/` |

The server's `public_html/index.php` is patched to load `../atorit/vendor/autoload.php` and `../atorit/bootstrap/app.php`. **Never overwrite it** with the local `public/index.php` (the packager excludes it). Likewise never upload `.env`, `storage/logs`, or `public/uploads` (user uploads live on the server).

Laravel's `mix()` reads the manifest from `public_path()`, which on the server is `atorit/public/`, not `public_html/`. So `mix-manifest.json` must land in both places or pages keep linking the old `style.css?id=…`; the packager adds it to `atorit.zip` as `public/mix-manifest.json` whenever it changed.

Panel: https://my.parspack.com/main/auth/log-in

## Credentials
Do **not** store, type, or ask for the panel password. The user signs in themselves in the browser (built-in pane or Chrome); the session persists. If the panel shows a login page, stop and ask the user to sign in.

## Steps

1. **Pre-flight**
   - `git status` — show the user what's uncommitted; it will ship too.
   - `npm run prod` so `public/assets/css|js` and `mix-manifest.json` are production builds.

2. **Package**
   ```bash
   bash .claude/skills/deploy/package.sh          # default: ONLY uncommitted changes (vs HEAD)
   bash .claude/skills/deploy/package.sh --full   # everything (first deploy / unsure)
   ```
   The user wants only uncommitted changes shipped, always. Use `package.sh deployed` only if they explicitly ask for everything since the last deploy.
   Show the user `deploy/app.txt` and `deploy/public.txt` and confirm before uploading. Mention any NOTE lines (composer / migrations).

3. **Upload** (ask for confirmation first — this changes the live site)
   - Open the panel → hosting service → مدیریت فایل (File Manager).
   - Upload `deploy/atorit.zip` into `atorit/`, then extract there, overwriting existing files. Delete the zip afterwards.
   - Upload `deploy/public_html.zip` into `public_html/`, extract with overwrite, delete the zip.
   - File upload needs Claude in Chrome's `file_upload` tool. If it's unavailable, give the user the two zip paths and the target folders and let them upload; Claude can still drive extraction.
   - Explore the file manager with `read_page`/`find` rather than guessing coordinates; take a screenshot before destructive clicks.

4. **Post-deploy**
   - If migrations changed or caches need clearing and the panel has a terminal/cron, run `php artisan migrate --force`, `php artisan view:clear`, `php artisan config:clear` in `atorit/`. Otherwise tell the user.
   - Open the live site and check the changed pages load without errors.
   - Mark the deployed commit: `git tag -f deployed HEAD` (only if everything shipped was committed; otherwise remind the user to commit, then tag).
   - `rm -rf deploy/`
