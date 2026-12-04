<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A queued report export (spreadsheet/workbook) and its generated artifact.
 */
class ReportExport extends Model
{
    public const TYPE_ENROLLEES = 'enrollees';

    public const TYPE_ATTENDANCE = 'attendance';

    public const TYPE_GRADES = 'grades';

    public const TYPE_CUMULATIVE = 'cumulative';

    public const TYPE_SF2 = 'sf2';

    public const TYPE_TEACHER_ENROLLEES = 'teacher_enrollees';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_ENROLLEES,
        self::TYPE_ATTENDANCE,
        self::TYPE_GRADES,
        self::TYPE_CUMULATIVE,
        self::TYPE_SF2,
        self::TYPE_TEACHER_ENROLLEES,
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    /** @var list<string> Matches the report_exports.status values. */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PROCESSING,
        self::STATUS_COMPLETED,
        self::STATUS_FAILED,
    ];

    protected $fillable = [
        'user_id',
        'type',
        'parameters',
        'status',
        'disk',
        'file_name',
        'file_path',
        'error',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'parameters' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function isFinished(): bool
    {
        return $this->isCompleted() || $this->isFailed();
    }
}
