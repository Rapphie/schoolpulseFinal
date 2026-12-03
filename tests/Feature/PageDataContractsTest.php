<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\User;
use Tests\TestCase;

/**
 * Guards the page-data contracts used by extracted Vite page modules:
 * each page renders a JSON blob and no longer inlines its behaviour.
 */
class PageDataContractsTest extends TestCase
{
    public function test_admin_dashboard_exposes_page_data_json(): void
    {
        $admin = User::where('role_id', 1)->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('id="dashboard-page-data"', false);
        $response->assertSee('"timelineYears"', false);
        $response->assertSee('"chartDataUrl"', false);

        // Timeline behaviour now lives in resources/js/pages/admin/dashboard.js.
        $response->assertDontSee('initSchoolYearTimeline', false);
    }

    public function test_attendance_take_page_exposes_page_data_json(): void
    {
        $teacherUser = User::factory()->create([
            'role_id' => 2,
            'temporary_password' => null,
        ]);

        Teacher::create([
            'user_id' => $teacherUser->id,
            'phone' => '09170000002',
            'gender' => 'female',
            'date_of_birth' => '1991-01-01',
            'address' => 'Page data contracts test address',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $response = $this->actingAs($teacherUser)->get(route('teacher.attendance.take'));

        $response->assertOk();
        $response->assertSee('id="attendance-take-page-data"', false);
        $response->assertSee('"getStudentsUrl"', false);
        $response->assertSee('"saveUrl"', false);

        // Attendance-sheet behaviour now lives in the Vite module.
        $response->assertDontSee('const isActiveQuarterLocked', false);
    }

    public function test_cumulative_report_exposes_page_data_json(): void
    {
        $admin = User::where('role_id', 1)->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.reports.cumulative'));

        $response->assertOk();
        $response->assertSee('id="cumulative-page-data"', false);
        $response->assertSee('"initialState"', false);
        $response->assertSee('"cardRoutes"', false);

        // Chart/filter behaviour now lives in the Vite module.
        $response->assertDontSee('updateSummaryCards', false);
    }

    public function test_report_pages_expose_page_data_json(): void
    {
        $admin = User::where('role_id', 1)->firstOrFail();

        $pages = [
            'admin.reports.attendance' => 'attendance-report-page-data',
            'admin.reports.grades' => 'grades-report-page-data',
            'admin.reports.enrollees' => 'enrollees-report-page-data',
        ];

        foreach ($pages as $routeName => $blobId) {
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('id="'.$blobId.'"', false)
                ->assertSee('"analyticsUrl"', false);
        }
    }

    public function test_absenteeism_analytics_exposes_page_data_json(): void
    {
        $teacherUser = User::factory()->create([
            'role_id' => 2,
            'temporary_password' => null,
        ]);

        Teacher::create([
            'user_id' => $teacherUser->id,
            'phone' => '09170000003',
            'gender' => 'male',
            'date_of_birth' => '1992-01-01',
            'address' => 'Page data contracts test address two',
            'qualification' => 'Bachelor of Education',
            'status' => 'active',
        ]);

        $response = $this->actingAs($teacherUser)->get(route('teacher.analytics.absenteeism'));

        $response->assertOk();
        $response->assertSee('id="absenteeism-page-data"', false);
        $response->assertSee('"classesEndpoint"', false);
        $response->assertSee('"flagUrl"', false);

        // Page behaviour now lives in the Vite module.
        $response->assertDontSee('dataTableOptions', false);
    }
}
