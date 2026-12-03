<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentIntervention extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_MENDED = 'mended';

    /** @var list<string> Matches the student_interventions.status enum. */
    public const STATUSES = [self::STATUS_PENDING, self::STATUS_MENDED];

    protected $fillable = [
        'student_id',
        'teacher_id',
        'school_year_id',
        'status',
        'remarks',
        'risk_context',
        'resolved_at',
    ];

    protected $casts = [
        'risk_context' => 'array',
        'resolved_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeMended($query)
    {
        return $query->where('status', self::STATUS_MENDED);
    }

    public function markAsMended(?string $remarks = null): void
    {
        $this->status = 'mended';
        $this->resolved_at = now();
        if ($remarks !== null) {
            $this->remarks = $remarks;
        }
        $this->save();
    }

    public function markAsPending(): void
    {
        $this->status = 'pending';
        $this->resolved_at = null;
        $this->save();
    }
}
