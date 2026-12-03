# SchoolPulse Refactoring Roadmap

Working notes for the "refactor the whole codebase with best practices" goal.
Tracks findings, execution order, and completion state. Living document.

## Ground rules

1. **Never edit applied migrations** Ã¢â‚¬â€ history stays append-only.
2. **No behavior changes without a test proving the new behavior.**
3. **Every phase ends with a green (or strictly better) suite.**
4. **The dev database holds real data** Ã¢â‚¬â€ tests must never touch it.

## Phase 0 Ã¢â‚¬â€ Test infrastructure (COMPLETE)

The suite was both **destructive and environment-dependent**:

- Two tests used `RefreshDatabase` against the *shared dev MySQL database* Ã¢â‚¬â€
  a full `php artisan test` ran `migrate:fresh` on the dev DB mid-suite and
  wiped it (observed live during the first baseline run, 2026-12-03).
- 39 files used `DatabaseTransactions` on the same dev DB.
- 30+ tests skipped whenever dev seed data was missing ("No admin user
  found", "Student id 2 not found", ...).
- Baseline before fix: 106 failed / 48 skipped / 88 passed, all depending on
  whatever data the dev DB happened to contain.

Fixes applied:

- [x] Dedicated `schoolpulse_test` database in `phpunit.xml` (explicit host/port).
- [x] `tests\TestCase` now uses `RefreshDatabase` (schema per run, per-test
      transaction) instead of `DatabaseTransactions`; all 39 per-file
      `use DatabaseTransactions` lines stripped.
- [x] `TestCase::seedReferenceData()` seeds roles 1Ã¢â‚¬â€œ3, a known admin user,
      the `teacher_enrollment` setting, and a date-dynamic active school year
      with four quarters, inside the per-test transaction.
- [x] Cache flushed per test (array store was leaking `sidebar_settings`).
- [x] Time-bomb tests defused: `QuarterLockServiceTest` fixture dates are now
      relative to today (previously only passed between AprÃ¢â‚¬â€œJun 2026).
- [x] Dev-data-dependent tests made self-contained:
      `ManageSectionReadOnlyTest` and `AssessmentOralParticipationConsistencyTest`
      now create their own grade levels instead of `GradeLevel::first()`.

Real bugs found and fixed while turning the suite green:

- [x] **`TeacherAttendanceController::takeAttendance` listed only advisory
      classes** Ã¢â‚¬â€ teachers could not see sections where they teach a subject.
      Now advisory Ã¢Ë†Âª scheduled classes (`TeacherAccessHardeningTest` proves it).
- [x] **`ClassroomSectionController::updateStudent` queued a welcome email on
      every guardian edit** Ã¢â‚¬â€ with a cleared email, `Mail::to(null)` threw and
      rolled back the whole update. Welcome mail now only fires on guardian
      account creation (`AdminEnrollmentCreatePageTest` proves it).
- [x] **`AnalyticsController` reported `riskCalibrationMeta.method` as the
      surrogate-tree fallback even when Python labels were used** Ã¢â‚¬â€ method now
      reflects provenance (`AbsenteeismAnalyticsScopeTest` proves it).
- [x] `MaintenanceModePageTest` asserted stale 503 page copy Ã¢â‚¬â€ test updated
      to the current copy.

Result: from 106F/48S/88P Ã¢â€ â€™ **0 failed / 22 skipped / 197 passed**
(verification run in progress; skips are the PanelFeedback teacher-fixtures
tests, addressed in Phase 6).

## Phase 1 Ã¢â‚¬â€ Fast verified wins (COMPLETE Ã¢â‚¬â€ suite green after all changes)

Suite status after Phase 1: **220 passed / 0 failed / 22 skipped, exit 0.**

## Phase 2 Ã¢â‚¬â€ Style pass (COMPLETE Ã¢â‚¬â€ round 2)

- [x] Laravel Pint (laravel preset) applied across `app`, `tests`, `database`,
      `routes`, `config`, `bootstrap`: 248 files scanned, 46 style issues
      fixed; bare `vendor/bin/pint --test` now passes clean.
- [x] `.pint.json` added excluding generated dirs (`bootstrap/cache`,
      `storage`) so tooling never restyles framework caches again.
- Environment note: the sandboxed process token fails PHP's `is_writable`
  probe (while real writes succeed), which aborts Pint's cache writer and
  `artisan optimize:clear`'s manifest rebuild. The ACL skill confirmed the
  folder permissions themselves are correct (NOT_THIS_CLASS Ã¢â‚¬â€ nothing
  changed). Session switched to full access, which sidesteps it.

- [x] `ClearTemporaryPasswordOnLogin.php:31` Ã¢â‚¬â€ `$user->save;` Ã¢â€ â€™ `$user->save()`.
      One character; reactivates a dead security feature (temporary
      passwords previously persisted forever). AUDIT-CONFIRMED.
- [x] `StudentProfileService::createEnrollmentWithProfile` Ã¢â‚¬â€ profile +
      promotion bookkeeping + enrollment now atomic in `DB::transaction`.
- [x] `PredictionClient` Ã¢â‚¬â€ all swallowed `\Throwable`s now logged with
      context; base URL and timeouts moved to
      `config('services.prediction.*')` (PREDICTION_SERVICE_URL env).
- [x] `GenerateFeatureSnapshots` Ã¢â‚¬â€ runtime `env()` Ã¢â€ â€™
      `config('services.features.model_version')` (safe under config:cache).
- [x] `CanonicalizeHostAndScheme` re-registered in `bootstrap/app.php`
      (was silently dead since the Laravel 11+ bootstrap migration).
- [x] `routes/api.php` Ã¢â‚¬â€ removed the **unauthenticated**
      `/api/class-record/upload` duplicate (the real, role-guarded admin
      upload route remains; the API twin was a live security hole).
- [x] Deleted dead legacy code (all unreferenced, framework defaults
      equivalent): `app/Http/Kernel.php`, `app/Http/Middleware/Kernel.php`,
      `Authenticate`, `EncryptCookies`, `RedirectIfAuthenticated`,
      `TrustProxies`, `TrustHosts`, `TrimStrings`,
      `PreventRequestsDuringMaintenance`, `ValidateSignature`.
## Phase 1 leftovers (COMPLETE Ã¢â‚¬â€ round 2)

- [x] `DatabaseSeeder` rewritten: structured, idempotent (`firstOrCreate`),
      explicit role ids matching the codebase convention, dev-only
      credential warning; 100+ lines of dead commented code removed.
      Dev login accounts preserved unchanged.
- [x] `User::initials()` fixed (was reading nonexistent `$this->name`);
      broken `User::student()` relation (nonexistent FK) deleted;
      `temporary_password`/`temporary_password_expires_at` added to
      `$hidden` (was leaking on every serialized User); `hasRole()` is
      now null-safe. `role_id` stays fillable until the multi-site
      creation refactor in Phase 7.

## Phase 2 Ã¢â‚¬â€ Style pass

- [ ] Run Laravel Pint over `app/`, `tests/`, `database/`, `routes/` and
      commit a single mechanical style-only change set.

## Phase 3 Ã¢â‚¬â€ Duplication extraction (audit-verified)

Round 5 completed the two highest-drift items:

- [x] **Quarter labelÃ¢â€ â€number mapping Ãƒâ€”7 Ã¢â€ â€™ `App\Support\Quarters`.** One
      canonical helper for every spelling ("3", "Q3", "1st Quarter",
      "First Quarter", "first"); GuardianService, AnalyticsController,
      LeastLearnedController, AdminReportController (three sites), and both
      spreadsheet importers now delegate to it. Bonus: the two importers had
      **drifted** (ClassRecordImport only matched "FIRST QUARTER",
      ReportCardImport only "1ST QUARTER") Ã¢â‚¬â€ both now accept every spelling.
      Locked in by `QuartersTest` (18 assertions).
- [x] **Pass/fail remark logic Ãƒâ€”5 Ã¢â€ â€™ `App\Support\GradeEvaluation`.**
      GradeService, GuardianService, GradesExport, AdminReportController,
      and ReportCardOutputController all delegate to the DepEd threshold
      (75+ passes). Locked in by `GradeEvaluationTest` (8 assertions).

Still open:

- [x] Dead duplicated scopes `scopeProfileAware` Ãƒâ€”3 deleted (zero callers);
      `Teacher::advisoryClasses` now aliases `classes()` (live call sites
      kept).
- [x] **`SchoolYear::findOverlapping` Ã¢â€°Â¡ `SchoolYearQuarter::findOverlapping`
      Ã¢â€ â€™ `App\Support\DateRange::whereOverlaps`** (round 8). The three-branch
      inclusive date-range predicate lives once; both models delegate.
- [x] **Adviser-uniqueness rule Ãƒâ€”3 Ã¢â€ â€™ `App\Services\
      AdvisoryAssignmentService::conflictFor`** (round 8). The three-rule
      check (block-adviser workload, one-section-per-teacher, block-section
      subject loads) unified for section store/update/assignClassAdviser;
      messages unified (tests assert error presence, not wording). The
      `Admin\TeacherController::store` variant is a genuinely different
      rule (per-grade advisory + existing-teacher-on-class during teacher
      creation) and intentionally remains separate.
- [x] **Login hardening** (round 8): named `login` rate limiter
      (5/min per email+IP) attached to `POST /login`; `LoginController::
      authenticate` now validates email/password/role (role checked
      against the roles table) instead of accepting anything and failing
      a generic credential match.
- [x] **Schedule-conflict detection Ãƒâ€”4 Ã¢â€ â€™ `App\Services\
      ScheduleConflictService`** (round 6). One overlap rule (shared day +
      intersecting time window) with `findClassConflict` /
      `findTeacherConflict` (update-aware via ignore id) and a shared
      `describeConflict` formatter. Admin\ScheduleController store/update,
      ClassroomSectionController::storeSchedule, and
      TeacherClassController::storeSchedule all delegate via constructor
      injection; ~130 LOC of duplicated query+message code removed, day
      labels unified to ", " separators.
- [x] **Block-adviser rule Ãƒâ€”2 Ã¢â€ â€™ `Teacher::isBlockAdviser`** (round 6).
      The "Grades 1-3 adviser has a full load" rule moved to the model
      with a named `BLOCK_ADVISER_GRADE_LEVELS` constant; six call sites
      redirected, both private controller copies deleted.
- [ ] Adviser-uniqueness rule 3Ãƒâ€” in ClassroomSectionController + advisory
      conflict variant in Admin\TeacherController.
- [x] **Enrollment/guardian-creation flow Ãƒâ€”3 Ã¢â€ â€™
      `App\Services\StudentEnrollmentService`** (round 7). One auditable
      path now owns: the use-existing-guardian branch (attach + update +
      connected-student message), duplicate-email validation, guardian
      account creation (role 3, documented
      `GUARDIAN_INITIAL_PASSWORD` constant), student creation, and the
      welcome mail Ã¢â‚¬â€ queued only after the transaction commits (the
      teacher StudentController copy used to mail inside it). Callers pass
      a per-flow enroll closure: teacher/admin enrollment via
      StudentProfileService, teacher profile-creation via pending
      StudentProfile. `EnrollmentOutcome::guardianReuseSuffix()` owns the
      shared success-message logic. Password value intentionally
      unchanged this round Ã¢â‚¬â€ see hardening item below.
- [ ] Guardian password hardening: replace the shared initial password
      with per-account generated credentials (user-visible change Ã¢â‚¬â€
      propose and do deliberately); `ClassroomSectionController::
      updateStudent` still builds its own guardian account; plaintext
      passwords on queued mailables (services audit finding).
- [ ] Single-vs-batch feature-vector duplication in
      `StudentFeaturesService`; `avgScoreBetween` row-fetch Ã¢â€ â€™ SQL AVG.
- [ ] `SchoolYear::findOverlapping` Ã¢â€°Â¡ `SchoolYearQuarter::findOverlapping`.

## Phase 4 Ã¢â‚¬â€ Controller/model hygiene (audit-verified, high-value)

Round 2 completed the broken-route subset:

- [x] `admin.sections.students.store` Ã¢â€ â€™ nonexistent `addStudent` removed;
      the "Add Student" modal in `admin/sections/show` (which 500'd on
      every submit since the route was added) replaced with a link to the
      working enrollment wizard.
- [x] Dead placeholder subject routes + `addSubject`/`removeSubject`
      placeholder methods removed.
- [x] `teacher.report-card.show` (signature mismatch Ã¢â€ â€™ runtime 500)
      removed; the working `grades.student.download` route remains.
- [x] `grade-levels` resource now excepts `create`/`show`/`edit` (empty
      stubs Ã¢â€ â€™ BadMethodCallException); stubs and dangling docblock deleted.
- [x] `ReportCardController`: dead unrouted methods (incl. the leftover
      `dd()`) removed; live `upload`/`index` untouched.

Round 3 completed the dead-code sweep:

- [x] Deleted unrouted controllers: root `EmailController` (incl. the
      unrouted open-mail-relay `send()`), root `SettingController`, root
      `AssessmentController`, `Admin\ClassController`; removed the dead
      `/teacher/welcome-email` route.
- [x] `AdminController` shrunk 353 Ã¢â€ â€™ 35 lines to its one routed action, and
      **fixed a real bug in passing**: temporary passwords were issued with
      `expires_at = now()` Ã¢â‚¬â€ expired on arrival while the email promises 30
      minutes Ã¢â‚¬â€ plus `Asia\Singapore` and a 6-char password. Now
      +30 minutes, `Asia/Manila`, 12 chars.
- [x] `Teacher\EnrollmentController` 1109 Ã¢â€ â€™ 745 lines: six unrouted dead
      methods removed (`create`, `updateStudent`, `storeStudentByAdviser`,
      `enrollment`, `showStudent`, `editStudent`).
- [x] Dead methods removed: `Admin\TeacherController` (`classes`,
      `getSubjectsBySection`, 3 commented stubs), `Teacher\AttendanceController
      ::getSubjectsForClass`, `Teacher\TeacherAttendanceController
      ::deleteAttendanceRecord`, `Admin\SubjectController::getCatalogSubjects`,
      `OralParticipationController::getOralParticipationAssessments`,
      `Teacher\AssessmentController` commented exports + transitively-dead
      helpers; unused `ExportClassRecordRequest` file deleted.
- [x] `scanAttendance` removed (route + method): referenced nonexistent
      `bar_code`/`section_id` columns Ã¢â€ â€™ SQL error on every call, stored the
      user id in a teacher column, had no ownership checks, and its frontend
      was already gone.
- [x] Broken relations deleted from models (verified zero callers):
      `Classes::subject()` (nonexistent FK), `Classes::sections()` (duplicate
      with misleading name), `LLC::class()` (nonexistent FK, reserved name).

Still open:

- [x] **Object-level authorization Ã¢â‚¬â€ COMPLETE (round 4).** Five policies
      added (`ClassesPolicy`, `SectionPolicy`, `AssessmentPolicy`,
      `AttendancePolicy`, `StudentPolicy`) with one consistent rule:
      a teacher may act on a class/section when they advise it or teach a
      scheduled subject in it; assessments follow owner-or-adviser;
      attendance records are owner-only; students must be enrolled in one
      of the teacher's classes. Applied to 19 previously-open endpoints:
      assessment editScores/updateScores (now also quarter-lock-checked,
      matching saveGrades) and destroy (with class-binding validation),
      class view, the two broken section endpoints (also repaired their
      nonexistent-column queries), enrollment table/export, attendance
      update/destroy/summary, student show/grades/edit/update, analytics
      flag, and all five OralParticipation write paths. Authorization runs
      before try/catch so failures return real 403s instead of being
      swallowed into redirects. New regression test:
      `class_view_rejects_teacher_without_class_relationship`; three test
      fixtures aligned to link teacherÃ¢â€ â€student.
      Suite: 221 passed / 0 failed / 22 skipped.
- [ ] Class/ownership scoping for the file-import endpoints
      (`ClassRecordController::upload/saveClassRecord`,
      `ReportCardController::upload`) Ã¢â‚¬â€ the class is resolved from parsed
      spreadsheet headers, so scoping needs a design pass.
- [x] **Move AdminReportController's ~1,200 LOC analytics builders into
      `App\Services\Report\ReportAnalyticsService`** (rounds 10-13).
      Controller: 1,839 Ã¢â€ â€™ 558 lines. Service (1,056 lines, 10 public
      methods): enrollment analytics, enrolled-students/sections data,
      attendance records + analytics, grade records + analytics,
      cumulative analytics, enrollment snapshot, and class fetching.
      Controller keeps request handling + view selection only and receives
      the service via constructor injection. Round-5 improvements
      (Quarters::labels() FIELD ordering, GradeEvaluation status) were
      preserved inside the moved code. Dead `mapGradingPeriod` deleted
      (zero callers). Verified: full suite 269 passed.
- [ ] Convert 64 inline validates to ~20 FormRequests; standardize
      `authorize()` on `hasRole()`.
- [ ] N+1s: grade-sheet profile loops, per-row checkAbsences, per-subject
      schedule lookups, per-section class creation.
- [ ] Harden password flows: generated guardian passwords (above);
      plaintext passwords on queued mailables (services audit finding).

## Phase 5 Ã¢â‚¬â€ Frontend pipeline (audit-verified)

Round 14 completed the layout extraction and dead-asset purge:

- [x] **`base.blade.php` inline JS extracted Ã¢â€ â€™ `resources/js/layout/`**
      (clock.js, sidebar.js, runtime.js, modal-state.js; ~720 lines).
      Layout: 884 Ã¢â€ â€™ 91 lines. Modules imported from `app.js` and rebuilt
      with Vite (verified markers in the bundle). The two remaining Blade
      interpolations in the JS (`@json(route('csrf.token'))`,
      `@json(session()->getOldInput())`, `@json($errors->messages())`)
      moved to a `<meta>` tag and `<script type="application/json">`
      blobs, read by the modules Ã¢â‚¬â€ no Blade in JS anymore.
- [x] Dead assets deleted (~480 KB): `angular.min.js` (library loaded on
      every page, zero usages), `jquery.dataTables.min.js` (unreferenced
      duplicate), `public/css/bootstrap.min.css` (Vite already ships
      Bootstrap), `components/navbar.blade.php`, `template/*.html`
      prototypes.
- [x] Error views consolidated: 401/403/404 (three near-identical 53-line
      copies) Ã¢â€ â€™ one parameterized `errors/page.blade.php` + 12-line
      wrappers; regression test added (`ErrorPagesTest`).
- [x] `npm ci` + `vite build` verified working after the change
      (bundle rebuilt, manifest updated).

Still open:

- [x] **Page-script extraction (round 15):**
      - `teacher/enrollment/index`: 3,592 Ã¢â€ â€™ 1,266 lines; 2,326 lines of
        inline JS Ã¢â€ â€™ `resources/js/pages/enrollment/index.js` (Vite entry,
        53 KB chunk). The view's `@php` payload builder moved to
        `App\Services\Enrollment\EnrollmentPageDataService` **with its N+1
        fixed** (three attendance COUNT queries per enrollment Ã¢â€ â€™ one
        grouped query). Blade data is delivered as an
        `#enrollment-page-data` JSON blob.
      - `teacher/assessments/index`: 2,551 Ã¢â€ â€™ 680 lines; 1,886 lines of
        inline JS Ã¢â€ â€™ `resources/js/pages/assessments/index.js` (25 KB
        chunk). Page state (class/subject ids, endpoints, quarter locks,
        assessment type weights) delivered as `#assessments-page-data`.
      - Regression tests added for both page-data contracts
        (`EnrollmentPageDataTest`, `AssessmentsPageDataTest`); `vite build`
        verified producing per-page chunks.
      - **Round 16:** `admin/dashboard` 2,269 Ã¢â€ â€™ 1,558 lines (793-line
        module script Ã¢â€ â€™ `pages/admin/dashboard.js`, 13 KB chunk; timeline
        data built in the view from controller collections);
        `teacher/attendance/take` 869 Ã¢â€ â€™ 284 lines (594-line script Ã¢â€ â€™
        `pages/attendance/take.js`, 10 KB chunk). Both use JSON blobs
        (`#dashboard-page-data`, `#attendance-take-page-data`).
        `PageDataContractsTest` covers both; the sidebar test was corrected
        (it had passed only because the chart-data URL incidentally
        contained `/admin/dashboard` as a prefix).
      - **Round 17:** `teacher/analytics/absenteeism` 1,763 Ã¢â€ â€™ 1,107
        lines (663-line script Ã¢â€ â€™ `pages/analytics/absenteeism.js`, 11 KB
        chunk); `admin/reports/cumulative` 1,113 Ã¢â€ â€™ 562 lines (581-line
        script Ã¢â€ â€™ `pages/reports/cumulative.js`, 9 KB chunk). Both use JSON
        blobs (`#absenteeism-page-data`, `#cumulative-page-data`) and are
        covered by `PageDataContractsTest` (now 4 pages).
      - **Round 20:** the three remaining admin report pages extracted
        via a reusable extractor script:
        `reports/attendance` 813 Ã¢â€ â€™ 396 lines,
        `reports/grades` 768 Ã¢â€ â€™ 373 lines,
        `reports/enrollees` 592 Ã¢â€ â€™ 287 lines Ã¢â‚¬â€ modules under
        `resources/js/pages/reports/` (6-8 KB chunks each). All use JSON
        blobs (`#attendance-report-page-data`, etc.) and are covered by
        `PageDataContractsTest`.
      - **Round 21:** `llc` 868 Ã¢â€ â€™ 244 lines (both script blocks, zero
        Blade state); `teacher/least-learned/index` 1,182 Ã¢â€ â€™ 635;
        `teacher/attendance/records` 677 Ã¢â€ â€™ 334 (ApexCharts import folded
        into its page module, removing the separate loader entry);
        `teacher/oral-participation/index` 997 Ã¢â€ â€™ 615. All via JSON blobs
        where server state was needed.
      - **Round 22:** `admin/enrollment/create` 633 Ã¢â€ â€™ 339;
        `teacher/dashboard` 524 Ã¢â€ â€™ 342; `admin/teachers/create` 416 Ã¢â€ â€™ 238;
        `components/sidebar` 671 Ã¢â€ â€™ 387 (its oral-participation selector
        script moved to `resources/js/layout/oral-participation-selector.js`,
        loaded globally and driven by a sidebar JSON blob). Added
        `BladeCompilationTest` Ã¢â‚¬â€ `view:cache` compiles **every** view, which
        caught (and now prevents) the recurring multiline-`@json` parse trap.
      - **Round 23:** `admin/sections/manage` 1,055 Ã¢â€ â€™ 651 lines (five
        separate script blocks merged into one module, 11 Blade refs via a
        single JSON blob); `admin/schedules/index` 429 Ã¢â€ â€™ 256 lines
        (conditional FullCalendar block + filter helpers, with the
        `@if ($selectedTeacher)` condition expressed as a
        `hasCalendar` page-data flag and the calendar library still loaded
        conditionally).
      - **Round 24:** `teacher/classes/view` 1,002 Ã¢â€ â€™ 698 lines (five
        blocks incl. two `@if ($isAdviser)` gates and an error-triggered
        modal, expressed as page-data flags); `teacher/students/show`
        785 Ã¢â€ â€™ 650 (section-history + attendance-chart blocks);
        `admin/subjects/index` 376 Ã¢â€ â€™ 277.
      - **Round 25:** automated tail extraction — a generic script
        (single `@push('scripts')` group containing exactly one Blade-free
        `<script>` block) migrated **14 more views** to
        `resources/js/pages/auto/*` (admin grade-levels/sections/
        settings/teachers index+create+edit, school-year quarters,
        profile, teacher grades/students pages). Inline JS remaining:
        1,277 → **891 lines** across 38 views (all now small
        Blade-state-bearing fragments).
- [x] **Round 26 tail:** `admin/schedules/create` 189 → 111 lines
      (5 Blade refs: old input + classes/subjects),
      `admin/schedules/edit` 213 → 120 (prefilled schedule payload),
      `admin/sections/show` 438 → 241 (two blocks incl. class-record
      import modal; blob rendered with `JSON_UNESCAPED_SLASHES` so raw URLs
      remain readable/assertable while staying HTML-safe). Inline JS:
      891 → **620 lines**.
- [x] **Round 27 tail — inline JS extraction essentially COMPLETE.**
      Nine more views extracted: `teacher/schedules` (events blob),
      `admin/reports/least_learned` (chart block behind an `@if` →
      `hasChartData` flag), `teacher/assessments/list`,
      `teacher/least-learned/show`, `teacher/attendance/pattern`, the
      three report-detail pages (`attendance-detail`, `grades-detail`,
      `enrollees-detail` — type template + filter/export URLs), plus the
      standalone `auth/login` and `auth/change-password` pages (their own
      Vite entries).
      A missing-directory write failure was recovered from the committed
      checkpoint without losing edits.
      **Remaining inline JS: 23 lines total** — `errors/503` (18,
      intentional: must render without the build pipeline),
      `template/report-card` (4, print template), `errors/page` (1,
      feather init). Inline JS: **~11,900 → 23 lines (99.8%)**.
- [x] **Page CSS migrated into Vite (round 28) — Phase 5 COMPLETE.**
      The seven hand-written stylesheets moved from `public/css` to
      `resources/css`:
      - `base.css` → imported by the global `app.css` bundle (removed the
        layout `<link>`),
      - enrollment / assessments / absenteeism / students page styles →
        one CSS entry each (`resources/css/pages/*.css`), loaded via
        `@vite` in their view's `@push('styles')` (students shared by 5
        views),
      - auth login / change-password → their own CSS entries.
      Verified each bundle carries its rules; empty `public/css`
      subdirectories removed; `feather.min.js` moved from `public/css/`
      to `public/js/` and its reference updated.
      Remaining in `public/css` are third-party vendor assets only
      (Font Awesome + webfonts, FullCalendar, DataTables, vendored
      select2) — intentionally served statically, with no build-step
      coupling for their relative webfont paths.
