{{-- Admin dashboard: stats-and-slots section. Included from admin/dashboard.blade.php. --}}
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
