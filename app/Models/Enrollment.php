<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    public const STATUS_UNENROLLED = 'unenrolled';

    public const STATUS_ENROLLED = 'enrolled';

    public const STATUS_GRADUATED = 'graduated';

    public const STATUS_TRANSFERRED = 'transferred';

    /** @var list<string> Matches the enrollments.status enum. */
    public const STATUSES = [
        self::STATUS_UNENROLLED,
        self::STATUS_ENROLLED,
        self::STATUS_GRADUATED,
        self::STATUS_TRANSFERRED,
    ];

    protected $fillable = [
        'student_id',
        'class_id',
        'school_year_id',
        'teacher_id',
        'enrolled_by_user_id',
        'student_profile_id',
        'enrollment_date',
        'status',
    ];

    protected $casts = [
        'enrollment_date' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function enrolledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enrolled_by_user_id');
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(Classes::class, 'class_id');
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class, 'school_year_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }
}
