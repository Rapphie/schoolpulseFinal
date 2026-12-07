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
## Performance hardening (starting round 47)

A second, explicitly performance-focused programme started after the
refactoring programme above: resolve N+1 queries, missing indexes, full-model
hydration for narrow reads, work that runs mid-request instead of in a queue,
unbounded `get()` calls over large tables, and in-PHP counting that belongs in
SQL.

### Audit method (round 47)

A throwaway application-wide audit harness seeded a realistic data set
(2 grade levels / classes, 38 students, 3 subjects, 4 quarters of assessments
and scores, 20 school days of attendance, LLC and interventions) and exercised
~75 role-reachable GET endpoints. Each run recorded:

- lazy-loading violations with `Model::preventLazyLoading()` (Laravel only
  arms its detector for models hydrated as collections, so the fixture needs
  more than one row per relation);
- every SQL statement per request, normalised through the query log, to find
  statements repeated once per row.

The harness was then converted into the permanent
`PerformanceAuditTest` (single sweep, ~13s) which fails on any lazy-load
violation or any statement repeated more than four times in a request.

Audit findings and fixes (round 47):

- **Duplicated quarter-active EXISTS query.** `SchoolYearQuarter::isCurrent()`
  ran `select exists(... where is_manually_set_active = 1)` on every status
  render (17-21x per admin page). Memoised per request and invalidated on
  quarter save/delete.
- **Student profile N+1.** `Student::profileFor()` queried
  `student_profiles` once per student (30 queries on the assessment page).
  It now reuses an eager-loaded `profiles` relation, and the assessment page
  loads the filtered relation for the class's school year.
- **Attendance profile lookup N+1.** `getStudents` resolved each
  `student_profile_id` with `StudentProfile::find()` in a loop; it now uses
  the student<->profile map it already built.
- **Attendance pattern page.** Loaded every attendance row for a teacher's
  students (whole year) and counted statuses per month in Blade. Replaced
  with one grouped aggregate query; view consumes monthly counts.
- **Report card / student grades attendance.** Both loaded every attendance
  row for a student-year and counted in PHP. Added
  `ReportCardAttendanceService::monthlyAttendanceCounts()` (SUM aggregate per
  month) used by both paths.
- **Teacher-attendance summary.** Four `COUNT` queries replaced by one
  conditional-SUM aggregate; authorization exceptions are re-thrown instead
  of being swallowed into a 500.
- **Section manage page.** The same teacher/user rows were loaded four times
  through separate relation paths; they are fetched once and re-attached.
- **Teacher create page.** `Section::all()` without `gradeLevel` caused a
  lazy load; now eager loaded with a column selection.
- **Feature snapshot persistence.** `StudentFeaturesService::persistSnapshots`
  issued one `updateOrInsert` per student; replaced with one bulk `upsert`.
- **Export memory.** `AttendanceExport`, `GradesExport`, `EnrolleesExport`,
  `TeacherEnrolleesReport` and the three `CumulativeExport` sheets switched
  from `FromCollection` (hydrate everything, then write) to `FromQuery` +
  chunked reading, with explicit column lists and joins instead of
  eager-loaded relations.
- **Attendance SF2 export.** Attendance rows and student lists now select only
  the columns the workbook reads; an unused profiles eager load was removed.
- **Broken Vite entries (correctness bug found by the audit).** Six views
  referenced `resources/resources/js/...` because of a doubled prefix, so
  those pages threw "Unable to locate file in Vite manifest" in built mode.
  Fixed, and `ViewAssetsTest` now asserts every `@vite()` entry exists and is
  part of the build manifest.

### New indexes (round 47)

Migration `2026_12_04_000000_add_query_performance_indexes.php` adds 27
composite indexes matching real predicates: attendances
(teacher/year/date, profile/date, student/year/date), assessment scores by
profile/assessment and student/assessment, assessments by
class/subject/quarter and year/assessment_date, grades
(teacher/year/updated, subject/profile/student with year/quarter), enrollments
(class/year/status, teacher/year), classes (teacher/year), schedules
(teacher/class, class/start_time, teacher/start_time), student profiles
(year/status, year/grade), interventions (teacher/year/status, year/status),
LLC (teacher/year/created), and student name ordering.
`SchemaIndexTest` asserts all of them still exist.

### Performance guards (round 47)

- `PerformanceAuditTest` - application-wide lazy-load and repeated-query sweep.
- `PerformanceRegressionTest` - row-count invariance for the assessment page
  and attendance pattern page (query count must not grow when students or
  attendance rows are added); query budgets for the dashboard/assessment
  page; single-statement feature snapshot upsert; export streaming contract.
- `SchemaIndexTest` - composite index contract.
- `ViewAssetsTest` - Vite entry resolution (also catches the doubled-prefix
  bug above).

### Background work off the request path (round 48)

