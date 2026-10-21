# STI Online Voting System

Student Council (SSG) election system for STI College, built on the TALL stack:
Laravel 12, Livewire 3, Alpine.js and Tailwind CSS 4, with Pest for tests.

## Requirements

- PHP 8.3 with the `gd`, `pdo_mysql`, `zip`, `mbstring`, `fileinfo` and `intl` extensions
- Composer 2
- Node 20+ and npm
- MySQL 8 or MariaDB 10.4+

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate

# create the database first, e.g.  CREATE DATABASE sti_voting CHARACTER SET utf8mb4;
# then set DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env

php artisan migrate --seed
php artisan storage:link
npm install
npm run build

php artisan serve          # http://localhost:8000
php artisan schedule:work  # in a second terminal: opens/closes elections every minute
```

On XAMPP, if `php -v` reports an older PHP, put PHP 8.3 first on your PATH before running
`composer` or `artisan` (for example `C:\php83`).

**Logo:** put the official logo at `public/images/sti-logo.png`. Until that file exists, the app
shows a text fallback ("STI College"). Admins can also upload an override under **Settings**.

### Production checklist

- `APP_ENV=production` and `APP_DEBUG=false`. Session cookies then default to HTTPS-only, links are
  forced to HTTPS, and HSTS is sent.
- Add a cron entry: `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1`.
  Without it, scheduled elections never open or close on their own.
- `php artisan config:cache route:cache view:cache`.

## Demo accounts (seeded)

| Role | Login | Password |
|---|---|---|
| Admin (COMELEC) | `admin@sti.edu` | `password` |
| Student (has not voted yet) | `02000123456` … `02000123465` | `password` |
| Students | `02000123456` … `02000123755` (300 total) | `password` |

The seeder creates:

- **SSG Election 2026:** open for the next 6 days, with about 97 ballots already cast.
- **SSG Election 2025:** closed and published, with 214 ballots, so the results page has data.

## Tests

```bash
php artisan test
```

Tests run on in-memory SQLite. They cover the required rules:

- double voting, both sequential and a two-tab race
- the voting time window
- candidates from another position or election
- `max_selections`
- 403 for students on admin routes
- results hidden until they are published
- candidate edit lock while voting is open
- ballots with no user reference

They also cover CSV import, the exports, and the security headers.

## How it works

| Concern | Where |
|---|---|
| Casting a ballot | `app/Actions/CastBallot.php` |
| Election status changes and auto open/close | `app/Actions/ChangeElectionStatus.php`, `routes/console.php` |
| Who can do what | `app/Policies/ElectionPolicy.php`, `app/Policies/ElectionContentPolicy.php`, gates in `AppServiceProvider` |
| Tallies and turnout | `app/Services/ElectionResults.php` |
| CSV import | `app/Actions/ImportStudents.php` |
| Screens | `app/Livewire/{Auth,Student,Admin}` + `resources/views/livewire` |

### Vote secrecy and integrity

- `ballots` and `ballot_votes` have no `user_id`. `election_voters` records only *that* a student voted.
- Submitting a ballot runs in one transaction. The `election_voters` row is inserted first, and its
  unique index on `(election_id, user_id)` is the final guard against double clicks and two open
  tabs. A duplicate-key error is shown to the student as "You have already voted."
- The election row is share-locked while a ballot is written, so "Close now" cannot land halfway
  through a ballot.
- The receipt code appears once, in the same response that records the ballot. It is never stored in
  the session, so the server keeps no link between a student and their receipt.
- The audit log records `ballot.cast` (who voted), never the choices.
- Vote counts appear only on the admin live tally and reports, and on the student results page
  after publishing.

### Security

- CSRF on every form; every admin route is guarded by `auth` + `can:admin`, plus a policy check
  inside each Livewire action.
- Logins are rate-limited to 5 attempts per minute per Student ID + IP. Deactivated accounts are
  refused, and temporary passwords must be changed at first login.
- Bcrypt passwords; sessions are encrypted, last 30 minutes, and the browser logs out after
  30 minutes with no input (admin pages poll, so the server session alone would never go idle).
- Uploads must be jpg/png/webp, max 2 MB. They are re-encoded (photos to a 400×400 WebP) and stored on
  the `public` disk.
- Security headers: `X-Frame-Options`, `nosniff`, `Referrer-Policy`, and HSTS in production.

## CSV import format

```
student_id,name,course,year_level,section,email
02000123456,Juan Dela Cruz,BSIT,1,BSIT101,juan@example.com
```

Courses: `BSIT, BSCS, BSHM, BSTM, BSBA`; year level `1`–`4`; email is optional.

- Student IDs that already exist are skipped and reported; they are never overwritten.
- After import, the admin can download a credentials sheet with the temporary passwords. The link
  expires after 30 minutes.
