# SchoolPulse

School management system for a Philippine public school: enrolment, class/section
management, DepEd grading (quarterly + final grades with transmutation), attendance
(with SF2 export), report cards, least-learned-competency tracking, and an ML-backed
early-warning analytics surface for teachers.

Built on **Laravel 12 / PHP 8.4**, **Livewire 3**, **Bootstrap 5**, MySQL, and a
small companion **Python** prediction service.

---

## Requirements

- PHP 8.2+ (project runs on 8.4)
- Composer 2
- MySQL 5.7+ / 8.x
- Node.js 18+ and pnpm/npm (Vite assets)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure the database in `.env`, then:

```bash
php artisan migrate --seed     # creates schema + local dev accounts
npm install && npm run build   # builds frontend assets
php artisan serve
```

### Background queue

Long-running work is queued instead of running inside page requests: report
exports (`.xlsx`/`.csv`, SF2 workbooks), absenteeism analytics payloads,
quarter-grade recalculation and the class-structure copy when a new school
year is created. The queue connection is `database` (see `.env`), so run a
worker next to the web server:

```bash
php artisan queue:work --tries=3
```

The export UI polls the status endpoint and downloads the generated artifact
when it is ready; generated files live under `storage/app/private/exports/`.
`php artisan schedule:run` (add it to cron) prunes export artifacts older than
a day via `exports:prune`.

### Local development accounts

Created by `DatabaseSeeder` (development only - never run it in production):

| Role     | Email                     | Password    |
|----------|---------------------------|-------------|
| Admin    | `admin@gmail.com`         | `tagurot`   |
| Teacher  | `tempinnovision@gmail.com`| `123`       |
| Guardian | `panetmo@gmail.com`       | `12345678`  |

### Password & credential handling

- Passwords are only ever stored as bcrypt hashes; no plaintext password is
  written to the database.
- Accounts created through the app (teachers, guardians) get a **unique
  random temporary password**, e-mailed once via the welcome mail. Their
  password column holds an unusable random value until they set a real
  password at the forced **change-password** screen on first login.
- Forgot-password and admin password resets issue a hashed temporary
  password with a 30-minute expiry; the plaintext only exists in the sent
  e-mail.
- Credential-bearing mailables (`WelcomeEmail`, `TemporaryPasswordMail`) are
  deliberately **not queued** - they are sent synchronously so plaintext
  never lands in a queue/jobs payload.
## Testing

The suite runs against a **dedicated test database** and never touches the
development database. Create it once:

```sql
CREATE DATABASE schoolpulse_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Connection settings for the suite live in `phpunit.xml`. Tests use
`RefreshDatabase` with per-test reference-data seeding (`tests/TestCase.php`),
so every test is self-contained and order-independent.

```bash
php artisan test              # full suite
php artisan test --filter=X   # one test or file
vendor/bin/pint --test        # code style check
vendor/bin/pint              # apply code style
```

## Architecture

```
app/
  Console/Commands/     Maintenance/backfill commands (dry-run aware where applicable)
  Exports/ Imports/     Excel import/export (maatwebsite/excel)
  Http/Controllers/     Admin / Teacher / Guardian / Auth controllers (thin)
  Http/Requests/        FormRequest validation objects
  Jobs/                 Queued work (report exports, analytics warming,
                        quarter grade recalculation, school-year duplication)
  Livewire/             Interactive guardian + admin screens
  Mail/                 Transactional mail
  Models/               Eloquent models (relations + domain predicates only)
  Policies/             Object-level authorization (class/section/student/assessment/attendance)
  Services/             Business logic: grading, attendance, enrollment, conflicts, reports
  Support/              Stateless helpers with a single source of truth:
                          Quarters        — quarter numbering/labels (all spellings)
                          GradeEvaluation — DepEd pass/fail threshold (75)
                          DateRange       — inclusive date-range overlap predicate
bootstrap/app.php       Middleware, routing, exception handling (Laravel 11+ style)
routes/                 web + role-scoped route files (admin, teacher, guardian, shared)
```

### Key conventions

- **Authorization** is enforced with policies for object-level access; route
  middleware enforces role access. A teacher may act on a class when they advise
  it or teach a scheduled subject in it.
- **Single source of truth**: quarter labels, pass/fail evaluation, and date
  overlap rules live in `App\Support` and are never re-implemented inline.
- **Business logic in services**, not controllers or models. Controllers handle
  request → validation → service → response.
- **Tests never depend on seeded development data.** Reference data (roles,
  admin, active school year) is seeded per test by the base `TestCase`.

### Known naming debt

`App\Models\Classes` is singular in concept but plural in name (Laravel's class
name). It is referenced ~180 times; renaming it is intentionally deferred.
`LLC`/`LLCItem` are acronym models with explicit `$table` names.

## Contributing

1. Branch from `main`.
2. Keep the suite green: `php artisan test` and `vendor/bin/pint --test`.
3. Add a regression test for every behavior change.
4. Never edit an already-applied migration; add a new one.

## License

MIT.