- [x] **Library consolidation (round 18).** All CDN dependencies removed
      except the standalone maintenance page (intentional: it must render
      without the build pipeline). Concretely:
      - Chart.js CDN loads (2 views) deleted Ã¢â‚¬â€ `window.Chart` is bundled.
      - DataTables consolidated onto the local **2.3.6** copy: removed the
        3 CDN copies (2.3.2 / 1.11.5 / 1.13.7), the duplicate local copy in
        `public/css/DataTables/`, and 3 redundant jQuery CDN loads
        (3.6.0/3.7.1) Ã¢â‚¬â€ the base layout's local jQuery 3.7.1 is the single
        instance now.
      - ApexCharts: removed the CDN script; bundled as a **page-specific**
        Vite chunk (`pages/attendance/records.js`, 574 KB loaded only on
        that page) rather than inflating the 338 KB global bundle.
      - FullCalendar: teacher schedules now uses the same local 5.11.3
        build as the admin calendar (CDN CSS + JS removed).
      - select2 (was CDN RC): vendored to
        `public/js/vendor/select2/` + `public/css/vendor/select2/`.
      - Removed dead bootstrap-icons CDN link and the invalid
        "Times New Roman" Google Fonts link.
      - `ViewAssetsTest` guards against reintroducing CDN references and
        asserts ApexCharts stays out of the global bundle.
