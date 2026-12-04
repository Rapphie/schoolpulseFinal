<?php

namespace Tests;

use App\Models\SchoolYear;
use App\Models\SchoolYearQuarter;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The array cache store lives for the whole test process, and the
        // school-year memo is static, so both must be reset between tests.
        $this->app->make('cache')->flush();
        SchoolYear::forgetRealActiveCache();
        \App\Models\SchoolYearQuarter::forgetManuallyActiveCache();
        Student::resetStudentIdSequence();

        $this->seedReferenceData();
    }

    /**
     * Seed the reference data nearly every feature test depends on.
     *
     * RefreshDatabase wraps every test in a transaction, so this data is
     * discarded after each test and never leaks between tests.
     */
    protected function seedReferenceData(): void
    {
        $roles = [
            ['id' => 1, 'name' => 'admin', 'description' => 'Administrator with full access'],
            ['id' => 2, 'name' => 'teacher', 'description' => 'Teacher with subject and class access'],
            ['id' => 3, 'name' => 'guardian', 'description' => 'Guardian access to view their children\'s progress'],
        ];

        // Insert with explicit ids: the codebase relies on the role_id
        // convention (1 = admin, 2 = teacher, 3 = guardian).
        DB::table('roles')->insertOrIgnore($roles);

        if (! User::query()->where('email', 'admin@schoolpulse.test')->exists()) {
            User::createWithRole([
                'first_name' => 'Test',
                'last_name' => 'Admin',
                'password' => Hash::make('password'),
                'email' => 'admin@schoolpulse.test',
            ], Roles::ADMIN);
        }

        Setting::query()->firstOrCreate(
            ['key' => 'teacher_enrollment'],
            ['value' => '1'],
        );

        $this->seedActiveSchoolYear();
    }

    /**
     * Create the active school year with four quarters around today so
     * date-aware code (student IDs, current quarter) always has data to use.
     */
    protected function seedActiveSchoolYear(): void
    {
        $start = Carbon::today()->subMonths(6)->firstOfMonth();
        $end = Carbon::today()->addMonths(5)->endOfMonth();

        $schoolYear = SchoolYear::query()->firstOrCreate(
            ['name' => $start->format('Y').'-'.$end->format('Y')],
            [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'is_active' => true,
                'is_promotion_open' => false,
            ],
        );

        if ($schoolYear->quarters()->exists()) {
            return;
        }

        $quarterStart = $start->copy();

        for ($quarter = 1; $quarter <= 4; $quarter++) {
            $quarterEnd = $quarter === 4
                ? $end->copy()
                : $start->copy()->addMonths(3 * $quarter)->subDay();

            SchoolYearQuarter::query()->create([
                'school_year_id' => $schoolYear->id,
                'quarter' => $quarter,
                'name' => SchoolYearQuarter::QUARTER_NAMES[$quarter],
                'start_date' => $quarterStart->toDateString(),
                'end_date' => $quarterEnd->toDateString(),
                'grade_submission_deadline' => $quarterEnd->copy()->addDays(5)->toDateString(),
                'is_locked' => false,
                'is_manually_set_active' => false,
            ]);

            $quarterStart = $quarterEnd->copy()->addDay();
        }
    }
}
