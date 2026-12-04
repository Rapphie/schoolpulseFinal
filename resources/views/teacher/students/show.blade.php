@extends('base')

@section('title', $student->first_name . ' ' . $student->last_name . ' - Student Profile')

@push('styles')
    @vite('resources/css/pages/students.css')
@endpush

@section('content')
    <div class="container-fluid">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item">
                            <a href="{{ route('teacher.students.index') }}">Student Profiles</a>
                        </li>
                        <li class="breadcrumb-item active">{{ $student->first_name }} {{ $student->last_name }}</li>
                    </ol>
                </nav>
                <h4 class="mb-0">Student Profile</h4>
            </div>
            <div class="d-flex gap-2">
                @if ($isAdviser ?? false)
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal"
                        data-bs-target="#sectionHistoryModal">
                        <i data-feather="history" class="icon-sm me-1"></i> History
                    </button>
                @endif
                <a href="{{ route('teacher.students.edit', $student) }}" class="btn btn-outline-primary btn-sm">
                    <i data-feather="edit-2" class="icon-sm me-1"></i> Edit Profile
                </a>
                @php
                    $isEnrolledThisYear =
                        $currentSchoolYear &&
                        $student->enrollments->where('school_year_id', $currentSchoolYear->id)->isNotEmpty();
                @endphp
                @if (!$isEnrolledThisYear && $currentSchoolYear)
                    <a href="{{ route('teacher.enrollment.index') }}?student={{ $student->id }}"
                        class="btn btn-success btn-sm">
                        <i data-feather="user-check" class="icon-sm me-1"></i> Enroll Student
                    </a>
                @endif
            </div>
        </div>

        <div class="row">
            <!-- Left Column - Student Info -->
            <div class="col-lg-4">
                <!-- Basic Info Card -->
                <div class="card mb-3">
                    <div class="card-body text-center">
                        <div class="student-avatar-large mx-auto mb-3">
                            {{ strtoupper(substr($student->first_name, 0, 1)) }}{{ strtoupper(substr($student->last_name, 0, 1)) }}
                        </div>
                        <h5 class="mb-1">{{ $student->first_name }} {{ $student->last_name }}</h5>
                        <p class="text-muted mb-2">Student ID: {{ $student->student_id }}</p>

                        @if ($isEnrolledThisYear)
                            @php
                                $currentEnrollment = $student->enrollments
                                    ->where('school_year_id', $currentSchoolYear->id)
                                    ->first();
                                $adviser = $currentEnrollment->class->teacher->user ?? null;
                            @endphp
                            <div class="mb-2">
                                <span class="badge bg-success">
                                    <i data-feather="check-circle" class="icon-xs me-1"></i>
                                    Enrolled - {{ $currentEnrollment->class->section->gradeLevel->name ?? '' }}
                                    {{ $currentEnrollment->class->section->name ?? '' }}
                                </span>
                                @if ($adviser)
                                    <div class="small text-muted mt-1">
                                        Adviser: {{ $adviser->first_name }} {{ $adviser->last_name }}
                                    </div>
                                @endif
                            </div>
                        @else
                            <span class="badge bg-warning text-dark mb-2">
                                <i data-feather="clock" class="icon-xs me-1"></i>
                                Not Enrolled This Year
                            </span>
                        @endif
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">LRN</span>
                            <span>{{ $student->lrn ?? 'N/A' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">Gender</span>
                            <span>{{ ucfirst($student->gender) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">Birthdate</span>
                            <span>{{ $student->birthdate ? $student->birthdate->format('M d, Y') : 'N/A' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">Age</span>
                            <span>{{ $student->birthdate ? $student->birthdate->age . ' years old' : 'N/A' }}</span>
                        </li>
                        <li class="list-group-item">
                            <span class="text-muted d-block mb-1">Address</span>
                            <span>{{ $student->address ?? 'N/A' }}</span>
                        </li>
                    </ul>
                </div>

                <!-- Guardian Info Card -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i data-feather="users" class="icon-sm me-2"></i>
                            Guardian Information
                        </h6>
                    </div>
                    <div class="card-body">
                        @if ($student->guardian && $student->guardian->user)
                            <div class="d-flex align-items-center mb-3">
                                <div class="guardian-avatar me-3">
                                    {{ strtoupper(substr($student->guardian->user->first_name, 0, 1)) }}{{ strtoupper(substr($student->guardian->user->last_name, 0, 1)) }}
                                </div>
                                <div>
                                    <h6 class="mb-0">
                                        {{ $student->guardian->user->first_name }}
                                        {{ $student->guardian->user->last_name }}
                                    </h6>
                                    <small
                                        class="text-muted">{{ ucfirst($student->guardian->relationship ?? 'Guardian') }}</small>
                                </div>
                            </div>
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2">
                                    <i data-feather="mail" class="icon-sm text-muted me-2"></i>
                                    {{ $student->guardian->user->email }}
                                </li>
                                <li>
                                    <i data-feather="phone" class="icon-sm text-muted me-2"></i>
                                    {{ $student->guardian->phone ?? 'N/A' }}
                                </li>
                            </ul>
                        @else
                            <p class="text-muted mb-0">No guardian information available.</p>
                        @endif
                    </div>
                </div>

                <!-- Additional Info Card -->
                @if ($student->distance_km || $student->transportation || $student->family_income)
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0">
                                <i data-feather="info" class="icon-sm me-2"></i>
                                Additional Information
                            </h6>
                        </div>
                        <ul class="list-group list-group-flush">
                            @if ($student->distance_km)
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">Distance from School</span>
                                    <span>{{ $student->distance_km }} km</span>
                                </li>
                            @endif
                            @if ($student->transportation)
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">Transportation</span>
                                    <span>{{ $student->transportation }}</span>
                                </li>
                            @endif
                            @if ($student->family_income)
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">Family Income</span>
                                    <span>{{ $student->family_income }}</span>
                                </li>
                            @endif
                        </ul>
                    </div>
                @endif
            </div>

            <!-- Right Column - Academic History -->
            <div class="col-lg-8">
                <!-- Summary / Short History -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="card h-100 bg-light border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Academic Standing</h6>
                                <div class="h4 mb-0">
                                    @php
                                        $latestProfile =
                                            $student->profiles
                                                ->where('status', 'promoted')
                                                ->sortByDesc('school_year_id')
                                                ->first() ?? $student->profiles->sortByDesc('school_year_id')->first();
                                    @endphp
                                    {{ $latestProfile && $latestProfile->final_average ? number_format($latestProfile->final_average, 2) : 'N/A' }}
                                </div>
                                <small class="text-muted">Last recorded final average</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100 bg-light border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Current Attendance</h6>
                                <div class="h4 mb-0 text-success">
                                    @php
                                        $currentAttendance = $attendanceByYear[$currentSchoolYear->id ?? 0] ?? null;
                                        $rate =
                                            $currentAttendance && $currentAttendance['total'] > 0
                                                ? (($currentAttendance['present'] + $currentAttendance['late']) /
                                                        $currentAttendance['total']) *
                                                    100
                                                : 0;
                                    @endphp
                                    {{ $rate > 0 ? number_format($rate, 1) . '%' : 'No Data' }}
                                </div>
                                <small class="text-muted">Attendance rate for current year</small>
                            </div>
                        </div>
                    </div>
                </div>

    @include('teacher.students.show.current-academic-performance')
    @include('teacher.students.show.grades-history')
    @include('teacher.students.show.enrollment-history')
                <!-- Attendance Trend -->
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">
                            <i data-feather="activity" class="icon-sm me-2"></i>
                            Attendance Trend
                        </h6>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Attendance trend range">
                            <button type="button" class="btn btn-outline-primary attendance-range-btn" data-days="3">3
                                Days</button>
                            <button type="button" class="btn btn-outline-primary attendance-range-btn active"
                                data-days="7">7 Days</button>
                            <button type="button" class="btn btn-outline-primary attendance-range-btn" data-days="14">14
                                Days</button>
                            <button type="button" class="btn btn-outline-primary attendance-range-btn" data-days="30">1
                                Month</button>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (empty($attendanceTrend))
                            <div class="text-center py-4">
                                <i data-feather="bar-chart-2" class="text-muted mb-2"
                                    style="width: 32px; height: 32px;"></i>
                                <p class="text-muted mb-0">No attendance data available for the current school year.</p>
                            </div>
                        @else
                            <canvas id="attendanceTrendChart" height="260"></canvas>
                        @endif
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i data-feather="zap" class="icon-sm me-2"></i>
                            Quick Actions
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <a href="{{ route('teacher.students.edit', $student) }}"
                                    class="btn btn-outline-primary btn-sm w-100">
                                    <i data-feather="edit-2" class="icon-sm me-1"></i> Edit Profile
                                </a>
                            </div>
                            @if (!$isEnrolledThisYear && $currentSchoolYear)
                                <div class="col-md-4">
                                    <a href="{{ route('teacher.enrollment.index') }}?student={{ $student->id }}"
                                        class="btn btn-outline-success btn-sm w-100">
                                        <i data-feather="user-check" class="icon-sm me-1"></i> Enroll
                                    </a>
                                </div>
                            @endif
                            <div class="col-md-4">
                                <a href="{{ route('teacher.students.index') }}"
                                    class="btn btn-outline-secondary btn-sm w-100">
                                    <i data-feather="arrow-left" class="icon-sm me-1"></i> Back to List
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($isAdviser ?? false)
        <!-- Section History Modal -->
        <div class="modal fade" id="sectionHistoryModal" tabindex="-1" aria-labelledby="sectionHistoryModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="sectionHistoryModalLabel">Section History</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="sectionHistoryTable" width="100%">
                                <thead>
                                    <tr>
                                        <th>School Year</th>
                                        <th>Adviser</th>
                                        <th>Enrolled</th>
                                        <th>Capacity</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Data populated by DataTables -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    @php
        $studentShowPageData = [
            'isAdviser' => (bool) ($isAdviser ?? false),
            'sectionHistory' => $sectionHistory ?? [],
            'classViewBaseUrl' => route('teacher.classes.view', ['class' => $studentClass->id ?? 0]),
            'attendanceTrend' => $attendanceTrend ?? [],
        ];
    @endphp
    <script type="application/json" id="student-show-page-data">@json($studentShowPageData)</script>
    @vite('resources/js/pages/teacher/student-show.js')
@endpush


<x-vendor-scripts datatables />