@extends('base')
@section('title', 'Admin - Dashboard')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 mb-1 fw-bold text-dark">Welcome back, {{ Auth::user()->first_name }}</h2>
            <p class="text-muted mb-0">Here's what's happening with your school today</p>
        </div>
    </div>

    {{-- School Year Warnings Section --}}
    @php
        $warnings = [];
        $today = \Carbon\Carbon::today();

        // Check if no school year exists
        if ($schoolYears->isEmpty()) {
            $warnings[] = [
                'type' => 'danger',
                'icon' => 'alert-circle',
                'title' => 'No School Year Setup',
                'message' => 'There are no school years configured in the system. Please add a school year to begin.',
                'action' => 'addSchoolYearModal',
                'actionText' => 'Add School Year',
            ];
        } else {
            // Check if no real globally active school year
            if (!$realActiveSchoolYear || !$realActiveSchoolYear->is_active) {
                $warnings[] = [
                    'type' => 'warning',
                    'icon' => 'alert-triangle',
                    'title' => 'No Active School Year',
                    'message' =>
                        'No school year is currently set as active. Please activate a school year to enable full system functionality.',
                    'action' => null,
                    'actionText' => null,
                ];
            } elseif (($viewSchoolYearId ?? null) && $activeSchoolYear && $realActiveSchoolYear && $activeSchoolYear->id !== $realActiveSchoolYear->id) {
                $warnings[] = [
                    'type' => 'info',
                    'icon' => 'eye',
                    'title' => 'Admin View Mode Enabled',
                    'message' =>
                        "You are viewing \"{$activeSchoolYear->name}\" for this session only. The real active school year for all users remains \"{$realActiveSchoolYear->name}\".",
                    'action' => null,
                    'actionText' => null,
                ];
            } elseif ($activeSchoolYear) {
                // Check if active school year is not within current date range
                $isWithinDateRange = $today->between($activeSchoolYear->start_date, $activeSchoolYear->end_date);

                if (!$isWithinDateRange) {
                    if ($today->lt($activeSchoolYear->start_date)) {
                        $daysUntilStart = $today->diffInDays($activeSchoolYear->start_date);
                        $warnings[] = [
                            'type' => 'info',
                            'icon' => 'clock',
                            'title' => 'School Year Not Yet Started',
                            'message' =>
                                "The active school year \"{$activeSchoolYear->name}\" hasn't started yet. It begins on " .
                                $activeSchoolYear->start_date->format('F j, Y') .
                                " ({$daysUntilStart} days from now).",
                            'action' => null,
                            'actionText' => null,
                        ];
                    } else {
                        $daysPastEnd = $today->diffInDays($activeSchoolYear->end_date);
                        $warnings[] = [
                            'type' => 'danger',
                            'icon' => 'alert-octagon',
                            'title' => 'School Year Has Ended',
                            'message' =>
                                "The active school year \"{$activeSchoolYear->name}\" ended on " .
                                $activeSchoolYear->end_date->format('F j, Y') .
                                " ({$daysPastEnd} days ago). Please set up a new school year or update the current one.",
                            'action' => 'addSchoolYearModal',
                            'actionText' => 'Add New School Year',
                        ];
                    }
                } else {
                    // Check if school year is ending soon (within 30 days)
                    $daysUntilEnd = $today->diffInDays($activeSchoolYear->end_date, false);
                    if ($daysUntilEnd >= 0 && $daysUntilEnd <= 30) {
                        $warnings[] = [
                            'type' => 'warning',
                            'icon' => 'calendar',
                            'title' => 'School Year Ending Soon',
                            'message' =>
                                "The current school year \"{$activeSchoolYear->name}\" will end on " .
                                $activeSchoolYear->end_date->format('F j, Y') .
                                ". Only {$daysUntilEnd} days remaining. Consider preparing for the next school year.",
                            'action' => 'addSchoolYearModal',
                            'actionText' => 'Prepare Next School Year',
                        ];
                    }
                }

                // Check if no quarters are set up
                $quartersCount = $activeSchoolYear->quarters()->count();
                if ($quartersCount === 0) {
                    $warnings[] = [
                        'type' => 'warning',
                        'icon' => 'layers',
                        'title' => 'No Quarters Configured',
                        'message' => "The active school year \"{$activeSchoolYear->name}\" has no quarters set up. Quarter configuration is required for grade management.",
                        'action' => 'quartersModal' . $activeSchoolYear->id,
                        'actionText' => 'Set Up Quarters',
                    ];
                } else {
                    // Check current quarter status
                    $currentQuarter = $activeSchoolYear
                        ->quarters()
                        ->where('start_date', '<=', $today)
                        ->where('end_date', '>=', $today)
                        ->first();

                    if ($currentQuarter) {
                        // Check if quarter is ending soon (within 14 days)
                        $quarterDaysRemaining = $currentQuarter->daysRemaining();
                        if ($quarterDaysRemaining >= 0 && $quarterDaysRemaining <= 14) {
                            $warnings[] = [
                                'type' => 'warning',
                                'icon' => 'clock',
                                'title' => 'Quarter Ending Soon',
                                'message' =>
                                    "{$currentQuarter->name} will end on " .
                                    $currentQuarter->end_date->format('F j, Y') .
                                    ". Only {$quarterDaysRemaining} days remaining. Ensure all grades are submitted before the deadline.",
                                'action' => null,
                                'actionText' => null,
                            ];
                        }

                        // Check if grade submission deadline is approaching
                        if ($currentQuarter->grade_submission_deadline) {
                            $daysUntilDeadline = $currentQuarter->daysUntilDeadline();
                            if ($daysUntilDeadline !== null && $daysUntilDeadline >= 0 && $daysUntilDeadline <= 7) {
                                $warnings[] = [
                                    'type' => 'warning',
                                    'icon' => 'edit-3',
                                    'title' => 'Grade Submission Deadline Approaching',
                                    'message' =>
                                        "The grade submission deadline for {$currentQuarter->name} is on " .
                                        $currentQuarter->grade_submission_deadline->format('F j, Y') .
                                        ". Only {$daysUntilDeadline} days remaining.",
                                    'action' => null,
                                    'actionText' => null,
                                ];
                            } elseif ($daysUntilDeadline !== null && $daysUntilDeadline < 0) {
                                $daysPassed = abs($daysUntilDeadline);
                                $warnings[] = [
                                    'type' => 'danger',
                                    'icon' => 'alert-circle',
                                    'title' => 'Grade Submission Deadline Passed',
                                    'message' =>
                                        "The grade submission deadline for {$currentQuarter->name} was " .
                                        $currentQuarter->grade_submission_deadline->format('F j, Y') .
                                        " ({$daysPassed} days ago).",
                                    'action' => null,
                                    'actionText' => null,
                                ];
                            }
                        }
                    } else {
                        // No current quarter - check if we're between quarters or before/after all quarters
                $nextQuarter = $activeSchoolYear
                    ->quarters()
                    ->where('start_date', '>', $today)
                    ->orderBy('start_date', 'asc')
                    ->first();

                $lastQuarter = $activeSchoolYear
                    ->quarters()
                    ->where('end_date', '<', $today)
                    ->orderBy('end_date', 'desc')
                    ->first();

                if ($nextQuarter && $lastQuarter) {
                    // Between quarters
                    $daysUntilNextQuarter = $today->diffInDays($nextQuarter->start_date);
                    $warnings[] = [
                        'type' => 'info',
                        'icon' => 'pause-circle',
                        'title' => 'Between Quarters',
                        'message' =>
                            "{$lastQuarter->name} has ended. {$nextQuarter->name} will begin on " .
                            $nextQuarter->start_date->format('F j, Y') .
                            " ({$daysUntilNextQuarter} days from now).",
                        'action' => null,
                        'actionText' => null,
                    ];
                } elseif ($lastQuarter && !$nextQuarter) {
                    // All quarters have ended
                    $warnings[] = [
                        'type' => 'warning',
                        'icon' => 'check-square',
                        'title' => 'All Quarters Completed',
                        'message' =>
                            "All quarters for the current school year have ended. The last quarter ({$lastQuarter->name}) ended on " .
                            $lastQuarter->end_date->format('F j, Y') .
                            '.',
                        'action' => null,
                        'actionText' => null,
                    ];
                }
            }

            // Check if quarters are incomplete (less than 4)
            if ($quartersCount > 0 && $quartersCount < 4) {
                $warnings[] = [
                    'type' => 'info',
                    'icon' => 'info',
                    'title' => 'Incomplete Quarter Setup',
                    'message' => "Only {$quartersCount} out of 4 quarters are configured for the current school year. Consider adding the remaining quarters.",
                    'action' => 'quartersModal' . $activeSchoolYear->id,
                    'actionText' => 'Manage Quarters',
                        ];
                    }
                }
            }
        }
    @endphp

    @if (count($warnings) > 0)
        <div class="row mb-4">
            <div class="col-12">
                @foreach ($warnings as $warning)
                    <div class="alert alert-{{ $warning['type'] }} alert-dismissible fade show d-flex align-items-start shadow-sm mb-3"
                        role="alert">
                        <i data-feather="{{ $warning['icon'] }}" class="me-3 flex-shrink-0"
                            style="width: 24px; height: 24px;"></i>
                        <div class="flex-grow-1">
                            <strong>{{ $warning['title'] }}</strong>
                            <p class="mb-0 mt-1">{{ $warning['message'] }}</p>
                        </div>
                        @if ($warning['action'])
                            <button type="button" class="btn btn-sm btn-{{ $warning['type'] }} ms-3 flex-shrink-0"
                                data-bs-toggle="modal" data-bs-target="#{{ $warning['action'] }}">
                                {{ $warning['actionText'] }}
                            </button>
                        @endif
                        <button type="button" class="btn-close ms-2" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-12 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">School Year Management</h5>
                    <button class="btn btn-sm btn-primary d-flex align-items-center" data-bs-toggle="modal"
                        data-bs-target="#addSchoolYearModal">
                        <i data-feather="plus" class="feather-sm me-1"></i> Add School Year
                    </button>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card h-100 border-0 bg-soft-primary">
                                <div class="card-body">
                                    @if ($activeSchoolYear)
                                        <h6 class="text-primary fw-bold">
                                            {{ ($viewSchoolYearId ?? null) ? 'Viewed School Year' : 'Current School Year' }}
                                        </h6>
                                        <h3 id="currentSchoolYear">{{ $activeSchoolYear->name }}</h3>
                                        <p class="mb-2">
                                            Status:
                                            @if (($viewSchoolYearId ?? null))
                                                <span class="badge bg-warning text-dark">Viewing (Admin Session)</span>
                                            @else
                                                <span class="badge bg-success">Active</span>
                                            @endif
                                        </p>
                                        <p class="mb-2">Duration:
                                            {{ \Carbon\Carbon::parse($activeSchoolYear->start_date)->format('F j, Y') }}
                                            -
                                            {{ \Carbon\Carbon::parse($activeSchoolYear->end_date)->format('F j, Y') }}
                                        </p>
                                        @php
                                            $currentQuarter = $activeSchoolYear
                                                ->quarters()
                                                ->where('start_date', '<=', now())
                                                ->where('end_date', '>=', now())
                                                ->first();
                                        @endphp
                                        @if ($currentQuarter)
                                            <p class="mb-0">
                                                <span class="badge bg-primary">{{ $currentQuarter->name }}</span>
                                                @if ($currentQuarter->daysRemaining() <= 14 && $currentQuarter->daysRemaining() >= 0)
                                                    <small
                                                        class="text-warning ms-1">({{ $currentQuarter->daysRemaining() }}
                                                        days left)</small>
                                                @endif
                                            </p>
                                        @elseif ($activeSchoolYear->quarters()->count() === 0)
                                            <p class="mb-0">
                                                <button type="button" class="btn btn-sm btn-warning text-white"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#quartersModal{{ $activeSchoolYear->id }}">
                                                    <i data-feather="alert-circle" class="feather-sm me-1"></i> Set Up
                                                    Quarters
                                                </button>
                                            </p>
                                        @endif
                                    @else
                                        <h6>No Active School Year</h6>
                                    @endif

                                </div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <h6 class="fw-bold mb-3">School Year Timeline</h6>
                            <div class="position-relative" id="schoolYearTimeline" style="height: 100px;">
                                <div class="text-center py-2 d-none">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle" id="schoolYearsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>School Year</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Quarters</th>
                                    <th>Status</th>
                                    <th>Promotion</th>
                                    <th width="250">Action</th>
                                </tr>
                            </thead>
                            <tbody id="schoolYearTableBody">
                                @forelse ($schoolYears as $year)
                                    {{-- The loop here ONLY contains the table row <tr> --}}
                                    <tr>
                                        <td>{{ $year->name }}</td>
                                        <td>{{ \Carbon\Carbon::parse($year->start_date)->format('F j, Y') }}</td>
                                        <td>{{ \Carbon\Carbon::parse($year->end_date)->format('F j, Y') }}</td>
                                        <td>
                                            @php
                                                $quartersQuery = $year->quarters();
                                                $quarterCount = $quartersQuery->count();
                                                $currentQuarter = $quartersQuery
                                                    ->where('start_date', '<=', now())
                                                    ->where('end_date', '>=', now())
                                                    ->first();
                                            @endphp
                                            @if ($currentQuarter)
                                                <span class="badge bg-success">{{ $currentQuarter->quarter }}/4</span>
                                            @elseif ($quarterCount === 4)
                                                <span class="badge bg-success">4/4</span>
                                            @elseif ($quarterCount > 0)
                                                <span class="badge bg-warning">{{ $quarterCount }}/4</span>
                                            @else
                                                <span class="badge bg-secondary">Not Set</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($year->is_active)
                                                <span class="badge bg-success">Active</span>
                                            @elseif (($viewSchoolYearId ?? null) === $year->id)
                                                <span class="badge bg-warning text-dark">Viewing (Admin)</span>
                                            @else
                                                <span class="badge bg-secondary">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            <form method="POST"
                                                action="{{ route('admin.school-year.toggle-promotion', $year->id) }}"
                                                class="d-inline">
                                                @csrf
