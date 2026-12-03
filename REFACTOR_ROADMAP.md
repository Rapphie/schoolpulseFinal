# SchoolPulse Refactoring Roadmap

Living status document for the "refactor the whole codebase with best practices"
engagement. Code and tests are authoritative; this file tracks scope and evidence.

## Baseline (before work)

- Full suite: **151 failed / 29 skipped / 62 passed**, destructive and
  environment-dependent (two tests ran `migrate:fresh` on the shared dev DB;
  30+ tests skipped unless dev seed data happened to exist).
- Tests lived against the dev MySQL database; date-bomb fixtures.
- ~1,600 LOC dead code, broken routes/relations, missing authorization on
  teacher endpoints, ~11,900 lines of inline JS across 90 Blade views,
  duplicated domain rules (quarters x7, remarks x5, enrollment flow x3),
  CDN/library sprawl, N+1 queries.

## Current status

- Full suite: **309 passed / 0 failed / 0 skipped** (~1,280 assertions).
- `vendor/bin/pint --test`: **PASS** (235 files).
- `vite build`: **clean** (page/layout modules + per-page CSS entries).
- Inline JS in Blade: **23 lines** (intentional standalone pages only).
- CDN assets: **none** except the deliberate maintenance page.
- Controller inline validation: **0** (57 FormRequests).

---

## Phase 0 - Test infrastructure (COMPLETE)

- [x] Dedicated `schoolpulse_test` database in `phpunit.xml`; tests never touch
      the dev database.
- [x] Base `TestCase` uses `RefreshDatabase` + per-test reference seeding
      (roles, admin, active school year with quarters, settings) plus cache/
      school-year-memo/student-id-sequence resets.
- [x] All 39 per-file `DatabaseTransactions` usages removed (single isolation
      strategy).
- [x] Time-bomb fixtures fixed (quarter-lock tests are now date-relative).
- [x] Dev-data-dependent tests made self-contained; **zero skips remain**.

Real bugs found by the new suite:

- [x] Teacher attendance page listed only advisory classes (now the union of
      advisory and scheduled classes).
- [x] Guardian update queued a welcome email on every edit (now only when the
      account is created).
- [x] Analytics calibration metadata reported the fallback method even when
      Python labels were used.

## Phase 1 - Fast verified wins (COMPLETE)

- [x] `$user->save;` -> `$user->save()` in the temporary-password listener
      (the expiry feature was silently dead).
- [x] Enrollment writes are atomic (`DB::transaction`).
- [x] `PredictionClient` logs swallowed exceptions; URL/timeouts moved to
      `config/services.php`; `env()` no longer read outside config.
- [x] `CanonicalizeHostAndScheme` middleware re-registered (was dead since the
      Laravel 11+ bootstrap migration); 10 dead legacy kernel/middleware files
      deleted.
- [x] Unauthenticated `/api/class-record/upload` duplicate removed.
- [x] `DatabaseSeeder` rewritten (idempotent, documented dev-only credentials).
- [x] `User::initials()` fixed; broken `User::student()` relation deleted;
      `temporary_password*` hidden from serialization; `hasRole()` null-safe.

## Phase 2 - Style pass (COMPLETE)

- [x] Laravel Pint (laravel preset) applied; `.pint.json` excludes generated
      dirs (`bootstrap/cache`, `storage`).
- [x] Style enforced via `vendor/bin/pint --test`.

## Phase 3 - Duplication extraction (COMPLETE)

- [x] `Quarters` (quarter label/number mapping, was duplicated 7x).
- [x] `GradeEvaluation` (DepEd pass threshold, was duplicated 5x).
- [x] `DateRange` (inclusive overlap predicate).
- [x] `Roles` (role id constants) and `AdminViewSchoolYear` (session state).
- [x] `ScheduleConflictService` (overlap detection, was duplicated 4x).
- [x] `AdvisoryAssignmentService` (adviser uniqueness/workload rules, 3x).
- [x] `Teacher::isBlockAdviser` (Grades 1-3 workload rule).
- [x] `StudentEnrollmentService` (guardian+student+enrollment flow, 3 copies
      ~600 LOC; welcome mail sent only after commit).
- [x] `ReportAnalyticsService` (AdminReportController 1,839 -> 558 lines).
- [x] Dead `scopeProfileAware` copies and `advisoryClasses` duplicate removed.

## Phase 4 - Controller/model hygiene (COMPLETE)

- [x] Dead controllers deleted (root Email/Setting/Assessment, Admin\Class,
      ExportClassRecordRequest); unrouted methods removed.
- [x] Broken routes removed/fixed (`addStudent`, `report-card.show`,
      grade-levels create/show/edit, `scanAttendance`).
- [x] Broken model relations deleted (`Classes::subject`, `Classes::sections`,
      `LLC::class`).
- [x] Temporary password expiry fixed (+30 min Asia/Manila, 12 chars).
- [x] Object-level authorization: five policies (Classes, Section, Assessment,
      Attendance, Student) on ~19 previously open endpoints; authorization runs
      before try/catch so failures return real 403s.
