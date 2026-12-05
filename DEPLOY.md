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

## Limits of the free plan

- 1 GB disk, 256 MB RAM, a quarter of a CPU: fine for a demo, slow under load.
- Personal, non-commercial use only; the address stays `*.alwaysdata.net` (no custom domain on the free plan).
- E-mail goes to the log (`MAIL_MAILER=log`): password-reset e-mails are not sent.
- No automatic backups you control: copy `~/annistock-data/database.sqlite` now and then
  (`scp -i ~/.ssh/annistock_alwaysdata annistock@ssh-annistock.alwaysdata.net:annistock-data/database.sqlite .`).

## Other hosts (not used)

`Dockerfile`, `docker/`, `render.yaml` and `deploy/huggingface/` are a container setup
(Render / Hugging Face). Both now ask for a card or a paid plan, so they are kept only
for later.