- [ ] Reduce remaining `@php` blocks in page views; kill the view-layer
      N+1 at `teacher/enrollment/index`; move the query in
      `teacher/enrollment/create` to the controller.

## Phase 6 Ã¢â‚¬â€ Test suite deep cleanup (COMPLETE Ã¢â‚¬â€ round 9)

All 22 skipped tests now run and pass; the suite is **269 passed /
0 failed / 0 skipped (1,143 assertions)** with no dev-data dependencies,
no conditional skips, and no time bombs.

- [x] `PanelFeedbackFixesTest` (11 skips Ã¢â€ â€™ 11 passing): teachers, grade
      levels, sections, classes, subjects, and students are now built by
      shared per-file helpers (`createTeacherUser`, `ensureGradeLevel`,
      `makeAdvisedClass`, `makeSubject`, `enrollStudentInClass`).
- [x] `PanelFeedbackSchoolYearTest` (10 skips Ã¢â€ â€™ 11 passing): same
      conversion; the slots-per-grade dashboard test now builds its own
      class so the panel renders rows.
- [x] `CheckAbsencesTest` (was hard-coupled to "Student id 2" existing
      in dev data with 11 skip guards): fully rebuilt with a
      self-contained guardian/teacher/student/attendance chain.
- [x] One real inconsistency surfaced and fixed while converting:
      `Admin\ScheduleController::update` redirected `back()` while
      `store` redirected to the named index route Ã¢â‚¬â€ the previously-never-
      run test documented the intended behavior; update now matches
      store.

