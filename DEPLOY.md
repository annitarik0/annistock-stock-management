# Deploying ANNISTOCK

**Live:** https://annistock.alwaysdata.net (alwaysdata free plan, no card).

## How it runs

| Piece | Where |
|---|---|
| Hosting | alwaysdata free plan: 1 GB disk, 256 MB RAM, PHP 8.4 (Apache) |
| Code | `~/annistock-app` on the server, a clone of `main` |
| Web root | `~/annistock-app/public/` (Web → Sites in the alwaysdata panel), HTTPS forced |
| Database | SQLite at `~/annistock-data/database.sqlite` (outside the code folder, so redeploys never touch it) |
| Config | `~/annistock-app/.env` on the server (not in git) |
| Uploads | `storage/app/public` on the server; the disk is permanent, so product images are kept |
| Logs | `~/annistock-app/storage/logs/laravel.log` and `~/admin/logs/` |

The account PHP version is set to **8.4** (Environment in the panel): some locked
packages (dompdf's CSS parser) do not allow 8.5 yet.

## Redeploy

Push to `main`, then from the app folder in Git Bash:

```bash
bash deploy/alwaysdata/deploy.sh
```

It builds the Vite assets on your PC, uploads them, then on the server pulls `main`,
installs Composer packages, runs migrations and rebuilds the caches.
It uses the SSH key `~/.ssh/annistock_alwaysdata`.

## Production `.env` security settings

| Setting | Value | Why |
|---|---|---|
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | No stack traces; links are built from `APP_URL` only |
| `APP_URL` | `https://annistock.alwaysdata.net` | The only host the app answers to (`trustHosts`) |
| `LOG_LEVEL` | `warning` | Keeps request details out of the log |
| `SESSION_ENCRYPT` | `true` (the default) | Session payloads are encrypted in the database |
| `ADMIN_PASSWORD` | empty after the first admin exists | `app:create-admin` only runs while no admin exists |

Security headers (CSP, HSTS, X-Frame-Options...) come from
`App\Http\Middleware\SecurityHeaders` and `public/.htaccess`. Uploaded files under
`/storage` are served only if they are images (`storage/app/public/.htaccess`).

## Limits of the free plan

- 1 GB disk, 256 MB RAM, a quarter of a CPU: fine for a demo, slow under load.
- Personal, non-commercial use only; the address stays `*.alwaysdata.net` (no custom domain on the free plan).
- E-mail goes to the log (`MAIL_MAILER=log`), so self-service "forgot password" is
  turned off (the reset token would only be written to the log). An admin sets a new
  password from **Users → Edit**. To turn it back on, configure a real mailer
  (`MAIL_MAILER=smtp` and its settings) or set `PASSWORD_RESET_BY_EMAIL=true`.
- No automatic backups you control: copy `~/annistock-data/database.sqlite` now and then
  (`scp -i ~/.ssh/annistock_alwaysdata annistock@ssh-annistock.alwaysdata.net:annistock-data/database.sqlite .`).

## Other hosts (not used)

`Dockerfile`, `docker/`, `render.yaml` and `deploy/huggingface/` are a container setup
(Render / Hugging Face). Both now ask for a card or a paid plan, so they are kept only
for later.