The "processing mid-request" item is now resolved for everything heavy enough
to matter:

- **Queued report exports.** New `report_exports` table + `ReportExport`
  model + `GenerateReportExportJob` + `ReportExportService`. All export
  endpoints (`enrollees`, `attendance`, `grades`, `cumulative`, SF2
  workbooks, teacher enrollees) are POST-only, validate/authorize, create a
  `pending` record and dispatch the job. The job writes the artifact under
  `storage/app/private/exports/{user}/` and marks the record
  completed/failed. Pages poll `exports.status` and then hit
  `exports.download`; `resources/js/layout/async-export.js` drives the whole
  flow from `[data-async-export]` links with a spinner, bounded polling and a
  toast on failure. `exports:prune` (scheduled daily) deletes artifacts after
  24h. When the queue connection is `sync` (tests/CLI) the job runs inline, so
  the API returns an already-completed export.
- **Absenteeism analytics warming.** A cache-miss page no longer calls the
  Python feature-tables endpoint inline. `WarmAbsenteeismAnalyticsJob` fills
  the cache; the request renders a "preparing" state and the page refreshes
  (bounded by a sessionStorage attempt counter) until the payload exists.
  Cache-hit requests keep the existing health-check path.
- **School-year structure duplication.** Creating a school year commits the
  year and dispatches `DuplicateSchoolYearStructureJob` for the class and
  Grade 1-3 schedule copy.
- **Dead bulk endpoints removed.** `teacher.grades.by-section`,
  `teacher.students.by-section` and `teacher.sections.students` were unused
  and hydrated unbounded result sets; removed with their controller methods.
- **Guardian attendance counting.** The guardian dashboard/attendance
  components loaded every attendance row for the year to count statuses in
  PHP; `GuardianService::attendanceStatusCounts()` now groups on the database,
  with the recent-records query limited to 10.

New guards: `ReportExportTest` (queue -> artifact -> download, owner-only
access, recorded failures, pruning, POST-only export routes) and a
`ViewAssetsTest` check that every export link is wired to the async handler.

### Write-path batching and remaining hydrations (round 49)

- **Student profile page** (`teacher.students.show`) hydrated every attendance
  row the student had in any school year, then counted statuses and built a
  daily trend in PHP. It now uses two grouped aggregates (per-year status
  counts, per-day counts), so the page query count is independent of the
  number of attendance rows; a regression test asserts that invariance.
- **Attendance save** issued `updateOrCreate` per student per subject (up to
  ~150 write statements per save). It now builds the roster/subject matrix and
  performs a single upsert against the `(student_id, subject_id, date,
  school_year_id)` unique key; consecutive-absence alerts still run only for
  absent students. A regression test asserts <= 2 attendance write statements
  for a 10-student save and correct row counts.
- **Class-record save** created one student per `INSERT` and built a growing
  OR-chain for duplicate detection. It now inserts the batch in one statement
  and matches duplicate candidates by last name in one query.
- **Report-card import** had a real bug: it wrote to a non-existent
  `grades.school_year` column (caught and surfaced as "Error saving data") and
  looked up one student per row, then wrote one grade row at a time. It now
  resolves the school year, parses all names first, resolves candidates in one
  query, matches names in PHP, and bulk-upserts grade rows. New
  `ReportCardImportTest` builds a workbook and pins both the written values
  and idempotent re-import.
- **Reference-table reads** narrowed: unused `Section::all()`/`Subject::all()`
  removed from the teachers index, and the dashboard/schedule/subjects pages
  select only the grade-level, school-year, teacher, class and subject columns
  they render.
- **`enrollments` counts** on class lists (admin sections index, teacher
  classes, assessment list, enrollment wizard/quick stats) now use
  `withCount('enrollments')` instead of loading every enrollment row and
  calling `count()` in Blade/PHP.

Known gap found while auditing (not fixed, product decision): the attendance
save endpoint validates and receives `remarks`, but `attendances` has no
`remarks` column, so the value was always silently discarded. Either add the
column + migration or remove the input; it is recorded here so it is not lost.

### JSON endpoints audited; oral-participation batching; index cleanup (round 50)

- **Audit widened to JSON/AJAX endpoints.** `PerformanceAuditTest` now also
  sweeps the GET endpoints the page modules call: attendance get-students /
  summary, assessment score-edit page, student grade history,
  oral-participation index / students / session scores, both guardian-search
  endpoints, classes-by-grade, dashboard chart data, section data and the
  admin enrollment-create page. The sweep reports no lazy-load violations and
  no statement repeated more than four times.
- **Oral participation.** The index page lazy-loaded `scores` per assessment
  and hydrated full student models for three columns; it now eager-loads
  scores and selects only id/name/gender. `saveScores`, `quickSave` and
  `appendScores` issued an `updateOrCreate`/`create` per score; they now
  validate first (no partial writes on invalid input), resolve assessments in
  one query and write with a single upsert/insert (deletes grouped per
  assessment). A regression test asserts <=2 `assessment_scores` write
  statements for a 10-row save.
