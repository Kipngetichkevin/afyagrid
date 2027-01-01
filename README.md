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
| Internet status, speed tests and connected nodes | No access | Full access | Full access |
| Maintenance | Report and view | Update and assign | Update and assign |
| Reports and CSV export | No access | Full access | Full access |
| Staff and departments | No access | No access | Full access |

## Screenshots

All names and records shown are made up.

| | |
| --- | --- |
| ![Hospital areas without internet](docs/screenshots/areas.png) | ![Dashboard with open tickets by department](docs/screenshots/dashboard.png) |
| ![Internet monitoring](docs/screenshots/internet.png) | ![Every address on the network](docs/screenshots/nodes.png) |
| ![ICT helpdesk](docs/screenshots/helpdesk.png) | |
| ![Asset page with QR code](docs/screenshots/asset-qr.png) | ![Network devices](docs/screenshots/network.png) |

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
php artisan serve --port=8010
```

Then open http://localhost:8010.

Seeding creates the roles, one facility with its departments, and the first admin, `admin@afyagrid.test`. Set `ADMIN_PASSWORD` in `.env` before seeding to choose the password. If it is empty on a local machine, the password is `password`. **Change it before anyone else uses the system.**

## Network monitoring

Open **Network > Settings**, check the network AfyaGrid found, and save. Then keep the monitor running next to the app:

```bash
php artisan schedule:work
```

On Windows, double-click `start-afyagrid.bat` to start both. Use `start-on-hospital-network.bat` if other computers need to open AfyaGrid.

- The internet is checked every minute with a small ping to 1.1.1.1 and 8.8.8.8, and to your router. If ping is blocked, it asks Cloudflare and Google for their connection test page.
- Monitored devices are checked every 2 minutes. A silent device is tried twice before it is called offline.
- **Hospital areas** shows which departments have no connection. On that page, choose the switch, access point or other always-on device that serves each area. On a device, set **Gets its connection from** so the real cause is named when a main switch fails.
- The network is scanned every hour, or when you press **Scan now**. Only private networks up to 1,022 addresses can be scanned.
- A scan finds devices on the same network as the AfyaGrid computer. Other VLANs may not show, or may show without a hardware address.
- Speed tests use speed.cloudflare.com and about 12 MB of data. They run only when you press the button.

Only scan networks you are allowed to manage.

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
