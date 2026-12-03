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

- Full suite: **288 passed / 0 failed / 0 skipped** (~1,200 assertions).
- `vendor/bin/pint --test`: **PASS** (177 files).
- `vite build`: **clean** (56 entries: 50 JS page/layout entries + 6 page CSS).
- Inline JS in Blade: **23 lines** (all intentional standalone pages).
- CDN assets: **none** except the maintenance page (deliberate).

---

## Phase 0 - Test infrastructure (COMPLETE)

- [x] Dedicated `schoolpulse_test` database in `phpunit.xml`; tests never touch
      the dev database.
- [x] Base `TestCase` uses `RefreshDatabase` + per-test reference seeding
      (roles, admin, active school year with quarters, settings) and cache/
      school-year memo resets.
- [x] All 39 per-file `DatabaseTransactions` usages removed (single isolation
      strategy).
- [x] Time-bomb fixtures fixed (quarter-lock tests are now date-relative).
- [x] Dev-data-dependent tests made self-contained; **zero skips remain**.

Real bugs found by the new suite:

- [x] Teacher attendance page listed only advisory classes (now advisory OR
      scheduled).
- [x] Guardian update queued a welcome email on every edit, rolling back when
      the email was cleared (now only on account creation).
- [x] Analytics calibration metadata reported the fallback method even when
      Python labels were used.

## Phase 1 - Fast verified wins (COMPLETE)

- [x] `$user->save;` -> `$user->save()` in the temporary-password listener
      (security feature was silently dead).
- [x] Enrollment service writes are atomic (`DB::transaction`).
- [x] `PredictionClient` logs swallowed exceptions; URL/timeouts moved to
      `config/services.php`.
- [x] `features:generate` no longer reads `env()` at runtime.
- [x] `CanonicalizeHostAndScheme` middleware re-registered (was dead since the
      Laravel 11+ bootstrap migration); 10 dead legacy kernel/middleware files
      deleted.
- [x] Unauthenticated `/api/class-record/upload` duplicate removed.
- [x] `DatabaseSeeder` rewritten (idempotent, no dead blocks, documented
      dev-only credentials).
- [x] `User::initials()` fixed; broken `User::student()` relation deleted;
      `temporary_password*` hidden from serialization; `hasRole()` null-safe.

## Phase 2 - Style pass (COMPLETE)

- [x] Laravel Pint (laravel preset) applied across the project; `.pint.json`
      excludes generated dirs (`bootstrap/cache`, `storage`).
- [x] Style is enforced in CI-like checks (`vendor/bin/pint --test`).

## Phase 3 - Duplication extraction (COMPLETE)

Single sources of truth added under `App\Support` / `App\Services`:

- [x] `Quarters` - quarter labels/numbers/spellings (was duplicated 7x; the two
      importers had already drifted apart).
- [x] `GradeEvaluation` - DepEd pass/fail threshold (was duplicated 5x).
- [x] `DateRange` - inclusive range-overlap predicate (findOverlapping twins).
- [x] `Roles` - role id constants (1/2/3 convention centralised).
- [x] `ScheduleConflictService` - overlap detection (was duplicated 4x).
- [x] `AdvisoryAssignmentService` - adviser uniqueness/workload rules (3x).
- [x] `Teacher::isBlockAdviser` - Grades 1-3 workload rule (2x).
- [x] `StudentEnrollmentService` - guardian+student+enrollment flow (3 copies,
      ~600 LOC); welcome mail sent only after commit.
- [x] `ReportAnalyticsService` - admin report builders (AdminReportController
      1,839 -> 558 lines).
- [x] Dead `scopeProfileAware` (3 copies) and `Teacher::advisoryClasses`
      duplicate removed.

## Phase 4 - Controller/model hygiene (COMPLETE except noted)

Dead code and broken routes:

- [x] Dead controllers deleted (root Email/Setting/Assessment, Admin\Class,
      unused ExportClassRecordRequest); unrouted dead methods removed
      (EnrollmentController 1,109 -> 745, etc.).