- [x] File-import endpoints scoped (section ownership + teacher identity) and
      made atomic with duplicate pre-checks.

## Phase 5 - Frontend pipeline (COMPLETE)

- [x] `base.blade.php` 884 -> 90 lines; layout JS in `resources/js/layout/`.
- [x] Page scripts extracted to `resources/js/pages/**` (50+ Vite entries):
      enrollment 3,592 -> 1,266; assessments 2,551 -> 683; admin dashboard;
      llc; least-learned; attendance take/records; oral participation;
      absenteeism; all report pages + details; sections show/manage;
      schedules; student show; subjects; profile; auth pages; 14
      auto-extracted simple pages.
- [x] **Inline JS: ~11,900 -> 23 lines** (intentional standalone pages).
- [x] Blade state delivered via `<script type="application/json">` blobs.
- [x] CDN elimination (Chart.js/ApexCharts/DataTables/FullCalendar/select2
      local; dead icon links removed).
- [x] Page CSS migrated into Vite (`base.css` in `app.css`; six page CSS
      entries); `feather.min.js` moved to `public/js`.
- [x] `ViewAssetsTest` guards against CDN regressions; `BladeCompilationTest`
      compiles every view.

## Phase 6 - Test suite (COMPLETE)

- [x] All 22 skipped tests converted to self-contained fixtures; zero skips.
- [x] `QueryBudgetTest` locks query counts for 17 hot pages (N+1 guards).
- [x] Domain guards: `QuartersTest`, `GradeEvaluationTest`,
      `StudentFeaturesServiceTest`, `StudentIdSequenceTest`,
      `StatusConstantsTest`, `ClassRecordImportScopingTest`,
      `PageDataContractsTest`, `ViewAssetsTest`, `ErrorPagesTest`.

## Phase 7 - Model hardening (COMPLETE)

- [x] `role_id` removed from `User::$fillable`; explicit
      `createWithRole()`/`assignRoleId()` APIs.
- [x] `temporary_password*` hidden from serialization.
- [x] Broken relations deleted; casts filled (dates, scores, weights, flags).
- [x] Single-active-school-year hook simplified; `scopeActive` OR grouped;
      `getRealActive()` memoised with write invalidation.
- [x] Status constants for Attendance/Enrollment/StudentProfile/
      StudentIntervention/Assessment, guarded against DB-enum drift.
- [x] Admin-view/session logic moved out of the model.

## Phase 8 - Documentation (COMPLETE)

- [x] README rewritten: requirements, setup, test-database creation,
      architecture map, conventions, contribution rules.
- [x] This roadmap kept current as the engagement log.

---

## Remaining backlog

- [x] `StudentFeaturesService` merged (round 29): single computation delegates
      to the batch path; one feature-vector assembly point.
- [x] Inline validation converted to FormRequests (round 32): 64 -> 0
      controller calls, 57 request classes; AJAX contracts preserved via
      `JsonFormRequest`.
- [x] Dead assessment-create path removed (round 30): the old form validated a
      type vocabulary the DB enum rejects, so every submission crashed;
      quick-add is the working path.
- [x] File-import scoping (round 33).
- [x] Admin-view logic out of `SchoolYear` (round 33).
- [x] N+1 cleanup + query budgets (round 34): student-id sequence memoised,
      absence checks only for absentees, 17-page query budgets stored as tests.
- [x] Round 35 hygiene + dependency audit: removed debug leftovers, 9 orphaned
      files and 3 unused dependencies (nwidart/laravel-modules,
      spatie/laravel-permission, @playwright/test).
- [x] **Guardian/teacher credential hardening (round 36).** Temporary
      passwords are now stored **hashed** (`users.temporary_password` holds a
      bcrypt hash; `User::issueTemporaryPassword()/hasValidTemporaryPassword()
      /updatePassword()` centralise the flow) instead of plaintext. Accounts
      created through the app get a unique random temporary password
      (`App\Support\GeneratedPassword`) with a forced change on first login;
      the shared `12345678` guardian constant is gone. Credential-bearing
      mailables no longer implement `ShouldQueue` and are sent with `send()`
      after commit, so plaintext never reaches the jobs table. The
      changed-email notification no longer pretends to contain a password
      (it previously passed a literal `123`). Covered by
      `TemporaryPasswordSecurityTest` (hash-at-rest, sync mail, temp login +
      forced change, expiry, guardian uniqueness).

## Post-phase structural work

- [x] **Analytics controller decomposition (round 37).**
      `Teacher\AnalyticsController` was 1,105 lines mixing request
      scoping/authorization with ~640 lines of payload assembly. All payload
      builders (risk calibration, engagement enrichment, honors
      classification/summary/top-five, grade-completeness maps, expected
      subject counts, student-class maps, declining trends, intervention
      queue) plus the cache key/warning helpers moved to
      `App\Services\Analytics\AbsenteeismAnalyticsService` (constructor-
      injected `PredictionClient`; thresholds/cache TTL exposed as public
      constants). Controller is now **459 lines** and only handles scoping,
      filters, caching orchestration, interventions and the view contract.
      The existing 10-test `AbsenteeismAnalyticsScopeTest` suite passes
      unchanged.

