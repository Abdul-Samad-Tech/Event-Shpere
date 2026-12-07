# EventSphere

College event registration, check-in, and live updates. The public site is Laravel, Livewire, and Alpine. The admin panel is Filament at `/admin`.

## Tech stack

- PHP 8.2 and Laravel 12
- Livewire 3, Volt, Alpine.js, and Tailwind CSS 3
- Vite for the public CSS and JavaScript
- Filament 4 for `/admin`
- Laravel Reverb and Laravel Echo for live seats, check-ins, and announcements
- MySQL for the app database
- Spatie permission, media library, and activity log
- A queue worker for mail, certificates, and waitlist promotion

## Setup

MySQL needs an empty database named in `.env` (`DB_DATABASE`). Use three terminals after the install step.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
```

Copy the `REVERB_*` values into `.env` (or keep the placeholders from `.env.example`) and set `BROADCAST_CONNECTION=reverb`. Vite reads `VITE_REVERB_*` when it starts, so restart `npm run dev` after changing them.

Terminal 1, the site:

```bash
php artisan serve
```

Terminal 2, the assets:

```bash
npm run dev
```

Terminal 3, Reverb and the queue. Run them in two terminals, or background one of them:

```bash
php artisan reverb:start
php artisan queue:work
```

`php artisan queue:work` delivers mail, certificate generation, and waitlist promotion. The promotion job waits 15 minutes, then passes an unclaimed seat to the next person. Live seat, check-in, and announcement events broadcast immediately, so they do not wait on that worker. Reverb has to be running or the browser keeps polling.

Seeded accounts use the password `password`:

- `admin@eventsphere.test` — Filament at `/admin`
- `organizer@eventsphere.test` — organizer dashboard
- `participant@eventsphere.test` — participant dashboard

## Demo data

`php artisan demo:reset` replaces only rows created for the demo: events whose slug starts with `demo-`, and people whose email ends in `@demo.eventsphere.test`. Other events, accounts, and registrations stay. The command refuses to run when `APP_ENV=production` unless you pass `--force`.

```bash
php artisan demo:reset
```

Run `EssentialDataSeeder` first (`php artisan migrate --seed` already does). Demo students also use the password `password`. The set includes a session that is on now, upcoming nights, a full room with a waitlist claim, past check-ins, feedback, and cover images.

## Features

- Public event browse with search, filters, date range, calendar, bookmarks, and a swipe-to-save Discover deck
- Registration with a live seat count, a 15-minute waitlist claim, and a schedule-conflict warning that still lets the guest sign up
- Rotating QR tickets, a full-screen scanner with offline sync, per-gate counts, and an Excel attendance export
- Organizer door desk: check-ins per minute, estimated queue, capacity and low-rate alerts, and announcements
- Live seat counts, check-in totals, and announcements over Reverb, with polling when the socket drops
- Venue floor plan in three.js, with a flat plan on low-power devices and reduced motion
- Command palette (Ctrl or Cmd+K) and a small on-site assistant for descriptions, feedback sentiment, and event questions
- First-login interests, a participant pass, points, badges, and a leaderboard
- English and Urdu, with a saved language choice and an RTL layout for Urdu
- Share images, branded mail, certificate passes, styled status pages, and a PWA install prompt
- Certificates, feedback, and Filament admin at `/admin`
- Dark mode, a visitor timezone for displayed times, and keyboard access for menus, the filter sheet, and dialogs

## Screenshots

Save captures in `docs/screenshots/` with these file names.

![Home](docs/screenshots/home.png)

![Browse](docs/screenshots/browse.png)

![Event](docs/screenshots/event.png)

![Dashboard](docs/screenshots/dashboard.png)

![Check-in desk](docs/screenshots/check-in.png)

## Realtime

Seat counts, check-in totals, and event announcements are broadcast with [Laravel Reverb](https://laravel.com/docs/reverb). The live pulse on an event page subscribes with Laravel Echo. If the socket never connects, or it drops, that pulse falls back to polling until the socket returns.

Private channels:

- `App.Models.User.{id}` — that user’s own stream, including announcement toasts
- `event.{id}.checkin` — the event organizer and admins
- `event.{id}.announcements` — registered attendees, the organizer, and admins

Seat counts and the check-in total use the public channel `event.{id}`, because those numbers are already shown on the event page.