- [x] Broken routes fixed/removed (`addStudent`, `report-card.show`,
      grade-levels create/show/edit, `scanAttendance` with nonexistent columns).
- [x] Broken model relations deleted (`Classes::subject`, `Classes::sections`,
      `LLC::class`).
- [x] Temporary password expiry fixed: +30 minutes in `Asia/Manila` (was
      `now()` = expired on arrival), 12-char passwords.

Authorization (object-level):

- [x] Five policies (Classes, Section, Assessment, Attendance, Student)
      applied to ~19 previously-open endpoints; authorization runs before
      try/catch so failures return real 403s.

Still open:

- [ ] Class/ownership scoping for file-import endpoints (class comes from
      parsed spreadsheet headers).
- [ ] Convert remaining inline `$request->validate(...)` calls to FormRequests
      and standardize `authorize()` on `hasRole()`.
- [ ] Remaining N+1s (grade-sheet profile loops, per-row `checkAbsences`,
      per-subject schedule lookups).
- [ ] Admin subject assignment service cleanup (assign/unassign flow).

## Phase 5 - Frontend pipeline (COMPLETE)

- [x] `base.blade.php` 884 -> 90 lines; layout JS in
      `resources/js/layout/{clock,sidebar,runtime,modal-state,
      oral-participation-selector}.js`.
- [x] Page scripts extracted to `resources/js/pages/**` (50 Vite entries):
      enrollment (3,592 -> 1,266), assessments (2,551 -> 683), admin dashboard,
      llc (868 -> 244), least-learned, attendance take/records,
      oral-participation, absenteeism, all report pages + details, sections
      show/manage, schedules index/create/edit, student show, subjects,
      profile, auth pages, and 14 auto-extracted simple pages.
- [x] **Inline JS: ~11,900 -> 23 lines** (503 maintenance page 18, print
      template 4, error page 1 - all intentional).
- [x] Blade data delivered via `<script type="application/json">` blobs;
      no Blade expressions remain in JS modules.
- [x] CDN elimination: Chart.js bundled; DataTables unified on local 2.3.6
      (3 CDN copies + a duplicate local copy removed); ApexCharts bundled as a
      page-specific chunk; FullCalendar unified on local 5.11.3; select2
      vendored; dead bootstrap-icons/font links removed.
- [x] Page CSS migrated into Vite: `base.css` folded into `app.css`; 6 page
      CSS entries; `feather.min.js` moved to `public/js`.
- [x] `ViewAssetsTest` guards against reintroducing CDNs and keeps ApexCharts
      out of the global bundle.

## Phase 6 - Test suite (COMPLETE)

- [x] All 22 skipped tests converted to self-contained fixtures; zero skips.
- [x] `BladeCompilationTest` compiles every Blade view (`view:cache`) so
      directive-parse errors can never ship silently.

## Phase 7 - Model hardening (mostly COMPLETE)

- [x] `role_id` removed from `User::$fillable` (privilege-escalation vector);
      explicit `createWithRole()` / `assignRoleId()` APIs.
- [x] `temporary_password*` hidden from serialization.
- [x] Broken relations deleted; casts filled (Assessment date, scores,
      Subject active flag, Teacher birthdate, Student distance, LLC ints,
      weights).
- [x] Single-active-school-year hook simplified; `scopeActive` OR grouped;
      `getRealActive()` memoised with write invalidation (N+1 removed).
- [x] Teacher status vocabulary constants.

Still open:

- [ ] Status constants/enums for Attendance / Enrollment / StudentProfile
      (9 statuses) and Assessment type.
- [ ] Move admin-view/session logic out of the `SchoolYear` model.
      shared documented dev default) and plaintext passwords on queued
      mailables.

## Phase 8 - Documentation (COMPLETE)

- [x] Real README: requirements, setup, test-database creation, architecture
      map, conventions (policies, services-not-controllers, tests independent
      of seeded data), naming debt, contribution rules.

