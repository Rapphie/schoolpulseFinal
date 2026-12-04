<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drops plain indexes whose columns are already served by a newer composite
 * index (leftmost prefix) or by an existing unique index.
 *
 * Foreign-key auto indexes are deliberately left alone: they are maintained
 * by the constraint and dropping them is a schema decision that should be
 * made against production plans, not here.
 */
return new class extends Migration
{
    /**
     * @var array<string, array<int, string>>
     */
    private array $redundant = [
        'assessment_scores' => [
            // Superseded by (student_id, assessment_id) and (student_profile_id, assessment_id).
            'assessment_scores_student_idx',
            'assessment_scores_student_profile_idx',
        ],
        'attendances' => [
            // Superseded by (class_id, school_year_id, date), (student_profile_id, date)
            // and (student_id, school_year_id, date).
            'attendances_class_idx',
            'attendances_student_profile_idx',
            'attendances_student_year_idx',
        ],
        'classes' => [
            // Duplicate of the (section_id, school_year_id) unique; superseded by (teacher_id, school_year_id).
            'classes_section_year_idx',
            'classes_teacher_idx',
        ],
        'enrollments' => [
            // Superseded by (class_id, school_year_id, status) and (teacher_id, school_year_id).
            'enrollments_class_idx',
            'enrollments_teacher_idx',
        ],
        'grades' => [
            // Superseded by (student_profile_id, school_year_id, quarter_int)
            // and (student_id, school_year_id, quarter_int).
            'grades_student_profile_idx',
            'grades_student_year_idx',
        ],
    ];

    public function up(): void
    {
        foreach ($this->redundant as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $index) {
                if (! Schema::hasIndex($table, $index)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($index): void {
                    $blueprint->dropIndex($index);
                });
            }
        }
    }

    public function down(): void
    {
        // Recreate the dropped indexes so the migration is reversible.
        $definitions = [
            'assessment_scores' => [
                'assessment_scores_student_idx' => ['student_id'],
                'assessment_scores_student_profile_idx' => ['student_profile_id'],
            ],
            'attendances' => [
                'attendances_class_idx' => ['class_id'],
                'attendances_student_profile_idx' => ['student_profile_id'],
                'attendances_student_year_idx' => ['student_id', 'school_year_id'],
            ],
            'classes' => [
                'classes_section_year_idx' => ['section_id', 'school_year_id'],
                'classes_teacher_idx' => ['teacher_id'],
            ],
            'enrollments' => [
                'enrollments_class_idx' => ['class_id'],
                'enrollments_teacher_idx' => ['teacher_id'],
            ],
            'grades' => [
                'grades_student_profile_idx' => ['student_profile_id'],
                'grades_student_year_idx' => ['student_id', 'school_year_id'],
            ],
        ];

        foreach ($definitions as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $name => $columns) {
                if (Schema::hasIndex($table, $name)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($columns, $name): void {
                    $blueprint->index($columns, $name);
                });
            }
        }
    }
};