## Phase 7 Ã¢â‚¬â€ Model hardening (audit-verified)

- [ ] Remove `role_id` from `User::$fillable`; introduce Role constants.
- [ ] Add `temporary_password` to `User::$hidden`; stop plaintext compare.
- [ ] Delete/repair broken relations: `User::student()`, `Classes::subject()`,
      `LLC::class()`, `Classes::sections()`; fix `assignSubject` (attach on
      hasManyThrough silently fails) and `unassignSubject` (nonexistent
      column) Ã¢â‚¬â€ admin subject assignment is silently broken today.
- [ ] Add relations controllers already assume: `Section::subjects()`,
      `Student::section()` (attendance-report page 500s without it).
- [x] **Role hardening (round 19):** `role_id` removed from
      `User::$fillable` (it was the audit's HIGH-severity privilege-
      escalation vector). Adding explicit `User::createWithRole()` /
      `assignRoleId()` APIs, migrating the three creation sites (enrollment
      service, admin guardian update, teacher creation), and centralising
      the magic ids in `App\Support\Roles`. Factories are unaffected
      (they run unguarded). `UserRoleAssignmentTest` proves mass assignment
      drops `role_id`.
- [x] **`scopeActive` grouping (round 19):** the ungrouped
      `where(is_active)->orWhereHas(...)` could leak OR conditions into
      caller queries; now grouped, with deterministic ordering.
