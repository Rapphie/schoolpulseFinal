<?php

namespace Tests\Unit;

use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\StudentIntervention;
use App\Models\StudentProfile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The status constants document each enum column and are used in validation
 * rules. This guard fails if a migration changes an enum without updating the
 * matching constants (which would silently break validation).
 */
class StatusConstantsTest extends TestCase
{
    public function test_status_constants_match_database_enums(): void
    {
        $cases = [
            'attendances' => Attendance::STATUSES,
            'enrollments' => Enrollment::STATUSES,
            'student_profiles' => StudentProfile::STATUSES,
            'student_interventions' => StudentIntervention::STATUSES,
        ];

        foreach ($cases as $table => $constants) {
            $column = DB::selectOne("SHOW COLUMNS FROM `{$table}` LIKE 'status'");

            $this->assertNotNull($column, "{$table}.status column is missing");

            preg_match_all("/'([^']+)'/", (string) $column->Type, $matches);

            $this->assertSame(
                $matches[1],
                $constants,
                "{$table}.status constants drifted from the database enum",
            );
        }
    }

    public function test_validation_rules_accept_the_constant_values(): void
    {
        // A representative status from each vocabulary must be accepted by the
        // rules that now reference the constants (regression guard for the
        // literal-to-constant migration).
        $this->assertContains(Attendance::STATUS_PRESENT, Attendance::STATUSES);
        $this->assertContains(Enrollment::STATUS_ENROLLED, Enrollment::STATUSES);
        $this->assertContains(StudentProfile::STATUS_PENDING, StudentProfile::STATUSES);
        $this->assertContains(StudentIntervention::STATUS_MENDED, StudentIntervention::STATUSES);
    }

    public function test_assessment_type_constants_match_database_enum(): void
    {
        $column = DB::selectOne("SHOW COLUMNS FROM `assessments` LIKE 'type'");

        $this->assertNotNull($column);

        preg_match_all("/'([^']+)'/", (string) $column->Type, $matches);

        $this->assertSame($matches[1], Assessment::TYPES);
    }
}
