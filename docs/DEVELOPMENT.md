# Development Guide

## Environment
Documented environment: Windows 11, Laragon, PHP, Laravel 11, MySQL, Composer, Node.js/npm. Local URL: `http://manufacturing-document-intelligence.test`.

## Setup outline
Verify actual `.env.example`, migrations, Composer scripts, and npm scripts before running:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan optimize:clear
```

If queued processing is used, run:

```bash
php artisan queue:work
```

## Demo account variables
The documented mechanism uses `config/demo.php` and `DemoAccountSeeder`, gated by `DEMO_MODE`.

```dotenv
DEMO_MODE=true
DEMO_ADMIN_EMAIL=admin@mdi.local
DEMO_ADMIN_PASSWORD="replace-with-a-unique-strong-secret"
DEMO_STAFF_EMAIL=staff@gmail.com
DEMO_STAFF_PASSWORD="replace-with-a-unique-strong-secret"
DEMO_MANAGER_EMAIL=manager@gmail.com
DEMO_MANAGER_PASSWORD="replace-with-a-unique-strong-secret"
```

Initial administrator credentials must be separate; demo administrator email must differ from `INITIAL_ADMIN_EMAIL`.

After environment changes:

```bash
php artisan optimize:clear
php artisan db:seed --class=DemoAccountSeeder
```

Never commit `.env` or real secrets.

## Frontend assets
For a built demo, stop the Vite dev server, remove stale `public/hot` if present, then:

```bash
npm run build
php artisan optimize:clear
```

## Verification
```bash
php artisan route:list
php artisan migrate:status
php artisan test
```

Avoid destructive database commands unless a backup exists and the action is intentional.

## Quick Tunnel
Cloudflare Quick Tunnel to local Laragon is temporary. The local machine/services must stay online and the URL can change. Permanent hosting requires a hosted application, database, private storage, queue worker, backups, HTTPS, secrets management, and monitoring.
