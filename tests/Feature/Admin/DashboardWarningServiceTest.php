<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolYear;
use App\Models\SchoolYearQuarter;
use App\Services\Admin\DashboardWarningService;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * The admin-dashboard advisory banners used to be computed in a 211-line @php
 * block inside a Blade partial (with database queries inside the view). The
 * rules now live in DashboardWarningService and are pinned here by date.
 */
class DashboardWarningServiceTest extends TestCase
{
    private DashboardWarningService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Start from a clean slate: the base TestCase seeds an active year with
        // four quarters, which would otherwise leak into every expectation.
        SchoolYearQuarter::query()->delete();
        SchoolYear::query()->delete();

        $this->service = new DashboardWarningService;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function schoolYear(string $start, string $end, bool $active = true, string $name = '2026-2027'): SchoolYear
    {
        return SchoolYear::query()->create([
            'name' => $name,
            'start_date' => $start,
            'end_date' => $end,
            'is_active' => $active,
            'is_promotion_open' => false,
        ]);
    }

    private function quarter(SchoolYear $schoolYear, int $number, string $start, string $end, ?string $deadline = null): SchoolYearQuarter
    {
        return SchoolYearQuarter::query()->create([
            'school_year_id' => $schoolYear->id,
            'quarter' => $number,
            'name' => SchoolYearQuarter::QUARTER_NAMES[$number],
            'start_date' => $start,
            'end_date' => $end,
            'grade_submission_deadline' => $deadline,
            'is_locked' => false,
            'is_manually_set_active' => false,
        ]);
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    private function warnings(?SchoolYear $active, ?SchoolYear $real, ?int $viewSchoolYearId = null): array
    {
        return $this->service->warnings(
            SchoolYear::query()->get(),
            $active,
            $real,
            $viewSchoolYearId,
            Carbon::today(),
        );
    }

    /**
     * @param  array<int, array<string, string|null>>  $warnings
     * @return array<int, string>
     */
    private function titles(array $warnings): array
    {
        return array_column($warnings, 'title');
    }

    public function test_no_school_years_reports_setup_warning(): void
    {
        $warnings = $this->warnings(null, null);

        $this->assertSame(['No School Year Setup'], $this->titles($warnings));
        $this->assertSame('danger', $warnings[0]['type']);
        $this->assertSame('addSchoolYearModal', $warnings[0]['action']);
    }

    public function test_missing_real_active_year_reports_inactive_warning(): void
    {
        Carbon::setTestNow('2026-08-15');
        $year = $this->schoolYear('2026-06-01', '2027-04-30', active: false);

        $this->assertSame(['No Active School Year'], $this->titles($this->warnings($year, null)));
        $this->assertSame(['No Active School Year'], $this->titles($this->warnings($year, $year)));
    }

    public function test_admin_previewing_another_year_reports_view_mode(): void
    {
        Carbon::setTestNow('2026-08-15');
        $real = $this->schoolYear('2026-06-01', '2027-04-30', name: '2026-2027');
        $preview = $this->schoolYear('2027-06-01', '2028-04-30', active: false, name: '2027-2028');

        $warnings = $this->warnings($preview, $real, $preview->id);

        $this->assertSame(['Admin View Mode Enabled'], $this->titles($warnings));
        $this->assertStringContainsString('2027-2028', $warnings[0]['message']);
        $this->assertStringContainsString('2026-2027', $warnings[0]['message']);
    }

    public function test_school_year_that_has_not_started_is_reported(): void
    {
        Carbon::setTestNow('2026-01-10');
        $year = $this->schoolYear('2026-06-01', '2027-04-30');

        $warnings = $this->warnings($year, $year);

        $this->assertContains('School Year Not Yet Started', $this->titles($warnings));
        $this->assertContains('No Quarters Configured', $this->titles($warnings));
    }

    public function test_school_year_that_has_ended_is_reported(): void
    {
        Carbon::setTestNow('2027-06-10');
        $year = $this->schoolYear('2026-06-01', '2027-04-30');

        $warnings = $this->warnings($year, $year);

        $this->assertContains('School Year Has Ended', $this->titles($warnings));
        $this->assertSame('addSchoolYearModal', $warnings[0]['action']);
    }

    public function test_school_year_ending_within_thirty_days_is_reported(): void
    {
        Carbon::setTestNow('2027-04-10');
        $year = $this->schoolYear('2026-06-01', '2027-04-30');

        $this->assertContains('School Year Ending Soon', $this->titles($this->warnings($year, $year)));
    }

    public function test_school_year_ending_later_than_thirty_days_is_not_reported(): void
    {
        Carbon::setTestNow('2026-08-15');
        $year = $this->schoolYear('2026-06-01', '2027-04-30');

        $this->assertNotContains('School Year Ending Soon', $this->titles($this->warnings($year, $year)));
    }

    public function test_no_quarters_configured_is_reported(): void
    {
        Carbon::setTestNow('2026-08-15');
        $year = $this->schoolYear('2026-06-01', '2027-04-30');

        $this->assertContains('No Quarters Configured', $this->titles($this->warnings($year, $year)));
    }

    public function test_incomplete_quarter_setup_is_reported(): void
    {
        Carbon::setTestNow('2026-08-15');
        $year = $this->schoolYear('2026-06-01', '2027-04-30');
        $this->quarter($year, 1, '2026-06-01', '2026-09-30');

        $warnings = $this->warnings($year, $year);

        $this->assertContains('Incomplete Quarter Setup', $this->titles($warnings));
        $this->assertSame('quartersModal'.$year->id, $warnings[0]['action']);
    }

    public function test_quarter_ending_soon_and_grade_deadline_are_reported(): void
    {
        Carbon::setTestNow('2026-09-20');
        $year = $this->schoolYear('2026-06-01', '2027-04-30');
        $this->quarter($year, 1, '2026-06-01', '2026-09-30', '2026-09-25');

        $titles = $this->titles($this->warnings($year, $year));

        $this->assertContains('Quarter Ending Soon', $titles);
        $this->assertContains('Grade Submission Deadline Approaching', $titles);
    }

    public function test_passed_grade_deadline_is_reported_as_danger(): void
    {
        Carbon::setTestNow('2026-10-10');
        $year = $this->schoolYear('2026-06-01', '2027-04-30');
        // The deadline is already behind us while the quarter is still running.
        $this->quarter($year, 1, '2026-08-01', '2026-10-31', '2026-10-01');

        $warnings = $this->warnings($year, $year);

        $this->assertContains('Grade Submission Deadline Passed', $this->titles($warnings));
        $this->assertSame('danger', $warnings[0]['type']);
    }

    public function test_between_quarters_is_reported(): void
    {
        Carbon::setTestNow('2026-05-15');
        $year = $this->schoolYear('2026-01-01', '2026-12-31');
        $this->quarter($year, 1, '2026-01-01', '2026-03-31');
        $this->quarter($year, 2, '2026-06-01', '2026-08-31');

        $warnings = $this->warnings($year, $year);

        $this->assertContains('Between Quarters', $this->titles($warnings));
    }

    public function test_all_quarters_completed_is_reported(): void
    {
        Carbon::setTestNow('2026-08-15');
        // Every quarter ended in the past, so there is no "next" quarter.
        $year = $this->schoolYear('2025-01-01', '2025-12-31', name: '2025-2026');
        $this->quarter($year, 1, '2025-01-01', '2025-03-31');
        $this->quarter($year, 2, '2025-04-01', '2025-06-30');

        $warnings = $this->warnings($year, $year);

        $this->assertContains('All Quarters Completed', $this->titles($warnings));
    }

    public function test_healthy_mid_year_state_has_no_warnings(): void
    {
        Carbon::setTestNow('2026-08-15');
        $year = $this->schoolYear('2026-06-01', '2027-04-30');
        $this->quarter($year, 1, '2026-06-01', '2026-09-30', '2026-10-05');
        $this->quarter($year, 2, '2026-10-01', '2026-12-31', '2027-01-05');
        $this->quarter($year, 3, '2027-01-01', '2027-02-28', '2027-03-05');
        $this->quarter($year, 4, '2027-03-01', '2027-04-30', '2027-05-05');

        $this->assertSame([], $this->titles($this->warnings($year, $year)));
    }
}