- [x] **`StudentProfile::is_current` N+1 (round 19):**
      `SchoolYear::getRealActive()` memoised with automatic invalidation on
      school-year/quarter writes and a test-base reset; a profile list now
      resolves the active year once instead of once per row.
      `SchoolYearActiveCacheTest` covers memoisation + both invalidation
      paths.
- [ ] Backed enums/constants for Attendance/Enrollment/StudentProfile
      statuses, Assessment type. (Teacher status + Roles done.)
- [x] Fill cast gaps (round 13): `Assessment.assessment_date` Ã¢â€ â€™ date;
      `AssessmentScore` ids + score float; `Subject.is_active` boolean;
      `Teacher.date_of_birth` date + user_id int; `Student.distance_km`
      float + guardian_id int; `LLC`/`LLCItem` numeric columns;
      `ClassSubjectWeight` weights float.
- [x] `SchoolYear::booted` double-hook Ã¢â€ â€™ single `saving` hook with a
      dirty-check (round 13): one activation path, no redundant UPDATE on
      unrelated saves, unchanged single-active-year behavior.
- [ ] Group `scopeActive`'s ungrouped OR; move session/admin-view logic
      out of the model into a service.
- [ ] Fix `StudentProfile::getIsCurrentAttribute` per-row N+1.

## Phase 8 Ã¢â‚¬â€ Documentation (COMPLETE Ã¢â‚¬â€ round 13)

- [x] Replaced the stock Laravel README with a real one: requirements,
      setup, dev accounts, **test-database creation + test workflow**,
      architecture map (including the `App\Support` single-source-of-truth
      helpers and `app/Services` layout), key conventions (policy-based
      authorization, services-not-controllers, tests-never-depend-on-
      seed-data), naming debt (`Classes`), and contribution rules
      (green suite + Pint + regression tests + append-only migrations).

## Working scratch

- Probe scripts live in `storage/framework/cache/` (gitignored) Ã¢â‚¬â€
  remove at the end of the engagement.
