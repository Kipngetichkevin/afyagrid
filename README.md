# AfyaGrid

![AfyaGrid on desktop and phone](docs/screenshots/cover.png)

Hospital operations and ICT platform: one place for the ICT helpdesk, asset register, network monitoring, maintenance requests, staff and departments, and reports. Each facility's records are kept separate.

Built with Laravel 13, Tailwind CSS 4 and SQLite (MySQL also works through `.env`).

A personal project by [Kipngetichkevin](https://github.com/Kipngetichkevin).

## Modules

| Module | All staff | ICT officer | Facility admin |
| --- | --- | --- | --- |
| ICT Helpdesk | Report and view | Update and assign | Update and assign |
| Assets and QR labels | View and print labels | Register and update | Register and update |
| Network monitoring | View | Add, update and check | Add, update and check |
| Maintenance | Report and view | Update and assign | Update and assign |
| Reports and CSV export | No access | Full access | Full access |
| Staff and departments | No access | No access | Full access |

## Screenshots

All names and records shown are made up.

| | |
| --- | --- |
| ![Dashboard with open tickets by department](docs/screenshots/dashboard.png) | ![ICT helpdesk](docs/screenshots/helpdesk.png) |
| ![Asset page with QR code](docs/screenshots/asset-qr.png) | ![Network monitoring](docs/screenshots/network.png) |

## Requirements

- PHP 8.4.1 or newer, with the SQLite extension
- Composer
- Node.js and npm

## Setup

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate           # answer "yes" if asked to create the SQLite file
php artisan db:seed
npm install
npm run build
php artisan serve
```

Seeding creates the roles, one facility with its departments, and the first admin, `admin@afyagrid.test`. Set `ADMIN_PASSWORD` in `.env` before seeding to choose the password. If it is empty on a local machine, the password is `password`. **Change it before anyone else uses the system.**

## Try it with demo data

```bash
php artisan db:seed --class=DemoSeeder
```

This adds a made-up hospital. Sign in as `demo@afyagrid.test` with the password `password`. It only runs when `APP_ENV=local`.

## Updating an existing copy

Back up `database/database.sqlite`, then run:

```bash
composer install
php artisan migrate
npm install
npm run build
```

## Before going live

- Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`.
- Set `APP_URL` to the address staff will use.
- Use HTTPS and set `SESSION_SECURE_COOKIE=true`.
- Change the default admin password.
- Schedule database backups.

## Tests

```bash
php artisan test
```
