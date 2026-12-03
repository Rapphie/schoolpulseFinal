<?php

namespace App\Services;

use App\Models\Schedule;
use Illuminate\Database\Eloquent\Builder;

/**
 * Detects overlapping schedules for a proposed day/time window.
 *
 * The same overlap rule previously lived in four controllers: two
 * schedules conflict when they share a day of the week and their time
 * windows intersect (existing start < new end AND existing end > new start).
 */
class ScheduleConflictService
{
    /**
     * Find a schedule for the given teacher that overlaps the proposed
     * window, across any class. Ignores a schedule id when updating.
     */
    public function findTeacherConflict(int $teacherId, array $days, string $startTime, string $endTime, ?int $ignoreScheduleId = null): ?Schedule
    {
        return Schedule::query()
            ->where('teacher_id', $teacherId)
            ->when($ignoreScheduleId, fn (Builder $query) => $query->where('id', '!=', $ignoreScheduleId))
            ->tap(fn (Builder $query) => $this->whereOverlaps($query, $days, $startTime, $endTime))
            ->with('class.section', 'subject')
            ->first();
    }

    /**
     * Find a schedule within the given class that overlaps the proposed
     * window. Ignores a schedule id when updating.
     */
    public function findClassConflict(int $classId, array $days, string $startTime, string $endTime, ?int $ignoreScheduleId = null): ?Schedule
    {
        return Schedule::query()
            ->where('class_id', $classId)
            ->when($ignoreScheduleId, fn (Builder $query) => $query->where('id', '!=', $ignoreScheduleId))
            ->tap(fn (Builder $query) => $this->whereOverlaps($query, $days, $startTime, $endTime))
            ->with('subject')
            ->first();
    }

    /**
     * Human description of a conflicting schedule, e.g.
     * "Mathematics (Mon, Tue) 8:00 AM - 9:00 AM (Class: St. Thomas)".
     */
    public function describeConflict(Schedule $conflict, string $context = ''): string
    {
        $days = $conflict->day_of_week;
        $dayLabel = is_array($days) ? implode(', ', $days) : (string) $days;

        $description = sprintf(
            '%s (%s) %s - %s',
            $conflict->subject?->name ?? 'Subject',
            $dayLabel,
            $conflict->start_time?->format('g:i A') ?? (string) $conflict->start_time,
            $conflict->end_time?->format('g:i A') ?? (string) $conflict->end_time,
        );

        if ($context !== '') {
            $description .= ' '.$context;
        }

        return $description;
    }

    /**
     * Apply the shared overlap conditions: any shared day of the week and
     * an intersecting time window.
     */
    private function whereOverlaps(Builder $query, array $days, string $startTime, string $endTime): void
    {
        $query->where(function (Builder $dayQuery) use ($days) {
            foreach (array_values($days) as $index => $day) {
                if ($index === 0) {
                    $dayQuery->whereJsonContains('day_of_week', $day);
                } else {
                    $dayQuery->orWhereJsonContains('day_of_week', $day);
                }
            }
        });

        $query->where(function (Builder $timeQuery) use ($startTime, $endTime) {
            // Overlap: existing start < new end AND existing end > new start.
            $timeQuery->whereTime('start_time', '<', $endTime)
                ->whereTime('end_time', '>', $startTime);
        });
    }
}