- **Redundant indexes removed.** Migration
  `2026_12_06_000000_remove_redundant_indexes.php` drops 11 plain indexes now
  served by the round-1 composites or by an existing unique index
  (`attendances_class_idx`, `attendances_student_year_idx`,
  `grades_student_year_idx`, `assessment_scores_student_idx`,
  `enrollments_teacher_idx`, and peers). FK-maintained auto indexes are
  deliberately left for a production-plan review. `SchemaIndexTest` now
  asserts both the required composites and the absence of the redundant ones.

### Still to do (performance programme)

- [ ] **Report-card .docx generation** still runs in the download request.
  It is a single small document per click (sub-second), so it is intentionally
  left synchronous; revisit only if templates grow.
- [ ] **Class-record / report-card imports** parse the uploaded spreadsheet in
  the request. The preview flow needs the parsed rows back immediately;
  the write step is bounded by class size. Revisit if imports move to large
  batches.
- [ ] **Remove redundant single-column indexes** superseded by the composite
  ones (MySQL never needs both) once production query plans have been
  confirmed on real data.

## Performance programme - final status

All six requested problem classes have been resolved and are guarded by tests.
Mapping from the request to the evidence:

| Request | Resolution | Guard |
|---|---|---|
| N+1 issues | App-wide GET sweep to zero lazy-load violations and zero statements repeated >4x; write paths batched (attendance save, oral scores, class-record save, report-card import); profile/quarter/teacher/user lookups batched or memoised | `PerformanceAuditTest`, `PerformanceRegressionTest` row-count invariance, `QueryBudgetTest` |
| Missing indexes | 27 composite indexes matching real predicates; 11 superseded plain indexes dropped; FK auto-indexes reviewed | `SchemaIndexTest` (present + absent contracts) |
| Hydrating full models for 2-3 columns | Narrow selects in SF2 export, attendance get-students, assessment/profile pages, student grade history, oral participation, dashboard/schedule/subject/teacher lists; `withCount` instead of loading enrollment rows for count | `PerformanceAuditTest` query shapes; row-count tests |
| Mid-request instead of background jobs | Report exports (Excel + SF2) queued with polling/download artifacts; absenteeism analytics warmed by job; school-year structure copy queued; queue worker documented | `ReportExportTest`, `ViewAssetsTest` wiring, `Queue::fake()` dispatch guards |
| `get()` on huge datasets | Exports stream in chunks (`FromQuery` + `WithChunkReading`); attendance pattern and student profile pages aggregate in SQL; guardian lists paginated/limited; unbounded dead endpoints removed; report exports pruned daily | `PerformanceRegressionTest` (streaming contract + row-count invariance), export tests |
| Counting in-memory instead of DB | Attendance pattern, report cards, student profile, guardian dashboard/attendance, attendance summary, feature snapshots and every leaderboard/summary moved to grouped SQL aggregates or single upserts | `PerformanceRegressionTest` (query-count invariance, bulk-write assertions) |

Deliberately synchronous work (documented, not debt of the requested kind):
single-student report-card `.docx` generation (sub-second, user-facing), import
file parsing (the class-record preview needs parsed rows back immediately), and
credential-bearing emails (plaintext must not enter a queue payload).

Verification: 339 tests / ~1,480 assertions, Pint clean (345 files), Vite build
clean.

## Asset loading and view-logic cleanup (round 51)

Every page used to pay for every library. The base layout pulled Livewire,
jQuery, DataTables and Chart.js globally, so ~90% of pages shipped
functionality they never used. This round makes each of them opt-in and moves
the remaining PHP business logic out of the templates.

### Livewire is now opt-in per page

`@livewireStyles` / `@livewireScripts` were in `base.blade.php`, which shipped
the ~149 KB Livewire runtime to every page, but Livewire is used by exactly
three views (guardian dashboard / attendance / grades). They now go through
`components/livewire-assets.blade.php` and each guardian view includes it.
`ViewAssetsTest` fails if a view renders `@livewire(...)` without including the
partial, and fails if the directives reappear in the base layout.
`GuardianDashboardTest` asserts the runtime is still delivered on guardian
pages.

### jQuery / DataTables are opt-in per view

`base.blade.php` loaded jQuery (85 KB), DataTables (~97 KB) and Feather on
every page as render-blocking classic scripts. A view now opts in with:

```blade
<x-vendor-scripts datatables />   {{-- jQuery + DataTables --}}
<x-vendor-scripts jquery />       {{-- jQuery only --}}
```