@if ($year->is_promotion_open)
<button type="submit" class="btn btn-sm btn-success"
    data-bs-toggle="tooltip"
    title="Promotion enrollment is OPEN. Teachers can now enroll returning students from this year into the next grade level. Click to close.">
    <i data-feather="unlock" class="feather-sm me-1"></i> Open
</button>
@elseif ($year->canOpenPromotion())
<button type="submit" class="btn btn-sm btn-outline-warning"
    data-bs-toggle="tooltip" title="Promotion enrollment is CLOSED. Click to open and allow teachers to promote returning students to the next grade level.&#10;&#10;Only available after school year ends ({{ $year->end_date->format('M d, Y') }}).&#10;&#10;Effects:&#10;- Teachers can see returning students from this year&#10;- Enrollment will advance students to next grade level&#10;- Student profiles auto-marked as 'promoted'&#10;&#10;Click to enable promotion enrollment">
    <i data-feather="lock" class="feather-sm me-1"></i> Closed
</button>
@else
<span class="badge bg-light text-muted" data-bs-toggle="tooltip"
    title="Promotion enrollment unavailable.&#10;&#10;This school year must end ({{ $year->end_date->format('M d, Y') }}) before promotion can be opened.&#10;&#10;Available {{ $year->end_date->diffForHumans() }}">
    <i data-feather="clock" class="feather-sm me-1"></i> Not Yet
