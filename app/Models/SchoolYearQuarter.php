<?php

namespace App\Models;

use App\Support\DateRange;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolYearQuarter extends Model
{
    protected static function booted(): void
    {
        // Manual quarter activation changes which school year is active.
        static::saved(function (): void {
            SchoolYear::forgetRealActiveCache();
            self::forgetManuallyActiveCache();
        });
        static::deleted(function (): void {
            SchoolYear::forgetRealActiveCache();
            self::forgetManuallyActiveCache();
        });
    }

    /**
     * Request-scoped memo for "is any quarter manually activated?".
     *
     * isCurrent() is called from the status accessors rendered in several
     * tables per page; without this every call issues the same EXISTS query.
     */
    private static ?bool $manuallyActiveExists = null;

    public static function forgetManuallyActiveCache(): void
    {
        self::$manuallyActiveExists = null;
    }

    protected $fillable = [
        'school_year_id',
        'quarter',
        'name',
        'start_date',
        'end_date',
        'grade_submission_deadline',
        'is_locked',
        'is_manually_set_active',
    ];

    protected $casts = [
        'quarter' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'grade_submission_deadline' => 'date',
        'is_locked' => 'boolean',
        'is_manually_set_active' => 'boolean',
    ];

    /**
     * Quarter name labels.
     */
    public const QUARTER_NAMES = [
        1 => 'First Quarter',
        2 => 'Second Quarter',
        3 => 'Third Quarter',
        4 => 'Fourth Quarter',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope to get the current quarter based on today's date or manual override.
     */
    public function scopeCurrent(Builder $query): Builder
    {
        $today = Carbon::today();

        return $query->where(function (Builder $query) use ($today) {
            $query->where('is_manually_set_active', true)
                ->orWhere(function (Builder $q) use ($today) {
                    $q->where('start_date', '<=', $today)
                        ->where('end_date', '>=', $today);
                });
        })->orderByDesc('is_manually_set_active');
    }

    /**
     * Scope to get the manually set active quarter.
     */
    public function scopeManuallyActive(Builder $query): Builder
    {
        return $query->where('is_manually_set_active', true);
    }

    /**
     * Scope to get quarters for the active school year.
     */
    public function scopeForActiveSchoolYear(Builder $query): Builder
    {
        return $query->whereHas('schoolYear', fn ($q) => $q->where('is_active', true));
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Check if this quarter is currently active (based on date or manual override).
     */
    public function isCurrent(): bool
    {
        if ($this->is_manually_set_active) {
            return true;
        }

        // Fallback for when no quarter is manually set as active
        if (self::$manuallyActiveExists ??= self::where('is_manually_set_active', true)->exists()) {
            return false;
        }

        $today = Carbon::today();

        return $today->between($this->start_date, $this->end_date);
    }

    /**
     * Check if this quarter has ended.
     */
    public function hasEnded(): bool
    {
        return Carbon::today()->gt($this->end_date);
    }

    /**
     * Check if this quarter hasn't started yet.
     */
    public function isPending(): bool
    {
        return Carbon::today()->lt($this->start_date);
    }

    /**
     * Check if the grade submission deadline has passed.
     */
    public function isSubmissionDeadlinePassed(): bool
    {
        if (! $this->grade_submission_deadline) {
            return false;
        }

        return Carbon::today()->gt($this->grade_submission_deadline);
    }

    /**
     * Get days remaining until quarter ends (or negative if ended).
     */
    public function daysRemaining(): int
    {
        return Carbon::today()->diffInDays($this->end_date, false);
    }

    /**
     * Get days remaining until submission deadline (or negative if passed).
     */
    public function daysUntilDeadline(): ?int
    {
        if (! $this->grade_submission_deadline) {
            return null;
        }

        return Carbon::today()->diffInDays($this->grade_submission_deadline, false);
    }

    /**
     * Check if this quarter is explicitly locked by an admin (is_locked = true).
     */
    public function isExplicitlyLocked(): bool
    {
        return $this->is_locked === true;
    }

    /**
     * Check if this quarter is explicitly unlocked by an admin (is_locked = false).
     */
    public function isExplicitlyUnlocked(): bool
    {
        return $this->is_locked === false;
    }

    /**
     * Get status label for display.
     */
    public function getStatusAttribute(): string
    {
        if ($this->is_manually_set_active) {
            return 'Active (Manual)';
        }
        if ($this->is_locked === true) {
            return 'Locked';
        }
        if ($this->isPending()) {
            return 'Upcoming';
        }
        if ($this->isCurrent()) {
            return 'Active';
        }

        return 'Ended';
    }

    /**
     * Get status badge class for display.
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'Active (Manual)' => 'bg-primary',
            'Locked' => 'bg-warning',
            'Upcoming' => 'bg-info',
            'Active' => 'bg-success',
            'Ended' => 'bg-secondary',
            default => 'bg-secondary',
        };
    }

    /**
     * Check if quarter dates overlap with another quarter in the same school year.
     */
    public static function findOverlapping(int $schoolYearId, $startDate, $endDate, ?int $excludeId = null): ?self
    {
        return static::query()
            ->where('school_year_id', $schoolYearId)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->tap(fn (Builder $query) => DateRange::whereOverlaps($query, 'start_date', 'end_date', Carbon::parse($startDate), Carbon::parse($endDate)))
            ->first();
    }

    /**
     * Validate that quarter dates are within the school year range.
     */
    public function isWithinSchoolYear(?SchoolYear $schoolYear = null): bool
    {
        $schoolYear = $schoolYear ?? $this->schoolYear;
        if (! $schoolYear) {
            return false;
        }

        return $this->start_date->gte($schoolYear->start_date)
            && $this->end_date->lte($schoolYear->end_date);
    }
}
