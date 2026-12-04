<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Composite indexes for the hot query shapes in the application.
 *
 * Every index below matches a WHERE/JOIN/ORDER BY combination that the
 * code issues (see the comments); the previous set only had single-column
 * indexes, which forced MySQL to read the full filtered set for the
 * multi-predicate queries used by dashboards, reports and analytics.
 */
return new class extends Migration
{
    /**
     * @var array<string, array<string, array{name: string, columns: array<int, string>}>>
     */
    private array $indexes = [
        'attendances' => [
            // Teacher attendance records/today counts: teacher_id + school_year_id (+ date order).
            ['name' => 'attendances_teacher_year_date_idx', 'columns' => ['teacher_id', 'school_year_id', 'date']],
            // Student feature aggregates: whereIn(student_profile_id) + whereBetween(date).
            ['name' => 'attendances_profile_date_idx', 'columns' => ['student_profile_id', 'date']],
            // Guardian/student report-card aggregates: student_id + school_year_id + date range.
            ['name' => 'attendances_student_year_date_idx', 'columns' => ['student_id', 'school_year_id', 'date']],
        ],
        'assessment_scores' => [
            // Feature aggregates / score lookups prefer profile id, joined on assessment_id.
            ['name' => 'assessment_scores_profile_assessment_idx', 'columns' => ['student_profile_id', 'assessment_id']],
            // Student-first score lookups (backfills, model relations).
            ['name' => 'assessment_scores_student_assessment_idx', 'columns' => ['student_id', 'assessment_id']],
        ],
        'assessments' => [
            // Grade recalculation and the assessment page: class + subject + quarter.
            ['name' => 'assessments_class_subject_quarter_idx', 'columns' => ['class_id', 'subject_id', 'quarter']],
            // Analytics joins filter assessments by school year and assessment_date.
            ['name' => 'assessments_year_date_idx', 'columns' => ['school_year_id', 'assessment_date']],
        ],
        'grades' => [
            // Teacher dashboard "recent grade activity": teacher_id + year, ordered by updated_at.
            ['name' => 'grades_teacher_year_updated_idx', 'columns' => ['teacher_id', 'school_year_id', 'updated_at']],
            // Report aggregates group by subject/quarter within a school year.
            ['name' => 'grades_subject_year_quarter_idx', 'columns' => ['subject_id', 'school_year_id', 'quarter_int']],
            // Guardian/report-card lookups: profile + year + quarter.
            ['name' => 'grades_profile_year_quarter_idx', 'columns' => ['student_profile_id', 'school_year_id', 'quarter_int']],
            ['name' => 'grades_student_year_quarter_idx', 'columns' => ['student_id', 'school_year_id', 'quarter_int']],
        ],
        'enrollments' => [
            // Class rosters and status counts: class + year + status.
            ['name' => 'enrollments_class_year_status_idx', 'columns' => ['class_id', 'school_year_id', 'status']],
            // Teacher dashboard/report scoping: teacher + year.
            ['name' => 'enrollments_teacher_year_idx', 'columns' => ['teacher_id', 'school_year_id']],
        ],
        'classes' => [
            // Teacher class lists and dashboard class-id collection.
            ['name' => 'classes_teacher_year_idx', 'columns' => ['teacher_id', 'school_year_id']],
        ],
        'schedules' => [
            // Teacher conflict checks and per-class subject lookups.
            ['name' => 'schedules_teacher_class_idx', 'columns' => ['teacher_id', 'class_id']],
            // SF2 subject ordering: class + start_time.
            ['name' => 'schedules_class_start_idx', 'columns' => ['class_id', 'start_time']],
            // Teacher overlap checks filter by teacher + time window.
            ['name' => 'schedules_teacher_start_idx', 'columns' => ['teacher_id', 'start_time']],
        ],
        'student_profiles' => [
            // Admin/report filters: school year + status.
            ['name' => 'student_profiles_year_status_idx', 'columns' => ['school_year_id', 'status']],
            // Roster/grade-level filters: school year + grade level.
            ['name' => 'student_profiles_year_grade_idx', 'columns' => ['school_year_id', 'grade_level_id']],
        ],
        'student_interventions' => [
            // Analytics intervention listing: teacher + year + status.
            ['name' => 'student_interventions_teacher_year_status_idx', 'columns' => ['teacher_id', 'school_year_id', 'status']],
            ['name' => 'student_interventions_year_status_idx', 'columns' => ['school_year_id', 'status']],
        ],
        'llc' => [
            // Least-learned listing: teacher + year, newest first.
            ['name' => 'llc_teacher_year_created_idx', 'columns' => ['teacher_id', 'school_year_id', 'created_at']],
        ],
        'students' => [
            // Student rosters order by last/first name.
            ['name' => 'students_last_name_first_name_idx', 'columns' => ['last_name', 'first_name']],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $index) {
                if (Schema::hasIndex($table, $index['name'])) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($index): void {
                    $blueprint->index($index['columns'], $index['name']);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $index) {
                if (! Schema::hasIndex($table, $index['name'])) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($index): void {
                    $blueprint->dropIndex($index['name']);
                });
            }
        }
    }
};
