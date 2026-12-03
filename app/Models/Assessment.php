<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    use HasFactory;

    public const TYPE_WRITTEN_WORKS = 'written_works';

    public const TYPE_PERFORMANCE_TASKS = 'performance_tasks';

    public const TYPE_QUARTERLY_ASSESSMENTS = 'quarterly_assessments';

    public const TYPE_ORAL_PARTICIPATION = 'oral_participation';

    /** @var list<string> Matches the assessments.type enum. */
    public const TYPES = [
        self::TYPE_WRITTEN_WORKS,
        self::TYPE_PERFORMANCE_TASKS,
        self::TYPE_QUARTERLY_ASSESSMENTS,
        self::TYPE_ORAL_PARTICIPATION,
    ];

    protected $fillable = [
        'class_id',
        'subject_id',
        'teacher_id',
        'school_year_id',
        'name',
        'type',
        'max_score',
        'quarter',
        'assessment_date',
    ];

    protected function casts(): array
    {
        return [
            'class_id' => 'integer',
            'subject_id' => 'integer',
            'teacher_id' => 'integer',
            'school_year_id' => 'integer',
            'quarter' => 'integer',
            'max_score' => 'float',
            'assessment_date' => 'date',
        ];
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(Classes::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class);
    }
}
