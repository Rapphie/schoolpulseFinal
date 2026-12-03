<?php

namespace App\Services\Report;

use Illuminate\Support\Collection;

/**
 * Facade over the report-family services.
 *
 * Kept as the single dependency for AdminReportController: each method
 * delegates to the service that owns that report family.
 */
class ReportAnalyticsService
{
    public function __construct(
        private readonly EnrollmentReportService $enrollment,
        private readonly AttendanceReportService $attendance,
        private readonly GradesReportService $grades,
        private readonly CumulativeReportService $cumulative,
    ) {}

    public function buildEnrollmentAnalyticsPayload(?int $schoolYearId, $selectedGrade): array
    {
        return $this->enrollment->buildEnrollmentAnalyticsPayload($schoolYearId, $selectedGrade);
    }

    public function getEnrolledStudentsData(?int $schoolYearId, $selectedGrade): array
    {
        return $this->enrollment->getEnrolledStudentsData($schoolYearId, $selectedGrade);
    }

    public function getSectionsData(?int $schoolYearId, $selectedGrade, string $mode = 'all'): array
    {
        return $this->enrollment->getSectionsData($schoolYearId, $selectedGrade, $mode);
    }

    public function getAttendanceRecordsData(?int $schoolYearId, ?int $gradeLevelId, ?int $classId, ?string $statusFilter): array
    {
        return $this->attendance->getAttendanceRecordsData($schoolYearId, $gradeLevelId, $classId, $statusFilter);
    }

    public function getGradeRecordsData(?int $schoolYearId, ?int $gradeLevelId, ?int $classId, ?string $filterType): array
    {
        return $this->grades->getGradeRecordsData($schoolYearId, $gradeLevelId, $classId, $filterType);
    }

    public function buildAttendanceAnalyticsPayload(?int $schoolYearId, ?int $gradeLevelId, ?int $classId): array
    {
        return $this->attendance->buildAttendanceAnalyticsPayload($schoolYearId, $gradeLevelId, $classId);
    }

    public function buildCumulativeAnalyticsPayload(?int $schoolYearId, ?int $gradeLevelId, ?int $classId): array
    {
        return $this->cumulative->buildCumulativeAnalyticsPayload($schoolYearId, $gradeLevelId, $classId);
    }

    public function buildEnrollmentSnapshot(?int $schoolYearId, ?int $gradeLevelId, ?int $classId): array
    {
        return $this->enrollment->buildEnrollmentSnapshot($schoolYearId, $gradeLevelId, $classId);
    }

    public function fetchClassesForSchoolYear(?int $schoolYearId): Collection
    {
        return $this->enrollment->fetchClassesForSchoolYear($schoolYearId);
    }

    public function buildGradesAnalyticsPayload(?int $schoolYearId, ?int $gradeLevelId, ?int $classId): array
    {
        return $this->grades->buildGradesAnalyticsPayload($schoolYearId, $gradeLevelId, $classId);
    }
}