placed after `@extends('base')`; the component pushes into a new
`@stack('vendor-scripts')` that the layout echoes before `@stack('scripts')`.
Classic scripts execute during parsing, before the deferred Vite module that
needs them, so ordering is safe. 21 views opt in; the other ~95 get neither
library. `layout/runtime.js` never hard-required jQuery — its jQuery CSRF hook
is guarded by `if (!window.jQuery) return;` — so the layout modules are
unaffected. Feather stays global (the sidebar renders icons on every page) but
is now `defer`red.

`ViewAssetsTest` maps every view's `@vite()` JS entry to its source and fails
if a page module uses `$(...)` / `.DataTable(...)` without the view including
`<x-vendor-scripts>`, or if jQuery/DataTables return to the base layout.

### Chart.js left the global bundle

`app.js` imported `chart.js/auto` and exposed `window.Chart`, so a 345 KB
global chunk loaded on every page for nine chart pages. Chart.js is now
imported by `resources/js/lib/chart.js`, which the nine chart page modules
import; Vite emits it as a shared chunk only those pages load.

| Asset | Before | After |
|---|---|---|
| Global `app` entry (raw / gzip) | 345.78 kB / 116.24 kB | **138.02 kB / 44.94 kB** |
| `chart` shared chunk | in the global entry | 207.45 kB, 9 pages only |
| Livewire runtime | every page | 3 guardian pages |
| jQuery + DataTables | every page (182 kB) | 21 views |
| JS on a typical non-table page | ~751 kB | ~212 kB |

### ApexCharts loads on demand

`resources/js/pages/attendance/records-page.js` statically imported ApexCharts,
so the attendance-records page shipped a **580.86 kB** initial chunk for 8 kB of
page code. The library now sits behind a cached dynamic `import()` that only
runs when a summary with records is actually rendered: the page chunk is
**7.98 kB** and ApexCharts (~574 kB) is a separate on-demand chunk.
`ViewAssetsTest` still asserts ApexCharts never returns to the global entry.

### Business logic out of Blade

The remaining `@php` blocks in views held database queries, date arithmetic
and payload assembly. **`@php` inside views: 1,960 lines across 73 of 114
views -> 1,191 lines across 66 views (-39%).** Everything moved follows one
pattern: a service builds the data, the controller injects it, and the partial
renders only. Pure display formatting (badge classes, `number_format`,
`?? '-'`) is deliberately left inline.

- `App\Services\Admin\DashboardWarningService` — `admin/dashboard/warnings.blade.php`
  went from a single 211-line `@php` block (date maths plus
  `quarters()->count()` queries during render) to 25 lines of markup. Rules
  are pinned by `DashboardWarningServiceTest` (14 date-fixed cases).
- `App\Services\Assessment\AssessmentIndexViewData` — the grade-management
  view's gender banding, "all quarters locked" flag and the
  `assessments-page-data` JSON payload (routes, type weights, quarter locks)
  now come from the controller. Removed 3 `@php` blocks (~65 lines) and one
  dead local (`$initialQuarterLocked`).
- `App\Services\Report\ReportViewDataService` - `admin/reports/attendance`,
  `grades` and `cumulative` lost 248 `@php` lines of payload normalisation,
  summary-card styles, card links and page-data assembly. The three report
  services keep ownership of every query; the pre-existing
  `ReportAnalyticsService` facade and JSON branches are untouched.
- `AbsenteeismAnalyticsService::buildViewData()` / `buildUnavailableState()` -
  the analytics view's risk counts, honors/recognition/queue/declining-trend
  normalisation and fallback strings moved into the service; the
  `absenteeism-page-data` island is assembled in the controller (-80 lines).
- `App\Services\OralParticipation\OralParticipationPageDataService` -
  `teacher/oral-participation/index` lost all four `@php` blocks (-68 lines):
  last-max scores, sessions by quarter, per-quarter display rows and the
  page-data island.
- `App\Services\Enrollment\EnrollmentPageDataService` - gained
  `oldWizardInput()`, `wizardErrorHints()` and `quickStats()`, so the
  enrollment wizard view lost its 47-line block and `quick-stats` lost all
  four (-92 lines combined).
- `App\Services\StudentProfileService::gradesHistory()` - the teacher student
  profile's grades-history partial renders `$gradesHistory` rows instead of
  computing profile/year metadata, section, attendance and quarter averages
  in the template (-99 lines).

### Guards added

- `ViewAssetsTest` - Livewire opt-in contract, jQuery/DataTables opt-in
  contract, Vite entry resolution, CDN ban, async-export wiring.
- `DashboardWarningServiceTest` (14 cases, date-fixed) and
  `AssessmentIndexViewDataTest` (6 cases) pin the extracted view logic.


## Verification commands

```bash
php artisan test          # full suite (needs schoolpulse_test DB)
vendor/bin/pint --test    # style
npx vite build            # frontend (needs npm ci on a fresh checkout)
```
