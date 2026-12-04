<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Guards the composite indexes added for the hot query shapes.
 *
 * Dropping one of these silently is easy (e.g. re-running an older
 * migration), and the resulting full-table scans only show up under real
 * data volumes, so the schema contract is asserted here instead.
 */
class SchemaIndexTest extends TestCase
{
    /**
     * @return array<string, array<int, string>>
     */
    private function requiredIndexes(): array
    {
        return [
            'attendances' => [
                'attendances_teacher_year_date_idx',
                'attendances_profile_date_idx',
                'attendances_student_year_date_idx',
                'attendances_summary_idx',
            ],
            'assessment_scores' => [
                'assessment_scores_profile_assessment_idx',
                'assessment_scores_student_assessment_idx',
                'assessment_scores_assessment_id_student_id_unique',
            ],
            'assessments' => [
                'assessments_class_subject_quarter_idx',
                'assessments_year_date_idx',
            ],
            'grades' => [
                'grades_teacher_year_updated_idx',
                'grades_subject_year_quarter_idx',
                'grades_profile_year_quarter_idx',
                'grades_student_year_quarter_idx',
            ],
            'enrollments' => [
                'enrollments_class_year_status_idx',
                'enrollments_teacher_year_idx',
                'enrollments_student_id_school_year_id_unique',
            ],
            'classes' => [
                'classes_teacher_year_idx',
            ],
            'schedules' => [
                'schedules_teacher_class_idx',
                'schedules_class_start_idx',
                'schedules_teacher_start_idx',
            ],
            'student_profiles' => [
                'student_profiles_year_status_idx',
                'student_profiles_year_grade_idx',
            ],
            'student_interventions' => [
                'student_interventions_teacher_year_status_idx',
                'student_interventions_year_status_idx',
            ],
            'llc' => [
                'llc_teacher_year_created_idx',
            ],
            'students' => [
                'students_last_name_first_name_idx',
            ],
        ];
    }

    /**
     * The composite indexes above replace these older plain indexes; keeping
     * both would only add write cost and disk usage.
     *
     * @return array<string, array<int, string>>
     */
    private function removedIndexes(): array
    {
        return [
            'assessment_scores' => [
                'assessment_scores_student_idx',
                'assessment_scores_student_profile_idx',
            ],
            'attendances' => [
                'attendances_class_idx',
                'attendances_student_profile_idx',
                'attendances_student_year_idx',
            ],
            'classes' => [
                'classes_section_year_idx',
                'classes_teacher_idx',
            ],
            'enrollments' => [
                'enrollments_class_idx',
                'enrollments_teacher_idx',
            ],
            'grades' => [
                'grades_student_profile_idx',
                'grades_student_year_idx',
            ],
        ];
    }

    public function test_performance_indexes_are_present(): void
    {
        $missing = [];

        foreach ($this->requiredIndexes() as $table => $indexes) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");

            foreach ($indexes as $index) {
                if (! Schema::hasIndex($table, $index)) {
                    $missing[] = "{$table}.{$index}";
                }
            }
        }

        $this->assertSame([], $missing, 'Missing performance indexes: '.implode(', ', $missing));
    }

    public function test_indexes_superseded_by_composites_are_removed(): void
    {
        $present = [];

        foreach ($this->removedIndexes() as $table => $indexes) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");

            foreach ($indexes as $index) {
                if (Schema::hasIndex($table, $index)) {
                    $present[] = "{$table}.{$index}";
                }
            }
        }

        $this->assertSame([], $present, 'Redundant indexes still present: '.implode(', ', $present));
    }

    /**
     * The migrations run on MySQL; a composite index that does not exist on
     * the connection the tests actually use would hide production problems.
     */
    public function test_database_connection_matches_the_documented_development_stack(): void
    {
        $this->assertSame('mysql', Schema::getConnection()->getDriverName());
    }
}