---

## Remaining backlog (post-phases)

- [x] **`StudentFeaturesService` merged (round 29).** Single-student
      computation delegates to the batch path, so there is one aggregate
      implementation; `buildFeatureVector()` is the single 12-float model
      contract assembly point; dead `avgScoreBetween()` PHP averaging
      removed. `StudentFeaturesServiceTest` covers single==batch, values,
      column order, and snapshot persistence.
- [x] **Status constants (round 29).** `Attendance`, `Enrollment`,
      `StudentProfile`, `StudentIntervention` expose `STATUS_*` constants +
      `STATUSES`; validation rules/defaults/scopes reference them;
      `StatusConstantsTest` diffs the lists against the live DB enums.
- [x] **Inline validation converted to FormRequests ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â COMPLETE (round 32).**
      All 64 `$request->validate()` calls in controllers are gone
      (57 FormRequest classes under `app/Http/Requests/{Admin,Teacher,Auth}`),
      with zero remaining controller-level inline validation; the only
      `validate()` left is Livewire's idiomatic `$this->validate()`.
      Contract-sensitive AJAX endpoints use two bases:
      `Teacher\JsonFormRequest` (preserves `{success, message, errors}` 422
      payloads) and plain FormRequests for redirect flows.
      Notable extractions: auth login/forgot/change-password, profile
      update/password, school-year CRUD + activation, quarter CRUD, subject
      CRUD, student profiles (teacher + admin), analytics flag/mend,
      attendance take/save/update, teacher schedules, file uploads.
- [x] **Dead assessment-create path removed (round 30).** The routed
      `teacher.assessments.create` form validated a legacy type vocabulary
      (`quiz`, `exam`, ...) that the `assessments.type` enum rejects, so any
      submission crashed ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â while the index page's quick-add modal is the
      working path. Removed the route, `create()`/`store()` methods, the
      orphaned view, and the coverage-test entry. `Assessment::TYPES`
      constants added and guarded by `StatusConstantsTest`.
- [x] **File-import endpoint scoping (round 33).** SaveClassRecordRequest+UploadClassRecordRequest validate the import payload (structure, LRN limits, 4 MB cap). saveClassRecord now authorizes the target section (admin, or teacher with an advisory/scheduled class there), rejects duplicate names *before* inserting anything (409, atomic Ã¢â‚¬â€ the old flow left partial imports), and creates students in a transaction. The admin section page now sends section_id. Report-card import now rejects grades whose parsed teacher is not the logged-in teacher. Tests: ClassRecordImportScopingTest (own/foreign section, duplicate-before-insert, malformed payload). Also removed two legacy students fields (section_id, 	eacher_id) that mass assignment silently dropped.
- [x] **Admin-view logic out of `SchoolYear` (round 33).** App\\Support\\AdminViewSchoolYear owns the session/Auth override; the model keeps only a deprecated const alias. Controllers updated.
- [x] **N+1 cleanup + query budgets (round 34).** Student::generateStudentId()
      resolved the active school year *and* the max sequence on every call â€”
      both now memoised (one query per bulk operation; sequence reset in the
      test base). Bulk class-record imports no longer re-query per student.
      Attendance saving now runs the two-query consecutive-absence check only
      for students marked *absent* (previously every student on every save).
      QueryBudgetTest locks the query counts of 17 pages (admin section/
      dashboard/reports/teachers, teacher class/dashboard/grades/attendance/
      analytics/students) so future N+1 regressions fail the suite.
- [ ] Guardian password policy (deliberate user-visible change): per-account
      generated credentials and no plaintext passwords on queued mailables.
- [ ] Optional: migrate vendor CSS (Font Awesome/DataTables/FullCalendar)
      into the bundle (kept static for webfont path simplicity).

## Verification commands

```bash
php artisan test          # full suite (needs schoolpulse_test DB)
vendor/bin/pint --test    # style
npx vite build            # frontend (needs npm ci on a fresh checkout)
```
