@extends('base')

@section('title', 'Attendance Analytics')

@section('content')
    @php
        $summary = array_merge(
            [
                'total_records' => 0,
                'present' => 0,
                'absent' => 0,
                'late' => 0,
                'present_rate' => 0,
                'absence_rate' => 0,
                'late_rate' => 0,
            ],
            $attendanceSummary ?? [],
        );

        $todaySnapshotData = array_merge(
            [
                'date' => now()->format('M d, Y'),
                'present' => 0,
                'absent' => 0,
                'late' => 0,
                'total' => 0,
            ],
            $todaySnapshot ?? [],
        );

        $statusDistributionData = $statusDistribution ?? [];
        $monthlyTrendData = array_merge(
            [
                'labels' => [],
                'present' => [],
                'absent' => [],
                'late' => [],
            ],
            $monthlyTrend ?? [],
        );

        $dailySparklineData = array_merge(
            [
                'labels' => [],
                'present' => [],
                'absent' => [],
                'attendance_rate' => [],
            ],
            $dailySparkline ?? [],
        );

        $classLeaderboardData = $classLeaderboard ?? [];
        $classOptionsMapData = $classOptionsMap ?? [];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 mb-2 text-dark">Attendance Analytics</h1>
            <p class="mb-1 text-muted">
                Active school year:
                <span class="fw-semibold text-primary">{{ $activeSchoolYear->name ?? 'Not set' }}</span>
            </p>
            <p class="mb-0 text-muted">
                Viewing data for:
                <span class="fw-semibold text-dark"
                    id="attendanceViewingYearName">{{ $currentSchoolYear->name ?? 'Not set' }}</span>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-3 align-items-end">
            <div>
                <label for="attendanceSchoolYearSelect" class="form-label small text-muted mb-1">School Year</label>
                <select class="form-select" id="attendanceSchoolYearSelect">
                    @foreach ($schoolYears as $schoolYear)
                        <option value="{{ $schoolYear->id }}"
                            {{ $currentSchoolYear && $schoolYear->id === $currentSchoolYear->id ? 'selected' : '' }}>
                            {{ $schoolYear->name }}{{ $schoolYear->is_active ? ' (Active)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="attendanceGradeSelect" class="form-label small text-muted mb-1">Grade Level</label>
                <select class="form-select" id="attendanceGradeSelect">
                    <option value="">All Grade Levels</option>
                    @foreach ($gradeLevels as $gradeLevel)
                        <option value="{{ $gradeLevel->id }}"
                            {{ $selectedGradeLevelId && $gradeLevel->id === (int) $selectedGradeLevelId ? 'selected' : '' }}>
                            {{ $gradeLevel->name ?? 'Grade ' . $gradeLevel->level }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="attendanceClassSelect" class="form-label small text-muted mb-1">Class / Section</label>
                <select class="form-select" id="attendanceClassSelect" data-selected-class="{{ $selectedClassId ?? '' }}"
                    @if (!$selectedGradeLevelId) disabled @endif>
                    <option value="">All Classes</option>
                </select>
                <small class="text-muted d-block mt-1" id="classSelectHelper">
                    {{ $selectedGradeLevelId ? 'Showing classes for the selected grade level.' : 'Select a grade level to enable the class filter.' }}
                </small>
            </div>
            <div>
                <label class="form-label small text-muted mb-1">&nbsp;</label>
                <a class="btn btn-outline-primary d-block" id="attendanceExportLink" data-async-export
                    href="{{ route('admin.reports.export.attendance', ['school_year_id' => $currentSchoolYear?->id, 'grade_level_id' => $selectedGradeLevelId, 'class_id' => $selectedClassId]) }}">
                    <i data-feather="download"></i> Export
                </a>
            </div>
            <div class="text-muted small d-none" id="attendanceLoader">
                <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                Updating...
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('admin.reports.attendance.detail', ['type' => 'present', 'school_year_id' => $currentSchoolYear?->id, 'grade_level_id' => $selectedGradeLevelId, 'class_id' => $selectedClassId]) }}"
                class="text-decoration-none card-link-wrapper" id="cardAttendanceRate" data-type="present">
                <div class="card border-left-success shadow-sm h-100 card-clickable">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Attendance Rate</div>
                        <div class="h4 mb-0 font-weight-bold text-dark" id="attendanceRateValue">
                            {{ number_format($summary['present_rate'], 1) }}%
                        </div>
                        <small class="text-muted">Present Ã· total sessions</small>
                    </div>
                    <div class="card-footer bg-transparent border-0 text-center py-2">
                        <small class="text-success"><i data-feather="arrow-right" class="feather-sm"></i> View
                            Details</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('admin.reports.attendance.detail', ['type' => 'records', 'school_year_id' => $currentSchoolYear?->id, 'grade_level_id' => $selectedGradeLevelId, 'class_id' => $selectedClassId]) }}"
                class="text-decoration-none card-link-wrapper" id="cardSessions" data-type="records">
                <div class="card border-left-primary shadow-sm h-100 card-clickable">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Sessions Logged</div>
                        <div class="h4 mb-0 font-weight-bold text-dark" id="attendanceSessionsValue">
                            {{ number_format($summary['total_records']) }}
                        </div>
                        <small class="text-muted">Across current filters</small>
                    </div>
                    <div class="card-footer bg-transparent border-0 text-center py-2">
                        <small class="text-primary"><i data-feather="arrow-right" class="feather-sm"></i> View
                            Details</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('admin.reports.attendance.detail', ['type' => 'present', 'school_year_id' => $currentSchoolYear?->id, 'grade_level_id' => $selectedGradeLevelId, 'class_id' => $selectedClassId]) }}"
                class="text-decoration-none card-link-wrapper" id="cardPresent" data-type="present">
                <div class="card border-left-info shadow-sm h-100 card-clickable">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Present</div>
                        <div class="h4 mb-0 font-weight-bold text-dark" id="attendancePresentValue">
                            {{ number_format($summary['present']) }}
                        </div>
                        <small class="text-muted">{{ number_format($summary['present_rate'], 1) }}% of sessions</small>
                    </div>
                    <div class="card-footer bg-transparent border-0 text-center py-2">
                        <small class="text-info"><i data-feather="arrow-right" class="feather-sm"></i> View Details</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('admin.reports.attendance.detail', ['type' => 'absent', 'school_year_id' => $currentSchoolYear?->id, 'grade_level_id' => $selectedGradeLevelId, 'class_id' => $selectedClassId]) }}"
                class="text-decoration-none card-link-wrapper" id="cardAbsent" data-type="absent">
                <div class="card border-left-danger shadow-sm h-100 card-clickable">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Absences</div>
                        <div class="h4 mb-0 font-weight-bold text-dark" id="attendanceAbsentValue">
                            {{ number_format($summary['absent']) }}
                        </div>
                        <small class="text-muted">{{ number_format($summary['absence_rate'], 1) }}% of sessions</small>
                    </div>
                    <div class="card-footer bg-transparent border-0 text-center py-2">
                        <small class="text-danger"><i data-feather="arrow-right" class="feather-sm"></i> View
                            Details</small>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <a href="{{ route('admin.reports.attendance.detail', ['type' => 'late', 'school_year_id' => $currentSchoolYear?->id, 'grade_level_id' => $selectedGradeLevelId, 'class_id' => $selectedClassId]) }}"
                class="text-decoration-none card-link-wrapper" id="cardLate" data-type="late">
                <div class="card shadow-sm h-100 card-clickable">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Late Arrivals</div>
                                <div class="h4 mb-0 font-weight-bold text-dark" id="attendanceLateValue">
                                    {{ number_format($summary['late']) }}
                                </div>
                            </div>
                            <span class="badge bg-warning text-dark" id="attendanceLateRate">
                                {{ number_format($summary['late_rate'], 1) }}%
                            </span>
                        </div>
                        <p class="mb-0 text-muted small">Share of sessions tagged as late across the selected scope.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 text-center py-2">
                        <small class="text-warning"><i data-feather="arrow-right" class="feather-sm"></i> View
                            Details</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Today's Snapshot</div>
                            <div class="h4 mb-0 font-weight-bold text-dark" id="todaySnapshotDate">
                                {{ $todaySnapshotData['date'] }}
                            </div>
                        </div>
                        <span class="badge bg-light text-muted">Live</span>
                    </div>
                    <div class="d-flex gap-3 flex-wrap">
                        <div>
                            <div class="text-muted text-uppercase small">Present</div>
                            <div class="h5 mb-0" id="todayPresentValue">
                                {{ number_format($todaySnapshotData['present']) }}
                            </div>
                        </div>
                        <div>
                            <div class="text-muted text-uppercase small">Absent</div>
                            <div class="h5 mb-0 text-danger" id="todayAbsentValue">
                                {{ number_format($todaySnapshotData['absent']) }}</div>
                        </div>
                        <div>
                            <div class="text-muted text-uppercase small">Late</div>
                            <div class="h5 mb-0 text-warning" id="todayLateValue">
                                {{ number_format($todaySnapshotData['late']) }}</div>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-2">Captured from records logged today.</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Monthly Attendance Trend</h6>
                </div>
                <div class="card-body">
                    <div class="position-relative" style="height: 260px;">
                        <canvas id="monthlyAttendanceChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Status Distribution</h6>
                </div>
                <div class="card-body">
                    <div class="position-relative" style="height: 220px;">
                        <canvas id="statusDistributionChart"></canvas>
                    </div>
                    <div class="mt-3" id="statusDistributionList">
                        @if (empty($statusDistributionData))
                            <p class="text-muted text-center mb-0">No attendance data for the selected filters.</p>
                        @else
                            @foreach ($statusDistributionData as $item)
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span>{{ ucfirst($item['label'] ?? $item['status']) }}</span>
                                    <span class="fw-semibold">{{ number_format($item['percentage'] ?? 0, 1) }}%</span>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Presence Rate</h6>
                    <small class="text-muted">Last 14 school days</small>
                </div>
                <div class="card-body">
                    <div id="dailyChartEmpty"
                        class="text-muted text-center py-4 {{ empty($dailySparklineData['labels']) ? '' : 'd-none' }}">
                        No attendance data for the selected filters.
                    </div>
                    <div class="position-relative" style="height: 220px;">
                        <canvas id="dailyAttendanceChart"
                            class="{{ empty($dailySparklineData['labels']) ? 'd-none' : '' }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Class Attendance Leaders</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 45%">Class</th>
                                    <th style="width: 20%">Attend. Rate</th>
                                    <th style="width: 15%">Present</th>
                                    <th style="width: 20%">Absent</th>
                                </tr>
                            </thead>
                            <tbody id="classLeaderboardBody">
                                @forelse ($classLeaderboardData as $row)
                                    <tr>
                                        <td>{{ $row['label'] }}</td>
                                        <td>{{ number_format($row['attendance_rate'], 1) }}%</td>
                                        <td>{{ number_format($row['present']) }}</td>
                                        <td>{{ number_format($row['absent']) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">No class-level data yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @php
        $pageData = [
    'analyticsUrl' => route('admin.reports.attendance'),
    'initialState' => [
        'summary' => $summary,
        'statusDistribution' => $statusDistributionData,
        'monthlyTrend' => $monthlyTrendData,
        'dailySparkline' => $dailySparklineData,
        'classLeaderboard' => $classLeaderboardData,
        'todaySnapshot' => $todaySnapshotData,
        'classOptionsMap' => $classOptionsMapData,
    ],
    'detailBaseUrl' => route('admin.reports.attendance.detail', ['type' => '__TYPE__']),
    'exportBaseUrl' => route('admin.reports.export.attendance'),
];
    @endphp
    <script type="application/json" id="attendance-report-page-data">@json($pageData)</script>
    @vite('resources/js/pages/reports/attendance.js')
@endpush

@push('styles')
    <style>
        .card-clickable {
            transition: all 0.2s ease-in-out;
            cursor: pointer;
        }

        .card-clickable:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }

        .card-link-wrapper:hover .card-footer small {
            text-decoration: underline;
        }

        .card-clickable .card-footer {
            opacity: 0.7;
            transition: opacity 0.2s ease-in-out;
        }

        .card-clickable:hover .card-footer {
            opacity: 1;
        }
    </style>
@endpush