</span>
@endif
                                            </form>
                                        </td>
                                        <td>

                                            <a href="#" data-bs-toggle="modal"
                                                data-bs-target="#editSchoolYearModal{{ $year->id }}"
                                                class="btn btn-sm btn-primary">
                                                Edit
                                            </a>
                                            <button class="btn btn-sm btn-danger delete-year-btn" data-bs-toggle="modal"
                                                data-bs-target="#deleteSchoolYearModal"
                                                data-year-id="{{ $year->id }}">Delete</button>
                                            <button class="btn btn-sm btn-secondary" data-bs-toggle="modal"
                                                data-bs-target="#quartersModal{{ $year->id }}"
                                                title="Manage Quarters">
                                                Quarters
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No school years found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm hover-lift">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="bg-soft-primary rounded p-2">
                            <i data-feather="users" class="text-primary"></i>
                        </div>
                        <span class="badge bg-soft-primary text-primary" data-bs-toggle="tooltip"
                            title="Current school year">
                            <i data-feather="trending-up" class="feather-sm"></i> Active
                        </span>
                    </div>
                    <h3 class="mb-1 fw-bold">{{ number_format($enrolledStudents) }}</h3>
                    <p class="text-muted mb-2">Enrolled Students</p>
                    @if (isset($recentEnrolledStudents) && $recentEnrolledStudents > 0)
                        <small class="text-success"><i data-feather="arrow-up" class="feather-sm"></i>
                            +{{ $recentEnrolledStudents }} this year</small>
                    @else
                        <small class="text-muted">Total enrolled students</small>
                    @endif
                    <div class="progress mt-3" style="height: 4px;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: 100%" aria-valuenow="100"
                            aria-valuemin="0" aria-valuemax="100" aria-label="Enrolled students"
                            aria-valuetext="{{ number_format($enrolledStudents) }} students"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm hover-lift">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="bg-soft-success rounded p-2">
                            <i data-feather="user-check" class="text-success"></i>
                        </div>
                        @if (isset($teacherStudentRatio))
                            <span class="badge bg-soft-success text-success" data-bs-toggle="tooltip"
                                title="Student-Teacher Ratio">
                                1:{{ $teacherStudentRatio }}
                            </span>
                        @endif
                    </div>
                    <h3 class="mb-1 fw-bold">{{ number_format($teacherCount) }}</h3>
                    <p class="text-muted mb-2">Teaching Staff</p>
                    <small class="text-muted">Active teachers</small>
                    <div class="progress mt-3" style="height: 4px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: 100%" aria-valuenow="100"
                            aria-valuemin="0" aria-valuemax="100" aria-label="Teaching staff"
                            aria-valuetext="{{ number_format($teacherCount) }} teachers"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm hover-lift">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="bg-soft-warning rounded p-2">
                            <i data-feather="book-open" class="text-warning"></i>
                        </div>
                        @if (isset($averageClassSize))
                            <span class="badge bg-soft-warning text-warning" data-bs-toggle="tooltip"
                                title="Average students per class">
                                Avg: {{ $averageClassSize }}
                            </span>
                        @endif
                    </div>
                    <h3 class="mb-1 fw-bold">{{ number_format($sectionCount) }}</h3>
                    <p class="text-muted mb-2">Active Classes</p>
                    <small class="text-muted">Across all grade levels</small>
                    <div class="progress mt-3" style="height: 4px;">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: 100%" aria-valuenow="100"
                            aria-valuemin="0" aria-valuemax="100" aria-label="Active classes"
                            aria-valuetext="{{ number_format($sectionCount) }} classes"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm hover-lift">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="bg-soft-info rounded p-2">
                            <i data-feather="check-circle" class="text-info"></i>
                        </div>
                        @if (isset($attendancePercentage))
                            <span class="badge bg-soft-info text-info" data-bs-toggle="tooltip" title="Attendance rate">
                                {{ number_format($attendancePercentage, 1) }}%
                            </span>
                        @endif
                    </div>
                    <h3 class="mb-1 fw-bold">{{ number_format($todaysAttendance) }}</h3>
                    <p class="text-muted mb-2">Present Today</p>
                    @if (isset($absentToday))
                        <small class="text-danger"><i data-feather="user-x" class="feather-sm"></i> {{ $absentToday }}
                            absent</small>
                    @endif
                    <div class="progress mt-3" style="height: 4px;">
                        <div class="progress-bar bg-info" role="progressbar"
                            style="width: {{ $attendancePercentage ?? 0 }}%"
                            aria-valuenow="{{ $attendancePercentage ?? 0 }}" aria-valuemin="0" aria-valuemax="100"
                            aria-label="Today's attendance rate"
                            aria-valuetext="{{ number_format($attendancePercentage ?? 0, 1) }} percent">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Available Slots Per Grade Level --}}
    @if (isset($slotsPerGrade) && $slotsPerGrade->count() > 0)
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold">Available Slots Per Grade Level</h5>
                        <span class="badge bg-soft-primary text-primary">
                            Total Available: {{ $slotsPerGrade->sum('available') }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            @foreach ($slotsPerGrade as $grade)
                                @php
                                    $fillPercent =
                                        $grade['total_capacity'] > 0
                                            ? round(($grade['enrolled'] / $grade['total_capacity']) * 100)
                                            : 0;
                                    $barColor =
                                        $fillPercent >= 95 ? 'danger' : ($fillPercent >= 80 ? 'warning' : 'success');
                                @endphp
                                <div class="col-md-4 col-lg-2">
                                    <div class="card border h-100">
                                        <div class="card-body text-center py-3">
                                            <h6 class="fw-bold text-muted mb-1">{{ $grade['name'] }}</h6>
                                            <h3 class="fw-bold text-{{ $barColor }} mb-1">{{ $grade['available'] }}
                                            </h3>
                                            <small class="text-muted d-block">slots remaining</small>
                                            <div class="progress mt-2" style="height: 6px;">
                                                <div class="progress-bar bg-{{ $barColor }}" role="progressbar"
                                                    style="width: {{ $fillPercent }}%"
                                                    aria-valuenow="{{ $fillPercent }}" aria-valuemin="0"
                                                    aria-valuemax="100">
                                                </div>
                                            </div>
                                            <small class="text-muted mt-1 d-block">
                                                {{ $grade['enrolled'] }}/{{ $grade['total_capacity'] }} enrolled
                                                ({{ $grade['class_count'] }}
                                                {{ Str::plural('class', $grade['class_count']) }})
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Student Enrollment Trends</h5>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-soft-primary text-primary">Total: <span
                                id="totalEnrollment">{{ number_format($enrolledStudents) }}</span></span>
                    </div>
                </div>
                <div class="card-body">
                    <div id="enrollmentChart" style="height: 300px;">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-3 flex-wrap">
                        <div class="small text-muted">Enrollment trends across school years</div>
                        <div class="d-flex gap-3 flex-wrap" id="enrollmentLegend">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary rounded-circle me-1" style="width: 10px; height: 10px;"></div>
                                <span class="small">Active</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="bg-warning rounded-circle me-1" style="width: 10px; height: 10px;"></div>
                                <span class="small">Transferee</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="bg-success rounded-circle me-1" style="width: 10px; height: 10px;"></div>
                                <span class="small">Graduated</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="bg-danger rounded-circle me-1" style="width: 10px; height: 10px;"></div>
                                <span class="small">Dropped</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0 fw-bold">Grade-Level Distribution</h5>
                </div>
                <div class="card-body">
                    <div id="classDistributionChart" style="height: 300px;">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0 fw-bold">Attendance Trend (Last 14 Days)</h5>
                </div>
                <div class="card-body">
                    <div id="attendanceTrendChart" style="height: 250px;">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0 fw-bold">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('admin.sections.index') }}"
                            class="btn btn-outline-primary btn-sm d-flex align-items-center justify-content-between">
                            <span><i data-feather="users" class="feather-sm me-2"></i>Manage Classes</span>
                            <i data-feather="chevron-right" class="feather-sm"></i>
                        </a>
                        <a href="{{ route('admin.teachers.index') }}"
                            class="btn btn-outline-success btn-sm d-flex align-items-center justify-content-between">
                            <span><i data-feather="user-check" class="feather-sm me-2"></i>Manage Teachers</span>
                            <i data-feather="chevron-right" class="feather-sm"></i>
                        </a>
                        <a href="{{ route('admin.subjects.index') }}"
                            class="btn btn-outline-warning btn-sm d-flex align-items-center justify-content-between">
                            <span><i data-feather="book-open" class="feather-sm me-2"></i>Manage Subjects</span>
                            <i data-feather="chevron-right" class="feather-sm"></i>
                        </a>
                        <a href="{{ route('admin.reports.attendance') }}"
                            class="btn btn-outline-info btn-sm d-flex align-items-center justify-content-between">
                            <span><i data-feather="calendar" class="feather-sm me-2"></i>Attendance Report</span>
                            <i data-feather="chevron-right" class="feather-sm"></i>
                        </a>
                        <a href="{{ route('admin.reports.enrollees') }}"
                            class="btn btn-outline-secondary btn-sm d-flex align-items-center justify-content-between">
                            <span><i data-feather="file-text" class="feather-sm me-2"></i>Enrollment Report</span>
                            <i data-feather="chevron-right" class="feather-sm"></i>
                        </a>
                        @if (isset($pendingAdmissions) && $pendingAdmissions > 0)
                            <a href="{{ route('admin.sections.index') }}"
                                class="btn btn-outline-danger btn-sm d-flex align-items-center justify-content-between">
                                <span><i data-feather="alert-circle" class="feather-sm me-2"></i>Pending
                                    Enrollments</span>
                                <span class="badge bg-danger">{{ $pendingAdmissions }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities Section -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Recent Activities</h5>
                    <div class="d-flex align-items-center">
                        <label for="activityTypeFilter" class="visually-hidden">Filter activities by type</label>
                        <select class="form-select form-select-sm" id="activityTypeFilter" style="width: auto;"
                            aria-label="Filter activities by type" title="Filter activities by type">
                            <option value="all">All Activities</option>
                            <option value="Enrollment">Enrollments</option>
                            <option value="Assessment">Assessments</option>
                            <option value="Absence">Absences</option>
                        </select>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle" id="activitiesTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentActivities ?? [] as $activity)
                                    <tr class="activity-row" data-type="{{ $activity['type'] ?? 'Other' }}">
                                        <td>
                                            @php
                                                $type = $activity['type'] ?? 'Other';
                                                $badgeClass = match ($type) {
                                                    'Enrollment' => 'bg-primary',
                                                    'Assessment' => 'bg-info',
                                                    'Absence' => 'bg-warning text-dark',
                                                    default => 'bg-secondary',
                                                };
                                            @endphp
                                            <span class="badge {{ $badgeClass }}">{{ $type }}</span>
                                        </td>
                                        <td>{{ $activity['description'] ?? 'No description' }}</td>
                                        <td>
                                            <small class="text-muted">
                                                {{ isset($activity['created_at']) ? $activity['created_at']->diffForHumans() : 'Recently' }}
                                            </small>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">No recent activities found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addSchoolYearModal" tabindex="-1" aria-labelledby="addSchoolYearModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addSchoolYearModalLabel">Add School Year</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="schoolYearForm" method="POST" action="{{ route('admin.school-year.store') }}">
                        @csrf
                        {{-- Hidden inputs for actual date values --}}
                        <input type="hidden" id="start_date" name="start_date" value="{{ old('start_date') }}">
                        <input type="hidden" id="end_date" name="end_date" value="{{ old('end_date') }}">

                        {{-- School Year Selection --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">School Year</label>
                            <div class="d-flex align-items-center gap-2">
                                @php
                                    $currentYear = (int) date('Y');
                                    $yearRangeStart = $currentYear - 5;
                                    $yearRangeEnd = $currentYear + 5;
                                @endphp
                                <select class="form-select" id="addStartYear" style="width: auto;">
                                    @for ($y = $yearRangeStart; $y <= $yearRangeEnd; $y++)
                                        <option value="{{ $y }}" {{ $y == $currentYear ? 'selected' : '' }}>
                                            {{ $y }}</option>
                                    @endfor
                                </select>
                                <span class="text-muted">—</span>
                                <select class="form-select" id="addEndYear" style="width: auto;" disabled>
                                    @for ($y = $yearRangeStart + 1; $y <= $yearRangeEnd + 1; $y++)
                                        <option value="{{ $y }}"
                                            {{ $y == $currentYear + 1 ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="mt-2">
                                <span class="badge bg-primary fs-6" id="addSchoolYearPreview">S.Y.
                                    {{ $currentYear }}-{{ $currentYear + 1 }}</span>
                            </div>
                            @error('start_date')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            @error('end_date')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- School Year Period --}}
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-semibold mb-0">School Year Period</label>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="addEnableCustomDates"
                                        role="switch">
                                    <label class="form-check-label small text-muted" for="addEnableCustomDates">Customize
                                        dates</label>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="addStartMonth" class="form-label small text-muted">Start Month</label>
                                    <select class="form-select" id="addStartMonth" disabled>
                                        <option value="1">January</option>
                                        <option value="2">February</option>
                                        <option value="3">March</option>
                                        <option value="4">April</option>
                                        <option value="5">May</option>
                                        <option value="6" selected>June</option>
                                        <option value="7">July</option>
                                        <option value="8">August</option>
                                        <option value="9">September</option>
                                        <option value="10">October</option>
                                        <option value="11">November</option>
                                        <option value="12">December</option>
                                    </select>
                                    <small class="text-muted">Defaults to June 1</small>
                                </div>
                                <div class="col-md-6">
                                    <label for="addEndMonth" class="form-label small text-muted">End Month</label>
                                    <select class="form-select" id="addEndMonth" disabled>
                                        <option value="1">January</option>
                                        <option value="2">February</option>
                                        <option value="3" selected>March</option>
                                        <option value="4">April</option>
                                        <option value="5">May</option>
                                        <option value="6">June</option>
                                        <option value="7">July</option>
                                        <option value="8">August</option>
                                        <option value="9">September</option>
                                        <option value="10">October</option>
                                        <option value="11">November</option>
                                        <option value="12">December</option>
                                    </select>
                                    <small class="text-muted">Defaults to March 31</small>
                                </div>
                            </div>
                            <div class="alert alert-light border mt-3 py-2 px-3">
                                <small>
                                    <i data-feather="calendar" class="feather-sm me-1"></i>
                                    <strong>Period:</strong> <span id="addDateRangePreview">June 1, {{ $currentYear }} —
                                        March 31, {{ $currentYear + 1 }}</span>
                                </small>
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="isCurrentYear" name="is_active"
                                value="1" {{ old('is_active') ? 'checked' : '' }}>
                            <label class="form-check-label" for="isCurrentYear">
                                Set as current school year
                            </label>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="schoolYearForm" class="btn btn-primary"
                        id="saveSchoolYear">Save</button>
                </div>
            </div>
        </div>
    </div>

    @foreach ($schoolYears as $year)
        @php
            $yearStartDate = \Carbon\Carbon::parse($year->start_date);
            $yearEndDate = \Carbon\Carbon::parse($year->end_date);
            $editStartYear = $yearStartDate->year;
            $editEndYear = $yearEndDate->year;
            $editStartMonth = $yearStartDate->month;
            $editEndMonth = $yearEndDate->month;
            $currentYear = (int) date('Y');
            $yearRangeStart = $currentYear - 5;
            $yearRangeEnd = $currentYear + 5;
        @endphp
        <div class="modal fade text-left" id="editSchoolYearModal{{ $year->id }}" tabindex="-1" role="dialog"
            aria-labelledby="editSchoolYearModalLabel{{ $year->id }}" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editSchoolYearModalLabel{{ $year->id }}">Edit School Year</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="{{ route('admin.school-year.update', $year->id) }}"
                        class="edit-school-year-form">
                        @csrf
                        @method('PUT')
                        <div class="modal-body">
                            {{-- Hidden inputs for actual date values --}}
                            <input type="hidden" class="edit-start-date" name="start_date"
                                value="{{ $yearStartDate->format('Y-m-d') }}">
                            <input type="hidden" class="edit-end-date" name="end_date"
                                value="{{ $yearEndDate->format('Y-m-d') }}">

                            {{-- School Year Selection --}}
                            <div class="mb-3">
                                <label class="form-label fw-semibold">School Year</label>
                                <div class="d-flex align-items-center gap-2">
                                    <select class="form-select edit-start-year" style="width: auto;"
                                        data-year-id="{{ $year->id }}">
                                        @for ($y = $yearRangeStart; $y <= $yearRangeEnd; $y++)
                                            <option value="{{ $y }}"
                                                {{ $y == $editStartYear ? 'selected' : '' }}>{{ $y }}</option>
                                        @endfor
                                    </select>
                                    <span class="text-muted">—</span>
                                    <select class="form-select edit-end-year" style="width: auto;" disabled
                                        data-year-id="{{ $year->id }}">
                                        @for ($y = $yearRangeStart + 1; $y <= $yearRangeEnd + 1; $y++)
                                            <option value="{{ $y }}"
                                                {{ $y == $editEndYear ? 'selected' : '' }}>{{ $y }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="mt-2">
                                    <span class="badge bg-primary fs-6 edit-school-year-preview">S.Y.
                                        {{ $editStartYear }}-{{ $editEndYear }}</span>
                                </div>
                            </div>

                            {{-- School Year Period --}}
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-semibold mb-0">School Year Period</label>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input edit-enable-custom-dates" type="checkbox"
                                            id="editEnableCustomDates{{ $year->id }}" role="switch"
                                            data-year-id="{{ $year->id }}">
                                        <label class="form-check-label small text-muted"
                                            for="editEnableCustomDates{{ $year->id }}">Customize dates</label>
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted">Start Month</label>
                                        <select class="form-select edit-start-month" disabled
                                            data-year-id="{{ $year->id }}">
                                            <option value="1" {{ $editStartMonth == 1 ? 'selected' : '' }}>January
                                            </option>
                                            <option value="2" {{ $editStartMonth == 2 ? 'selected' : '' }}>February
                                            </option>
                                            <option value="3" {{ $editStartMonth == 3 ? 'selected' : '' }}>March
                                            </option>
                                            <option value="4" {{ $editStartMonth == 4 ? 'selected' : '' }}>April
                                            </option>
                                            <option value="5" {{ $editStartMonth == 5 ? 'selected' : '' }}>May
                                            </option>
                                            <option value="6" {{ $editStartMonth == 6 ? 'selected' : '' }}>June
                                            </option>
                                            <option value="7" {{ $editStartMonth == 7 ? 'selected' : '' }}>July
                                            </option>
                                            <option value="8" {{ $editStartMonth == 8 ? 'selected' : '' }}>August
                                            </option>
                                            <option value="9" {{ $editStartMonth == 9 ? 'selected' : '' }}>September
                                            </option>
                                            <option value="10" {{ $editStartMonth == 10 ? 'selected' : '' }}>October
                                            </option>
                                            <option value="11" {{ $editStartMonth == 11 ? 'selected' : '' }}>November
                                            </option>
                                            <option value="12" {{ $editStartMonth == 12 ? 'selected' : '' }}>December
                                            </option>
                                        </select>
                                        <small class="text-muted">Defaults to June 1</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted">End Month</label>
                                        <select class="form-select edit-end-month" disabled
                                            data-year-id="{{ $year->id }}">
                                            <option value="1" {{ $editEndMonth == 1 ? 'selected' : '' }}>January
                                            </option>
                                            <option value="2" {{ $editEndMonth == 2 ? 'selected' : '' }}>February
                                            </option>
                                            <option value="3" {{ $editEndMonth == 3 ? 'selected' : '' }}>March
                                            </option>
                                            <option value="4" {{ $editEndMonth == 4 ? 'selected' : '' }}>April
                                            </option>
                                            <option value="5" {{ $editEndMonth == 5 ? 'selected' : '' }}>May
                                            </option>
                                            <option value="6" {{ $editEndMonth == 6 ? 'selected' : '' }}>June
                                            </option>
                                            <option value="7" {{ $editEndMonth == 7 ? 'selected' : '' }}>July
                                            </option>
                                            <option value="8" {{ $editEndMonth == 8 ? 'selected' : '' }}>August
                                            </option>
                                            <option value="9" {{ $editEndMonth == 9 ? 'selected' : '' }}>September
                                            </option>
                                            <option value="10" {{ $editEndMonth == 10 ? 'selected' : '' }}>October
                                            </option>
                                            <option value="11" {{ $editEndMonth == 11 ? 'selected' : '' }}>November
                                            </option>
                                            <option value="12" {{ $editEndMonth == 12 ? 'selected' : '' }}>December
                                            </option>
                                        </select>
                                        <small class="text-muted">Defaults to March 31</small>
                                    </div>
                                </div>
                                <div class="alert alert-light border mt-3 py-2 px-3">
                                    <small>
                                        <i data-feather="calendar" class="feather-sm me-1"></i>
                                        <strong>Period:</strong> <span
                                            class="edit-date-range-preview">{{ $yearStartDate->format('F j, Y') }} —
                                            {{ $yearEndDate->format('F j, Y') }}</span>
                                    </small>
                                </div>
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input edit-set-active-checkbox" type="checkbox"
                                    id="editIsCurrentYear{{ $year->id }}" name="is_active"
                                    data-year-id="{{ $year->id }}" data-year-name="{{ $year->name }}"
                                    {{ $year->is_active ? 'checked' : '' }}>
                                <label class="form-check-label" for="editIsCurrentYear{{ $year->id }}">
                                    Set as current school year
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Quarters Modal for this school year --}}
        <div class="modal fade" id="quartersModal{{ $year->id }}" tabindex="-1"
            aria-labelledby="quartersModalLabel{{ $year->id }}" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="quartersModalLabel{{ $year->id }}">Manage Quarters</h5>
                            <small class="text-muted">{{ $year->name }}
                                ({{ \Carbon\Carbon::parse($year->start_date)->format('M d, Y') }} -
                                {{ \Carbon\Carbon::parse($year->end_date)->format('M d, Y') }})</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @php
                            $quarters = $year->quarters()->orderBy('quarter')->get();
                            $quarterNames = \App\Models\SchoolYearQuarter::QUARTER_NAMES;
                        @endphp

                        {{-- Current Quarter Info --}}
                        @php $activeQuarter = $quarters->first(fn($q) => $q->isCurrent()); @endphp
                        @if ($activeQuarter)
                            <div
                                class="alert {{ $activeQuarter->is_manually_set_active ? 'alert-warning' : 'alert-info' }} py-2 d-flex align-items-center mb-3">
                                <i data-feather="{{ $activeQuarter->is_manually_set_active ? 'alert-triangle' : 'info' }}"
                                    class="feather-sm me-2"></i>
                                <small>
                                    <strong>Current:</strong> {{ $activeQuarter->name }}
                                    @if ($activeQuarter->is_manually_set_active)
                                        <span class="badge bg-warning text-dark ms-1">Manual Override</span>
                                    @endif
                                    @if ($activeQuarter->daysRemaining() >= 0)
                                        ({{ $activeQuarter->daysRemaining() }} days left)
                                    @endif
                                </small>
                            </div>
                        @endif

                        {{-- Quarter Cards --}}
                        @if ($quarters->count() > 0)
                            <div class="row g-3">
                                @foreach ($quarters as $quarter)
                                    <div class="col-md-6">
                                        <div
                                            class="card h-100 {{ $quarter->isCurrent() ? 'border-primary border-2' : '' }}">
                                            <div
                                                class="card-header py-2 d-flex justify-content-between align-items-center {{ $quarter->isCurrent() ? ($quarter->is_manually_set_active ? 'bg-primary text-white' : 'bg-success text-white') : 'bg-light' }}">
                                                <strong>{{ $quarter->name }}</strong>
                                                <span
                                                    class="badge {{ $quarter->status_badge_class }}">{{ $quarter->status }}</span>
                                            </div>
                                            <div class="card-body py-2">
                                                <div class="row small">
                                                    <div class="col-6">
                                                        <span class="text-muted">Start:</span><br>
                                                        {{ \Carbon\Carbon::parse($quarter->start_date)->format('M d, Y') }}
                                                    </div>
                                                    <div class="col-6">
                                                        <span class="text-muted">End:</span><br>
                                                        {{ \Carbon\Carbon::parse($quarter->end_date)->format('M d, Y') }}
                                                    </div>
                                                </div>
                                                @if ($quarter->grade_submission_deadline)
                                                    <div class="small mt-2">
                                                        <span class="text-muted">Grade Deadline:</span>
                                                        <span
                                                            class="{{ $quarter->isSubmissionDeadlinePassed() ? 'text-danger' : '' }}">
                                                            {{ \Carbon\Carbon::parse($quarter->grade_submission_deadline)->format('M d, Y') }}
                                                        </span>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="card-footer bg-transparent py-2 d-flex gap-1">
                                                @if ($quarter->is_manually_set_active)
                                                    <form
                                                        action="{{ route('admin.school-year.quarters.unset-active', [$year, $quarter]) }}"
                                                        method="POST" class="d-inline"
                                                        onsubmit="return confirm('Remove manual override for {{ $quarter->name }}? The system will revert to date-based quarter detection.')">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-primary"
                                                            title="Remove Manual Override (revert to date-based)">
                                                            <i data-feather="rotate-ccw" class="feather-sm"></i>
                                                        </button>
                                                    </form>
                                                @else
                                                    <form
                                                        action="{{ route('admin.school-year.quarters.set-active', [$year, $quarter]) }}"
                                                        method="POST" class="d-inline"
                                                        onsubmit="return confirm('WARNING: Setting {{ $quarter->name }} as the active quarter will:\n\n• Override automatic date-based detection\n• Work only when {{ $year->name }} is the current active school year\n• Affect grades, attendance, and enrollment system-wide\n\nAre you sure you want to proceed?')">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-success"
                                                            title="Set Active Quarter">
                                                            <i data-feather="check-circle" class="feather-sm"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-primary flex-grow-1 edit-quarter-btn"
                                                    data-quarter-id="{{ $quarter->id }}"
                                                    data-school-year-id="{{ $year->id }}"
                                                    data-quarter-name="{{ $quarter->name }}"
                                                    data-start-date="{{ \Carbon\Carbon::parse($quarter->start_date)->format('Y-m-d') }}"
                                                    data-end-date="{{ \Carbon\Carbon::parse($quarter->end_date)->format('Y-m-d') }}"
                                                    data-deadline="{{ $quarter->grade_submission_deadline ? \Carbon\Carbon::parse($quarter->grade_submission_deadline)->format('Y-m-d') : '' }}"
                                                    data-is-locked="{{ $quarter->is_locked ? '1' : '0' }}"
                                                    data-school-year-active="{{ $year->is_active ? '1' : '0' }}">
                                                    <i data-feather="edit-2" class="feather-sm"></i>
                                                </button>
                                                @php
                                                    $quarterLockContext = $quarterLockContexts[$year->id] ?? null;
                                                    $quarterLockInfo = $quarterLockContext['quarterLocks'][(int) $quarter->quarter] ?? null;
                                                    $isExplicitlyLocked = $quarterLockInfo['is_explicitly_locked'] ?? ($quarter->is_locked === true);
                                                    $isExplicitlyUnlocked = $quarterLockInfo['is_explicitly_unlocked'] ?? ($quarter->is_locked === false);
                                                    $isEffectivelyLocked = $quarterLockInfo['is_locked'] ?? ($quarter->is_locked === true || ($quarter->hasEnded() && $quarter->is_locked !== false));
                                                    $lockReasonLabel = $quarterLockInfo['lock_reason_label'] ?? null;

                                                    if ($isExplicitlyLocked) {
                                                        $toggleTooltip = 'Click to unlock (Locked by Admin)';
                                                    } elseif ($isExplicitlyUnlocked) {
                                                        $toggleTooltip = 'Click to lock (Explicitly unlocked, overrides auto-lock)';
                                                    } elseif ($isEffectivelyLocked) {
                                                        $toggleTooltip = 'Click to unlock (' . ($lockReasonLabel ?? 'Quarter Ended') . ')';
                                                    } else {
                                                        $toggleTooltip = 'Click to lock';
                                                    }
                                                @endphp
                                                @if ($year->is_active)
                                                    <form
                                                        action="{{ route('admin.school-year.quarters.toggle-lock', [$year, $quarter]) }}"
                                                        method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit"
                                                            class="btn btn-sm {{ $isExplicitlyLocked ? 'btn-warning' : ($isExplicitlyUnlocked ? 'btn-outline-success' : ($isEffectivelyLocked ? 'btn-secondary' : 'btn-outline-secondary')) }}"
                                                            title="{{ $toggleTooltip }}">
                                                            <i data-feather="{{ $isEffectivelyLocked ? 'lock' : 'unlock' }}"
                                                                class="feather-sm"></i>
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                                        title="Locking is only available for the active school year.">
                                                        <i data-feather="{{ $isEffectivelyLocked ? 'lock' : 'unlock' }}" class="feather-sm"></i>
                                                    </button>
                                                @endif
                                                <form
                                                    action="{{ route('admin.school-year.quarters.destroy', [$year, $quarter]) }}"
                                                    method="POST" class="d-inline"
                                                    onsubmit="return confirm('Delete this quarter?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i data-feather="trash-2" class="feather-sm"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-4">
                                <i data-feather="calendar" style="width: 40px; height: 40px;"
                                    class="text-muted mb-2"></i>
                                <p class="text-muted mb-0">No quarters configured yet.</p>
                            </div>
                        @endif

                        {{-- Add Quarter Form (collapsible) --}}
                        @if ($quarters->count() < 4)
                            <hr class="my-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong class="small">Add Quarter</strong>
                                @if ($quarters->count() === 0)
                                    <form action="{{ route('admin.school-year.quarters.auto-generate', $year) }}"
                                        method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary"
                                            onclick="return confirm('Auto-generate all 4 quarters with equal duration?')">
                                            <i data-feather="zap" class="feather-sm me-1"></i> Auto-Generate
                                        </button>
                                    </form>
                                @endif
                            </div>
                            <form action="{{ route('admin.school-year.quarters.store', $year) }}" method="POST">
                                @csrf
                                <div class="row g-2">
                                    <div class="col-md-3">
                                        <select class="form-select form-select-sm" name="quarter" required>
                                            <option value="">Quarter</option>
                                            @foreach ($quarterNames as $num => $name)
                                                @if (!$quarters->contains('quarter', $num))
                                                    <option value="{{ $num }}">Q{{ $num }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="input-group input-group-sm">
                                            <input type="date" class="form-control form-control-sm" name="start_date"
                                                id="quarterStartDate{{ $year->id }}"
                                                min="{{ \Carbon\Carbon::parse($year->start_date)->format('Y-m-d') }}"
                                                max="{{ \Carbon\Carbon::parse($year->end_date)->format('Y-m-d') }}"
                                                placeholder="Start" required>
                                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                                onclick="document.getElementById('quarterStartDate{{ $year->id }}').value = new Date().toISOString().split('T')[0]"
                                                title="Set to today">Today</button>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="input-group input-group-sm">
                                            <input type="date" class="form-control form-control-sm" name="end_date"
                                                id="quarterEndDate{{ $year->id }}"
                                                min="{{ \Carbon\Carbon::parse($year->start_date)->format('Y-m-d') }}"
                                                max="{{ \Carbon\Carbon::parse($year->end_date)->format('Y-m-d') }}"
                                                placeholder="End" required>
                                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                                onclick="document.getElementById('quarterEndDate{{ $year->id }}').value = new Date().toISOString().split('T')[0]"
                                                title="Set to today">Today</button>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-sm btn-primary w-100">
                                            <i data-feather="plus" class="feather-sm"></i> Add
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    {{-- Edit Quarter Modal (shared) --}}
    <div class="modal fade" id="editQuarterModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="editQuarterForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Edit <span id="editQuarterName">Quarter</span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Start Date</label>
                            <div class="input-group">
                                <input type="date" class="form-control" name="start_date" id="editQuarterStartDate"
                                    required>
                                <button type="button" class="btn btn-outline-secondary"
                                    onclick="document.getElementById('editQuarterStartDate').value = new Date().toISOString().split('T')[0]"
                                    title="Set to today">Today</button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">End Date</label>
                            <div class="input-group">
                                <input type="date" class="form-control" name="end_date" id="editQuarterEndDate"
                                    required>
                                <button type="button" class="btn btn-outline-secondary"
                                    onclick="document.getElementById('editQuarterEndDate').value = new Date().toISOString().split('T')[0]"
                                    title="Set to today">Today</button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Grade Submission Deadline <small
                                    class="text-muted">(optional)</small></label>
                            <div class="input-group">
                                <input type="date" class="form-control" name="grade_submission_deadline"
                                    id="editQuarterDeadline">
                                <button type="button" class="btn btn-outline-secondary"
                                    onclick="document.getElementById('editQuarterDeadline').value = new Date().toISOString().split('T')[0]"
                                    title="Set to today">Today</button>
                                <button class="btn btn-outline-secondary" type="button" id="editQuarterClearDeadline"
                                    title="Clear deadline">Clear</button>
                            </div>
                            <small class="text-muted">Teachers must submit grades before this date.</small>
                        </div>
                        <div id="editQuarterLockControls" class="form-check">
                            <input type="hidden" name="is_locked" id="editQuarterLockedHidden" value="0">
                            <input class="form-check-input" type="checkbox" name="is_locked" id="editQuarterLocked" value="1">
                            <label class="form-check-label" for="editQuarterLocked">
                                Lock quarter (prevents grade/attendance modifications)
                            </label>
                        </div>
                        <small id="editQuarterLockHint" class="text-muted d-none">Locking is only available for the active school year.</small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="schoolYearModeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">School Year Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">
                        You selected <strong id="schoolYearModeName">this school year</strong>.
                    </p>
                    <div class="alert alert-warning mb-3">
                        Setting a school year as active affects all users (admin, teachers, and guardians).
                    </div>
                    <p class="mb-3">
                        Use <strong>View</strong> if you only want to browse this school year in your admin session
                        without changing the global active school year.
                    </p>
                    <div class="border rounded p-3 bg-light">
                        <label for="setActiveConfirmationInput" class="form-label mb-1">
                            Type <strong>CONFIRM</strong> to enable Set Active:
                        </label>
                        <input type="text" class="form-control" id="setActiveConfirmationInput"
                            placeholder="Type CONFIRM">
                        <small class="text-muted">Exact value required: CONFIRM</small>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <form id="viewSchoolYearForm" method="POST" action="" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary">
                            View Only (Admin Session)
                        </button>
                    </form>
                    <form id="setActiveSchoolYearForm" method="POST" action="" class="m-0">
                        @csrf
                        <input type="hidden" name="confirmation" id="setActiveConfirmationHidden" value="">
                        <button type="submit" class="btn btn-danger" id="confirmSetActiveBtn" disabled>
                            Set Active For All Users
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteSchoolYearModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this school year? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form id="deleteSchoolYearForm" method="POST" action="" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .hover-lift {
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }

        .bg-soft-primary {
            background-color: rgba(13, 110, 253, 0.1);
        }

        .bg-soft-success {
            background-color: rgba(25, 135, 84, 0.1);
        }

        .bg-soft-warning {
            background-color: rgba(255, 193, 7, 0.1);
        }

        .bg-soft-info {
            background-color: rgba(13, 202, 240, 0.1);
        }

        .feather-sm {
            width: 16px;
            height: 16px;
        }
    </style>
@endpush

@push('scripts')
    @php
        $dashboardTimelineYears = collect($schoolYears)
            ->map(function ($year) use ($viewSchoolYearId) {
                return [
                    'id' => $year->id,
                    'name' => $year->name,
                    'startDate' => \Carbon\Carbon::parse($year->start_date)->format('Y-m-d'),
                    'endDate' => \Carbon\Carbon::parse($year->end_date)->format('Y-m-d'),
                    'isCurrent' => $viewSchoolYearId ? (int) $viewSchoolYearId === (int) $year->id : (bool) $year->is_active,
                    'quarters' => $year
                        ->quarters()
                        ->orderBy('quarter')
                        ->get()
                        ->map(function ($q) {
                            return [
                                'quarter' => $q->quarter,
                                'name' => $q->name,
                                'startDate' => \Carbon\Carbon::parse($q->start_date)->format('Y-m-d'),
                                'endDate' => \Carbon\Carbon::parse($q->end_date)->format('Y-m-d'),
                                'isLocked' => $q->is_locked === true || ($q->hasEnded() && $q->is_locked !== false),
                            ];
                        })
                        ->toArray(),
                ];
            })
            ->toArray();

        $dashboardPageData = [
            'timelineYears' => $dashboardTimelineYears,
            'chartDataUrl' => route('admin.chart-data'),
            'openAddSchoolYearModal' => $errors->any() && old('start_date') && ! old('_method'),
        ];
    @endphp
    <script type="application/json" id="dashboard-page-data">@json($dashboardPageData)</script>
    @vite('resources/js/pages/admin/dashboard.js')
@endpush
