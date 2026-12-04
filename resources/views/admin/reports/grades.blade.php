@extends('base')

@section('title', 'Grades Analytics')

@push('styles')
    <style>
        .card-clickable {
            display: block;
            transition: transform 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .card-clickable:hover {
            transform: translateY(-3px);
        }

        .card-clickable:hover .card {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }

        .card-clickable .card-footer-link {
            opacity: 0.7;
            transition: opacity 0.15s ease-in-out;
        }

        .card-clickable:hover .card-footer-link {
            opacity: 1;
        }
    </style>
@endpush

@section('content')
    @php
        $summaryData = array_merge(
            [
                'average' => 0,
                'passing_rate' => 0,
                'highest' => 0,
                'lowest' => 0,
                'records' => 0,
            ],
            $summary ?? [],
        );

        $gradeDistributionData = $gradeDistribution ?? [];
        $quarterTrendData = array_merge(
            [
                'labels' => [],
                'averages' => [],
            ],
            $quarterTrend ?? [],
        );

        $gradeLevelBreakdownData = $gradeLevelBreakdown ?? [];
        $subjectLeaderboardData = $subjectLeaderboard ?? [];
        $studentLeaderboardData = $studentLeaderboard ?? [];
        $classLeaderboardData = $classLeaderboard ?? [];
        $classOptionsMapData = $classOptionsMap ?? [];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 mb-2 text-dark">Grades Analytics</h1>
            <p class="mb-1 text-muted">
                Active school year:
                <span class="fw-semibold text-primary">{{ $activeSchoolYear->name ?? 'Not set' }}</span>
            </p>
            <p class="mb-0 text-muted">
                Viewing data for:
                <span class="fw-semibold text-dark"
                    id="gradesViewingYearName">{{ $currentSchoolYear->name ?? 'Not set' }}</span>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-3 align-items-end">
            <div>
                <label for="gradesSchoolYearSelect" class="form-label small text-muted mb-1">School Year</label>
                <select class="form-select" id="gradesSchoolYearSelect">
                    @foreach ($schoolYears as $schoolYear)
                        <option value="{{ $schoolYear->id }}"
                            {{ $currentSchoolYear && $schoolYear->id === $currentSchoolYear->id ? 'selected' : '' }}>
                            {{ $schoolYear->name }}{{ $schoolYear->is_active ? ' (Active)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="gradesGradeSelect" class="form-label small text-muted mb-1">Grade Level</label>
                <select class="form-select" id="gradesGradeSelect">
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
                <label for="gradesClassSelect" class="form-label small text-muted mb-1">Class / Section</label>
                <select class="form-select" id="gradesClassSelect" data-selected-class="{{ $selectedClassId ?? '' }}"
                    @if (!$selectedGradeLevelId) disabled @endif>
                    <option value="">All Classes</option>
                </select>
                <small class="text-muted d-block mt-1" id="gradesClassSelectHelper">
                    {{ $selectedGradeLevelId ? 'Showing classes for the selected grade level.' : 'Select a grade level to enable the class filter.' }}
                </small>
            </div>
            <div class="text-muted small d-none" id="gradesLoader">
                <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                Updating...
            </div>
            <div>
                <a data-async-export href="{{ route('admin.reports.export.grades', ['school_year_id' => $currentSchoolYear?->id, 'grade_level_id' => $selectedGradeLevelId, 'class_id' => $selectedClassId]) }}"
                    class="btn btn-outline-primary" id="gradesExportBtn">
                    <i data-feather="download" class="me-1"></i> Export
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('admin.reports.grades.detail', ['type' => 'average', 'school_year_id' => $currentSchoolYear?->id, 'grade_level_id' => $selectedGradeLevelId, 'class_id' => $selectedClassId]) }}"
                class="text-decoration-none card-clickable" id="cardAverageLink">
                <div class="card border-left-primary shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Average Grade</div>
                        <div class="h4 mb-0 font-weight-bold text-dark" id="gradesAverageValue">
                            {{ number_format($summaryData['average'], 1) }}
                        </div>
                        <small class="text-muted">Across selected scope</small>
                        <div class="card-footer-link mt-2">
                            <span class="text-primary small">View Subject Analysis â†’</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('admin.reports.grades.detail', ['type' => 'passing', 'school_year_id' => $currentSchoolYear?->id, 'grade_level_id' => $selectedGradeLevelId, 'class_id' => $selectedClassId]) }}"
                class="text-decoration-none card-clickable" id="cardPassingLink">
                <div class="card border-left-success shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Passing Rate</div>
                        <div class="h4 mb-0 font-weight-bold text-dark" id="gradesPassingRate">
                            {{ number_format($summaryData['passing_rate'], 1) }}%
                        </div>
                        <small class="text-muted">Grades â‰¥ 75</small>
                        <div class="card-footer-link mt-2">
                            <span class="text-success small">View Passing Records â†’</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('admin.reports.grades.detail', ['type' => 'highest', 'school_year_id' => $currentSchoolYear?->id, 'grade_level_id' => $selectedGradeLevelId, 'class_id' => $selectedClassId]) }}"
                class="text-decoration-none card-clickable" id="cardHighestLink">
                <div class="card border-left-info shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Highest Grade</div>
                        <div class="h4 mb-0 font-weight-bold text-dark" id="gradesHighestValue">
                            {{ number_format($summaryData['highest'], 1) }}
                        </div>
                        <small class="text-muted">Best score recorded</small>
                        <div class="card-footer-link mt-2">
                            <span class="text-info small">View Top Performers â†’</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6">
            <a href="{{ route('admin.reports.grades.detail', ['type' => 'records', 'school_year_id' => $currentSchoolYear?->id, 'grade_level_id' => $selectedGradeLevelId, 'class_id' => $selectedClassId]) }}"
                class="text-decoration-none card-clickable" id="cardRecordsLink">
                <div class="card border-left-warning shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Records Evaluated</div>
                        <div class="h4 mb-0 font-weight-bold text-dark" id="gradesRecordsValue">
                            {{ number_format($summaryData['records']) }}
                        </div>
                        <small class="text-muted">Total grade entries</small>
                        <div class="card-footer-link mt-2">
                            <span class="text-warning small">View All Records â†’</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Quarterly Trend</h6>
                    <small class="text-muted">Average per grading period</small>
                </div>
                <div class="card-body">
                    <div class="position-relative" style="height: 260px;">
                        <canvas id="quarterTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Grade Distribution</h6>
                </div>
                <div class="card-body">
                    <div class="position-relative" style="height: 220px;">
                        <canvas id="gradeDistributionChart"></canvas>
                    </div>
                    <div class="mt-3" id="gradeDistributionList">
                        @if (empty($gradeDistributionData))
                            <p class="text-muted text-center mb-0">No grade data for the selected filters.</p>
                        @else
                            @foreach ($gradeDistributionData as $item)
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span>{{ $item['label'] }}</span>
                                    <span class="fw-semibold">{{ number_format($item['percentage'] ?? 0, 1) }}%</span>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Grade Level Breakdown</h6>
                </div>
                <div class="card-body">
                    <div class="position-relative" style="height: 260px;">
                        <canvas id="gradeLevelChart"></canvas>
                    </div>
                    <div class="mt-3" id="gradeLevelList">
                        @forelse ($gradeLevelBreakdownData as $row)
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span>{{ $row['label'] }}</span>
                                <span class="fw-semibold">{{ number_format($row['average'], 1) }}</span>
                            </div>
                        @empty
                            <p class="text-muted text-center mb-0">No grade level data yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Top Subjects</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th class="text-end">Avg Grade</th>
                                </tr>
                            </thead>
                            <tbody id="subjectLeaderboardBody">
                                @forelse ($subjectLeaderboardData as $subject)
                                    <tr>
                                        <td>{{ $subject['label'] }}</td>
                                        <td class="text-end">{{ number_format($subject['average'], 1) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center text-muted py-4">No subject data yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Top Students</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th class="text-end">Avg Grade</th>
                                </tr>
                            </thead>
                            <tbody id="studentLeaderboardBody">
                                @forelse ($studentLeaderboardData as $student)
                                    <tr>
                                        <td>{{ $student['label'] }}</td>
                                        <td class="text-end">{{ number_format($student['average'], 1) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center text-muted py-4">No student data yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Top Classes</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Class</th>
                                    <th class="text-end">Avg Grade</th>
                                </tr>
                            </thead>
                            <tbody id="classLeaderboardBody">
                                @forelse ($classLeaderboardData as $class)
                                    <tr>
                                        <td>{{ $class['label'] }}</td>
                                        <td class="text-end">{{ number_format($class['average'], 1) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center text-muted py-4">No class data yet.</td>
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
    'analyticsUrl' => route('admin.reports.grades'),
    'initialState' => [
        'summary' => $summaryData,
        'gradeDistribution' => $gradeDistributionData,
        'quarterTrend' => $quarterTrendData,
        'gradeLevelBreakdown' => $gradeLevelBreakdownData,
        'subjectLeaderboard' => $subjectLeaderboardData,
        'studentLeaderboard' => $studentLeaderboardData,
        'classLeaderboard' => $classLeaderboardData,
        'classOptionsMap' => $classOptionsMapData,
    ],
    'detailBaseUrl' => route('admin.reports.grades.detail', ['type' => '__TYPE__']),
    'exportBaseUrl' => route('admin.reports.export.grades'),
];
    @endphp
    <script type="application/json" id="grades-report-page-data">@json($pageData)</script>
    @vite('resources/js/pages/reports/grades.js')
@endpush