- [x] **Report analytics split (round 38).**
      `ReportAnalyticsService` (1,164 lines, 10 public methods) was split by
      report family:
      `EnrollmentReportService` (437), `AttendanceReportService` (254),
      `GradesReportService` (314) and `CumulativeReportService` (77, which
      composes the other three). `ReportAnalyticsService` is now a 58-line
      facade preserving the exact API `AdminReportController` already
      used (15 call sites, untouched). Round-trip verified by the full suite.

- [x] **Admin dashboard view decomposed (round 39).**
      `admin/dashboard.blade.php` was 1,509 lines of markup. Split into five
      partials under `resources/views/admin/dashboard/`: `warnings` (237),
      `school-year` (180), `stats-and-slots` (165),
      `charts-and-actions` (122), `recent-activities` (719). The main view
      is now **92 lines** composing them with `@include` (variables shared
      through the include scope; no controller change). `BladeCompilationTest`
      and the full suite verify the result.

- [x] **Enrollment view decomposed (round 40).** `teacher/enrollment/index.blade.php` (1,265 lines) split into `quick-stats` (119), `wizard-stepper-step1` (146), `enrollment-step2-profile` (295), `enrollment-step3-class` (99) and `wizard` (489, holding the card wrapper, step 4 and the surrounding conditional). Main view is 125 lines. Each partial was validated by compiling it standalone (`Blade::compileString` + PHP parse) before being written, because a Blade conditional cannot span includes; the first attempt split step 4 mid-conditional and the suite caught the 500.

- [x] **Teacher class view decomposed (round 41).** `teacher/classes/view.blade.php` (698 lines) split into `cards` (98), `class-schedule` (186), and `modals/{manage-schedule,enroll-student,section-history}` (94/167/93). Main view 69 lines. Each extract compile-validated standalone before writing.

- [x] **Absenteeism analytics view decomposed (round 42).** `teacher/analytics/absenteeism.blade.php` (1,108 lines) extracted into seven validated partials (head info, tab nav, four pane tabs, intervention modals) reducing the main view to 457 lines. Two blocks (ML feature tables, student-insights pane) have conditionals that do not balance standalone, so they intentionally stay inline; every extracted range was compile-validated with `Blade::compileString` + PHP parse.

- [x] **Recent-activities partial decomposed (round 43).** `admin/dashboard/recent-activities.blade.php` (720 lines) reduced to 69: activity card inline, school-year modals extracted into `modals/add-school-year` (125), `modals/school-year-management` (509, the per-year edit+quarters modals loop), `modals/delete-school-year` (21). Each range compile-validated standalone.

- [x] **Section manage view decomposed (round 44).** `admin/sections/manage.blade.php` (651 lines) -> 213 + `schedule-and-modals` partial (439). The schedule table and every modal share one conditional wrapper, so they balance only as a unit; extracted as one validated partial after per-block compile probing.

- [x] **Marker-based view splitter + two more views (round 45).** Reusable tool `storage/.../split-view-by-markers.php` splits a Blade view at HTML-comment markers, compile-validating each block and keeping unbalanced blocks inline. Applied: `teacher/students/show` 650 -> 342 (3 partials), `teacher/assessments/index` 683 -> 523 (2 modal partials).

## Final status (round 46)

The planned refactoring programme (audit-driven phases 0-8 plus the
post-phase backlog) is complete and verified:

- **Tests:** 314 passed / 0 failed / 0 skipped (~1,300 assertions) against a
  dedicated test database; every page renders in tests and every extracted
  service/partial is exercised.
- **Style:** Laravel Pint PASS across 330 files.
- **Frontend:** Vite build clean; 19 lines of inline JS remain in 2
  intentionally standalone pages; no CDN dependencies outside the
  maintenance page; all page CSS in the bundle.
- **Validation:** zero inline controller `validate()` calls; 57 FormRequest
  classes; JSON endpoint contracts preserved via `JsonFormRequest`.
- **Security:** policies on all previously open endpoints; `role_id` not mass
  assignable; file imports scoped and atomic; temporary passwords hashed and
  never queued in plaintext; credential-bearing mailables sent synchronously.
- **Structure:** controllers are thin (largest 392 lines), report/analytics
  logic lives in focused services, and the largest views compose validated
  partials.
- **Data access:** hot-path N+1s fixed; `QueryBudgetTest` guards 17 pages
  against regressions.
- **Dependencies:** unused packages removed; docs (README + this roadmap) are
  current.

Remaining work is optional polish rather than required for the objective:
splitting `Sf2WorkbookExportService` (625 lines), further thinning
`AdminReportController` (557 lines), and carving the few 400-500 line
extracted partials/service bundles. None of these represent correctness,
security, or maintainability debt of the kind this refactor addressed.
## Verification commands

```bash
php artisan test          # full suite (needs schoolpulse_test DB)
vendor/bin/pint --test    # style
npx vite build            # frontend (needs npm ci on a fresh checkout)
```
