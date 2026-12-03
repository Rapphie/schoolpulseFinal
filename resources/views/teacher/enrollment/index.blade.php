@extends('base')

@section('title', 'Student Enrollment')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/enrollment/enrollment.css') }}">
@endpush

@php
    $enrollmentIndexRoute = $enrollmentIndexRoute ?? 'teacher.enrollment.index';
    $enrollmentExportAllRoute = $enrollmentExportAllRoute ?? 'teacher.enrollment.exportAll';
    $enrollmentExportMineRoute = $enrollmentExportMineRoute ?? null;
    $enrollmentStoreRoute = $enrollmentStoreRoute ?? 'teacher.enrollment.store';
    $enrollmentStorePastStudentRoute = $enrollmentStorePastStudentRoute ?? 'teacher.enrollment.storePastStudent';
    $guardianSearchRoute = $guardianSearchRoute ?? 'teacher.enrollment.guardian.search';
    $enrollmentOwnerLabel = $enrollmentOwnerLabel ?? 'My Enrollments';
    $isEnrollmentReadOnly = $isEnrollmentReadOnly ?? false;
    $isAdminEnrollmentContext = $isAdminEnrollmentContext ?? false;
    $errors = $errors ?? new \Illuminate\Support\MessageBag();
    $oldWizardInput = [
        'student_type' => old('student_type', ''),
        'student_id' => old('student_id', ''),
        'class_id' => old('class_id', ''),
        'use_existing_guardian' => old('use_existing_guardian', ''),
        'guardian_id' => old('guardian_id', ''),
        'enrollment_status' => old('enrollment_status', 'enrolled'),
    ];
    $profileWizardFields = [
        'lrn',
        'first_name',
        'last_name',
        'gender',
        'birthdate',
        'address',
        'distance_km',
        'transportation',
        'family_income',
        'guardian_first_name',
        'guardian_last_name',
        'guardian_email',
        'guardian_phone',
        'guardian_relationship',
    ];
    $profileFieldsWithErrors = collect($profileWizardFields)
        ->filter(fn(string $field): bool => $errors->has($field))
        ->values()
        ->all();
    $wizardErrorHints = [
        'hasAnyErrors' => $errors->any(),
        'hasProfileErrors' => !empty($profileFieldsWithErrors),
        'hasClassError' => $errors->has('class_id'),
        'hasStudentSelectionError' => $errors->has('student_id'),
        'profileFieldsWithErrors' => $profileFieldsWithErrors,
    ];
@endphp

@section('content')
    <div class="container-fluid">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h4 class="mb-0">Student Enrollment</h4>
                    @if (isset($allSchoolYears) && $allSchoolYears->isNotEmpty())
                        <form action="{{ route($enrollmentIndexRoute) }}" method="GET">
                            <select name="school_year_id" class="form-select form-select-sm"
                                style="width: auto; min-width: 180px; font-weight: bold;" onchange="this.form.submit()">
                                @foreach ($allSchoolYears as $sy)
                                    <option value="{{ $sy->id }}"
                                        {{ isset($currentSchoolYear) && $currentSchoolYear->id == $sy->id ? 'selected' : '' }}>
                                        {{ $sy->name }}
                                        {{ isset($activeSchoolYearId) && $sy->id == $activeSchoolYearId ? '(Current Active)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @else
                        <h5 class="text-muted mb-0">{{ $currentSchoolYear->name ?? 'Current School Year' }}</h5>
                    @endif
                </div>
                @if (isset($currentSchoolYear) && $currentSchoolYear->is_enrollment_open)
                    <small class="text-success"><i class="fas fa-check-circle"></i> Enrollment Open</small>
                @endif
            </div>
            <div class="d-flex gap-2">
                @if ($isAdminEnrollmentContext && $enrollmentExportMineRoute)
                    <a href="{{ route($enrollmentExportMineRoute) }}" class="btn btn-outline-secondary btn-sm"
                        id="myEnrollmentsDownloadButton">
                        My Enrollments
                    </a>
                @else
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="enrollmentListButton"
                        data-bs-toggle="modal" data-bs-target="#enrollmentModal"
                        data-readonly="{{ $isEnrollmentReadOnly ? 'true' : 'false' }}"
                        {{ $isEnrollmentReadOnly ? 'disabled' : '' }}>
                        {{ $enrollmentOwnerLabel }}
                    </button>
                @endif
                <a href="{{ route($enrollmentExportAllRoute, ['school_year_id' => $currentSchoolYear?->id]) }}"
                    class="btn btn-outline-secondary btn-sm">
                    Download Enrollees
                </a>
            </div>
        </div>

        @if ($isEnrollmentReadOnly)
            <div class="alert alert-warning py-2" id="enrollmentViewModeAlert">
                Viewing a non-active school year. Enrollment actions are disabled in view mode.
            </div>
        @endif

        <!-- Quick Stats -->
        <div class="row mb-3 g-2">
            <div class="col-md-3 col-6">
                <div class="quick-stat pending h-100">
                    <div class="stat-value">{{ $students->count() }}</div>
                    <div class="stat-label">Not Yet Enrolled</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @php
                            $studentsByGrade = $students
                                ->groupBy(function ($s) {
                                    return $s->profiles->sortByDesc('school_year_id')->first()?->grade_level_id ?? 0;
                                })
                                ->map(function ($gs) {
                                    $profile = $gs->first()->profiles->sortByDesc('school_year_id')->first();
                                    return [
                                        'name' => $profile?->gradeLevel?->name ?? 'N/A',
                                        'count' => $gs->count(),
                                        'level' => $profile?->gradeLevel?->level ?? 0,
                                    ];
                                })
                                ->sortBy('level');
                        @endphp
                        @foreach ($studentsByGrade as $grade)
                            <div class="d-flex justify-content-between px-1 small text-muted">
                                <span style="font-size: 0.7rem;">{{ $grade['name'] }}</span>
                                <span style="font-size: 0.7rem;" class="fw-bold">{{ $grade['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="quick-stat classes h-100">
                    <div class="stat-value">
                        {{ $classes->filter(fn($c) => $c->enrollments->count() < $c->capacity)->count() }}</div>
                    <div class="stat-label">Classes w/ Slots</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @php
                            $classesByGrade = $classes
                                ->groupBy(fn($c) => $c->section->gradeLevel->id)
                                ->map(
                                    fn($gc) => [
                                        'name' => $gc->first()->section->gradeLevel->name,
                                        'count' => $gc
                                            ->filter(fn($c) => $c->enrollments->count() < $c->capacity)
                                            ->count(),
                                        'level' => $gc->first()->section->gradeLevel->level,
                                    ],
                                )
                                ->sortBy('level');
                        @endphp
                        @foreach ($classesByGrade as $grade)
                            @if ($grade['count'] > 0)
                                <div class="d-flex justify-content-between px-1 small text-muted">
                                    <span style="font-size: 0.7rem;">{{ $grade['name'] }}</span>
                                    <span style="font-size: 0.7rem;" class="fw-bold">{{ $grade['count'] }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="quick-stat enrolled h-100">
                    <div class="stat-value">{{ $teacherEnrollments->flatten()->count() }}</div>
                    <div class="stat-label">{{ $enrollmentOwnerLabel }}</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @php
                            $myEnrollmentsByGrade = $teacherEnrollments
                                ->flatten()
                                ->groupBy(fn($e) => $e->class->section->gradeLevel->id)
                                ->map(
                                    fn($ge) => [
                                        'name' => $ge->first()->class->section->gradeLevel->name,
                                        'count' => $ge->count(),
                                        'level' => $ge->first()->class->section->gradeLevel->level,
                                    ],
                                )
                                ->sortBy('level');
                        @endphp
                        @foreach ($myEnrollmentsByGrade as $grade)
                            <div class="d-flex justify-content-between px-1 small text-muted">
                                <span style="font-size: 0.7rem;">{{ $grade['name'] }}</span>
                                <span style="font-size: 0.7rem;" class="fw-bold">{{ $grade['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="quick-stat slots h-100">
                    <div class="stat-value">{{ $classes->sum(fn($c) => max(0, $c->capacity - $c->enrollments->count())) }}
                    </div>
                    <div class="stat-label">Available Slots</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @php
                            $slotsByGrade = $classes
                                ->groupBy(fn($c) => $c->section->gradeLevel->id)
                                ->map(
                                    fn($gc) => [
                                        'name' => $gc->first()->section->gradeLevel->name,
                                        'slots' => $gc->sum(fn($c) => max(0, $c->capacity - $c->enrollments->count())),
                                        'level' => $gc->first()->section->gradeLevel->level,
                                    ],
                                )
                                ->sortBy('level');
                        @endphp
                        @foreach ($slotsByGrade as $grade)
                            @if ($grade['slots'] > 0)
                                <div class="d-flex justify-content-between px-1 small text-muted">
                                    <span style="font-size: 0.7rem;">{{ $grade['name'] }}</span>
                                    <span style="font-size: 0.7rem;" class="fw-bold">{{ $grade['slots'] }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        @if (isset($error))
            <div class="alert alert-warning">
                <strong>Enrollment Closed</strong><br>
                {{ $error }}
            </div>
        @else
            <!-- Enrollment Wizard -->
            <div class="card {{ $isEnrollmentReadOnly ? 'opacity-75' : '' }}" id="enrollmentWizardCard"
                data-readonly="{{ $isEnrollmentReadOnly ? 'true' : 'false' }}">
                <div class="card-body {{ $isEnrollmentReadOnly ? 'pe-none' : '' }}">
                    <!-- Stepper -->
                    <div class="wizard-stepper">
                        <div class="wizard-step active" data-step="1">
                            <div class="step-circle">1</div>
                            <div class="step-label">Type</div>
                        </div>
                        <div class="wizard-step" data-step="2">
                            <div class="step-circle">2</div>
                            <div class="step-label">Profile</div>
                        </div>
                        <div class="wizard-step" data-step="3">
                            <div class="step-circle">3</div>
                            <div class="step-label">Class</div>
                        </div>
                        <div class="wizard-step" data-step="4">
                            <div class="step-circle">4</div>
                            <div class="step-label">Confirm</div>
                        </div>
                    </div>

                    <form id="enrollmentForm" action="{{ route($enrollmentStoreRoute) }}" method="POST" novalidate>
                        @csrf
                        <input type="hidden" name="student_type" id="studentTypeInput"
                            value="{{ old('student_type', '') }}">
                        <input type="hidden" name="student_id" id="studentIdInput"
                            value="{{ old('student_id', '') }}">
                        <input type="hidden" name="class_id" id="classIdInput" value="{{ old('class_id', '') }}">
                        <input type="hidden" name="student_updates" id="studentUpdatesInput"
                            value="{{ old('student_updates', '') }}">
                        <input type="hidden" name="enrollment_status" id="enrollmentStatusInput"
                            value="{{ old('enrollment_status', 'enrolled') }}">

                        <!-- Step 1: Student Type Selection -->
                        <div class="wizard-panel active" data-panel="1">
                            <h5 class="mb-3">Select Student Type</h5>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="student-type-card" data-type="new">
                                        <strong>New Student</strong>
                                        <div class="text-muted small">First time enrolling in this school</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    @php
                                        $isPromotionOpen = $currentSchoolYear?->is_promotion_open ?? false;
                                    @endphp
                                    <div class="student-type-card{{ !$isPromotionOpen ? ' opacity-50' : '' }}"
                                        data-type="returning"{{ !$isPromotionOpen ? ' style="cursor: not-allowed;"' : '' }}>
                                        <strong>Returning Student</strong>
                                        <div class="text-muted small">
                                            @if (!$isPromotionOpen)
                                                <span class="text-danger">Promotion not enabled</span>
                                            @else
                                                Previously enrolled, re-enrolling for this year
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="student-type-card" data-type="enroll">
                                        <strong>Enroll Pending Profile</strong>
                                        <div class="text-muted small">Enroll a pending student in their current grade level
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if ($students->isNotEmpty())
                                @php
                                    $isPromotionOpen = $currentSchoolYear?->is_promotion_open ?? false;
                                @endphp
                                @if (!$isPromotionOpen)
                                    <div class="alert alert-warning mt-3">
                                        <i data-feather="alert-triangle" class="icon-sm me-2"></i>
                                        <strong>Promotion Not Enabled</strong><br>
                                        Returning students from previous school years cannot be re-enrolled at this time.
                                        Promotion must be enabled in the school year settings to allow returning students to enroll.
                                    </div>
                                @endif
                                {{-- Quick Re-enroll Section - Only shown for "returning" type --}}
                                <div id="quickReenrollSection" class="mt-3 pt-3 border-top" style="display: none;" data-promotion-open="{{ $isPromotionOpen ? 'true' : 'false' }}">
                                    <h6 class="mb-3">
                                        Previously Enrolled Students ({{ $students->count() }} students not yet enrolled
                                        this year)
                                    </h6>

                                    <!-- Grade Level Filter for Returning Students -->
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <label class="form-label small text-muted">Filter by Last Grade Level</label>
                                            <select class="form-select form-select-sm" id="returningGradeFilter">
                                                <option value="">All Grade Levels</option>
                                                @php
                                                    $studentGradeLevels = $students
                                                        ->map(
                                                            fn($s) => $s->profiles
                                                                ->sortByDesc('school_year_id')
                                                                ->first()?->gradeLevel,
                                                        )
                                                        ->filter()
                                                        ->unique('id')
                                                        ->sortBy('level');
                                                @endphp
                                                @foreach ($studentGradeLevels as $level)
                                                    <option value="{{ $level->id }}">{{ $level->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label small text-muted">Search</label>
                                            <input type="text" class="form-control form-control-sm"
                                                id="quickStudentSearch" placeholder="Search by name, LRN, or ID...">
                                        </div>
                                        <div class="col-md-3 d-flex align-items-end">
                                            <button type="button" class="btn btn-outline-primary btn-sm w-100"
                                                id="selectAllStudents">
                                                Select All
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Selected Students Counter -->
                                    <div id="selectedStudentsCounter" class="alert alert-success py-2 mb-3"
                                        style="display: none;">
                                        <strong id="selectedCount">0</strong> students selected
                                        <button type="button" class="btn btn-link btn-sm p-0 ms-2 text-danger"
                                            id="clearSelection">
                                            Clear all
                                        </button>
                                    </div>

                                    <div id="quickStudentResults" style="max-height: 300px; overflow-y: auto;">
                                        <!-- Students will be rendered by JavaScript -->
                                    </div>
                                </div>
                            @endif

                            <div class="wizard-navigation">
                                <div></div>
                                <button type="button" class="btn btn-primary" id="step1Next" disabled>
                                    Continue
                                </button>
                            </div>
                        </div>

                        <!-- Step 2: Profile Student (Student Information) -->
                        <div class="wizard-panel" data-panel="2">
                            <div id="newStudentForm">
                                <h5 class="mb-3">Student Profile</h5>

                                <!-- Student Basic Info Section -->
                                <div class="form-section">
                                    <div class="form-section-header">
                                        Basic Information <span class="badge bg-danger ms-2">Required</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label for="lrn" class="form-label">LRN <small
                                                    class="text-muted">(Optional)</small></label>
                                            <input type="text" class="form-control" id="lrn" name="lrn"
                                                value="{{ old('lrn') }}" placeholder="12-digit LRN">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="first_name" class="form-label">First Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="first_name" name="first_name"
                                                value="{{ old('first_name') }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="last_name" class="form-label">Last Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="last_name" name="last_name"
                                                value="{{ old('last_name') }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="gender" class="form-label">Gender <span
                                                    class="text-danger">*</span></label>
                                            <select class="form-select" id="gender" name="gender" required>
                                                <option value="male" {{ old('gender') == 'male' ? 'selected' : '' }}>
                                                    Male</option>
                                                <option value="female" {{ old('gender') == 'female' ? 'selected' : '' }}>
                                                    Female</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="birthdate" class="form-label">Birthdate <span
                                                    class="text-danger">*</span></label>
                                            <input type="date" class="form-control" id="birthdate" name="birthdate"
                                                value="{{ old('birthdate') }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="address" class="form-label">Address</label>
                                            <input type="text" class="form-control" id="address" name="address"
                                                value="{{ old('address') }}" placeholder="Home address">
                                        </div>
                                    </div>
                                </div>

                                <!-- Guardian Info Section -->
                                <div class="form-section">
                                    <div class="form-section-header">
                                        Guardian Information <span class="badge bg-danger ms-2">Required</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" role="switch"
                                                    id="use_existing_guardian" name="use_existing_guardian" value="1"
                                                    {{ old('use_existing_guardian') ? 'checked' : '' }}>
                                                <label class="form-check-label" for="use_existing_guardian">
                                                    Use Existing Guardian
                                                </label>
                                            </div>
                                            <input type="hidden" id="guardian_id" name="guardian_id"
                                                value="{{ old('guardian_id') }}">
                                        </div>
                                        <div class="col-md-12 d-none" id="existingGuardianSearchContainer">
                                            <label for="existing_guardian_search" class="form-label">Search Existing
                                                Guardian</label>
                                            <div class="position-relative">
                                                <input type="text" class="form-control" id="existing_guardian_search"
                                                    placeholder="Search for a guardian..." autocomplete="off">
                                                <div class="dropdown-menu w-100" id="existing_guardian_dropdown"></div>
                                            </div>
                                            <small class="text-muted">Type at least 2 characters to search guardians.</small>
                                            <div id="guardianSearchStatus" class="small mt-2 d-none"></div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="guardian_first_name" class="form-label">First Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="guardian_first_name"
                                                name="guardian_first_name" value="{{ old('guardian_first_name') }}"
                                                required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="guardian_last_name" class="form-label">Last Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="guardian_last_name"
                                                name="guardian_last_name" value="{{ old('guardian_last_name') }}"
                                                required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="guardian_email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="guardian_email"
                                                name="guardian_email" value="{{ old('guardian_email') }}"
                                                placeholder="parent@email.com">
                                            <small class="text-muted">Login credentials will be sent to this email</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="guardian_phone" class="form-label">Phone</label>
                                            <input type="text" class="form-control" id="guardian_phone"
                                                name="guardian_phone" value="{{ old('guardian_phone') }}"
                                                placeholder="09XX XXX XXXX">
                                        </div>
                                        <div class="col-md-12">
                                            <label for="guardian_relationship" class="form-label">Relationship to Student
                                                <span class="text-danger">*</span></label>
                                            <select class="form-select" id="guardian_relationship"
                                                name="guardian_relationship" required>
                                                <option value="parent"
                                                    {{ old('guardian_relationship') == 'parent' ? 'selected' : '' }}>Parent
                                                </option>
                                                <option value="sibling"
                                                    {{ old('guardian_relationship') == 'sibling' ? 'selected' : '' }}>
                                                    Sibling</option>
                                                <option value="relative"
                                                    {{ old('guardian_relationship') == 'relative' ? 'selected' : '' }}>
                                                    Relative</option>
                                                <option value="guardian"
                                                    {{ old('guardian_relationship') == 'guardian' ? 'selected' : '' }}>
                                                    Guardian</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- Additional Info Section (Collapsible) -->
                                <div class="form-section">
                                    <div class="form-section-header collapsible-header collapsed"
                                        data-bs-toggle="collapse" data-bs-target="#additionalInfoSection"
                                        aria-expanded="false">
                                        Additional Information <span class="badge bg-secondary ms-2">Optional</span>
                                    </div>
                                    <div class="collapse" id="additionalInfoSection">
                                        <div class="row g-3 pt-3">
                                            <div class="col-md-4">
                                                <label for="distance_km" class="form-label">Distance from School
                                                    (km)</label>
                                                <input type="number" step="0.01" min="0" class="form-control"
                                                    id="distance_km" name="distance_km" value="{{ old('distance_km') }}"
                                                    placeholder="e.g., 2.5">
                                            </div>
                                            <div class="col-md-4">
                                                <label for="transportation" class="form-label">Mode of
                                                    Transportation</label>
                                                <select class="form-select" id="transportation" name="transportation">
                                                    <option value="">-- Select --</option>
                                                    <option value="Walk"
                                                        {{ old('transportation') == 'Walk' ? 'selected' : '' }}>Walk
                                                    </option>
                                                    <option value="Bicycle"
                                                        {{ old('transportation') == 'Bicycle' ? 'selected' : '' }}>Bicycle
                                                    </option>
                                                    <option value="Motorcycle"
                                                        {{ old('transportation') == 'Motorcycle' ? 'selected' : '' }}>
                                                        Motorcycle</option>
                                                    <option value="Tricycle"
                                                        {{ old('transportation') == 'Tricycle' ? 'selected' : '' }}>
                                                        Tricycle</option>
                                                    <option value="Jeepney"
                                                        {{ old('transportation') == 'Jeepney' ? 'selected' : '' }}>Jeepney
                                                    </option>
                                                    <option value="Bus"
                                                        {{ old('transportation') == 'Bus' ? 'selected' : '' }}>Bus</option>
                                                    <option value="Private Vehicle"
                                                        {{ old('transportation') == 'Private Vehicle' ? 'selected' : '' }}>
                                                        Private Vehicle</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label for="family_income" class="form-label">Socioeconomic Status</label>
                                                <select class="form-select" id="family_income" name="family_income">
                                                    <option value="">-- Select --</option>
                                                    <option value="Low"
                                                        {{ old('family_income') == 'Low' ? 'selected' : '' }}>Low</option>
                                                    <option value="Medium"
                                                        {{ old('family_income') == 'Medium' ? 'selected' : '' }}>Medium
                                                    </option>
                                                    <option value="High"
                                                        {{ old('family_income') == 'High' ? 'selected' : '' }}>High
                                                    </option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Returning Student Summary - shown when students are already selected from step 1 --}}
                            <div id="returningStudentSummary" style="display: none;">
                                <h5 class="mb-2">Selected Students</h5>
                                <p class="text-muted mb-3">Review the students you're about to re-enroll</p>

                                <div class="alert alert-info mb-3">
                                    Re-enrolling <strong id="returningStudentCount">0</strong> student(s).
                                </div>

                                <div id="nextGradeLevelBadge" class="mb-3">
                                    Promoting to: <strong id="promotingToGrade">-</strong>
                                </div>

                                <div id="selectedStudentsList" class="mb-3"
                                    style="max-height: 350px; overflow-y: auto;">
                                    <!-- Selected students will be rendered here -->
                                </div>
                            </div>

                            {{-- Existing Profile Selection - shown when "enroll" type is selected, students are loaded here --}}
                            <div id="existingProfileSelection" style="display: none;">
                                <h5 class="mb-2">Select Pending Student Profile</h5>
                                <p class="text-muted mb-3">Choose a pending student profile to enroll in their current
                                    grade level</p>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label small text-muted">Filter by Grade Level</label>
                                        <select class="form-select form-select-sm" id="existingProfileGradeFilter">
                                            <option value="">All Grade Levels</option>
                                            @php
                                                // Filter for students with 'pending' status profile in the ACTIVE school year
                                                $activeSchoolYearIdForFilter = $currentSchoolYear
                                                    ? $currentSchoolYear->id
                                                    : null;
                                                $pendingStudentGradeLevels = $students
                                                    ->filter(function ($s) use ($activeSchoolYearIdForFilter) {
                                                        $activeYearProfile = $activeSchoolYearIdForFilter
                                                            ? $s->profiles->firstWhere(
                                                                'school_year_id',
                                                                $activeSchoolYearIdForFilter,
                                                            )
                                                            : null;
                                                        return $activeYearProfile &&
                                                            $activeYearProfile->status === 'pending';
                                                    })
                                                    ->map(function ($s) use ($activeSchoolYearIdForFilter) {
                                                        $activeYearProfile = $activeSchoolYearIdForFilter
                                                            ? $s->profiles->firstWhere(
                                                                'school_year_id',
                                                                $activeSchoolYearIdForFilter,
                                                            )
                                                            : null;
                                                        return $activeYearProfile?->gradeLevel;
                                                    })
                                                    ->filter()
                                                    ->unique('id')
                                                    ->sortBy('level');
                                            @endphp
                                            @foreach ($pendingStudentGradeLevels as $level)
                                                <option value="{{ $level->id }}">{{ $level->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label small text-muted">Search</label>
                                        <input type="text" class="form-control form-control-sm"
                                            id="existingProfileSearch" placeholder="Search by name, LRN, or ID...">
                                    </div>
                                    <div class="col-md-3 d-flex align-items-end">
                                        <button type="button" class="btn btn-outline-primary btn-sm w-100"
                                            id="selectAllExistingProfiles">
                                            Select All
                                        </button>
                                    </div>
                                </div>

                                <!-- Selected Students Counter -->
                                <div id="existingProfileCounter" class="alert alert-success py-2 mb-3"
                                    style="display: none;">
                                    <strong id="existingProfileCount">0</strong> students selected
                                    <button type="button" class="btn btn-link btn-sm p-0 ms-2 text-danger"
                                        id="clearExistingProfileSelection">
                                        Clear all
                                    </button>
                                </div>

                                <div id="existingProfileResults" style="max-height: 350px; overflow-y: auto;">
                                    <!-- Students will be rendered by JavaScript -->
                                </div>
                            </div>

                            <div class="wizard-navigation">
                                <button type="button" class="btn btn-outline-secondary" id="step2Back">
                                    Back
                                </button>
                                <button type="button" class="btn btn-primary" id="step2Next">
                                    Continue
                                </button>
                            </div>
                        </div>

                        <!-- Step 3: Enroll to Class -->
                        <div class="wizard-panel" data-panel="3">
                            <h5 class="mb-3">Select Class</h5>

                            <div id="nextGradeLevelNotice" class="alert alert-info mb-3" style="display: none;">
                                <span id="nextGradeLevelText">Showing classes for the next grade level.</span>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Filter by Grade Level</label>
                                    <select class="form-select" id="gradeLevelFilter">
                                        <option value="">All Grade Levels</option>
                                        @php
                                            $gradeLevels = $classes
                                                ->map(fn($c) => $c->section->gradeLevel)
                                                ->unique('id')
                                                ->sortBy('id');
                                        @endphp
                                        @foreach ($gradeLevels as $level)
                                            <option value="{{ $level->id }}">{{ $level->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Search Class</label>
                                    <input type="text" class="form-control" id="classSearch"
                                        placeholder="Search by section name...">
                                </div>
                            </div>

                            <div id="classesContainer" style="max-height: 400px; overflow-y: auto;">
                                @foreach ($classes->sortBy(fn($c) => [$c->section->gradeLevel->id, $c->section->name]) as $class)
                                    @php
                                        $enrolled = $class->enrollments->count();
                                        $capacity = $class->capacity;
                                        $percentage = $capacity > 0 ? ($enrolled / $capacity) * 100 : 100;
                                        $isFull = $enrolled >= $capacity;

                                        if ($percentage >= 100) {
                                            $capacityClass = 'capacity-full';
                                        } elseif ($percentage >= 80) {
                                            $capacityClass = 'capacity-high';
                                        } elseif ($percentage >= 50) {
                                            $capacityClass = 'capacity-medium';
                                        } else {
                                            $capacityClass = 'capacity-low';
                                        }
                                    @endphp
                                    <div class="class-card {{ $isFull ? 'full' : '' }}"
                                        data-class-id="{{ $class->id }}"
                                        data-grade-level="{{ $class->section->gradeLevel->id }}"
                                        data-section-name="{{ strtolower($class->section->name) }}"
                                        data-full="{{ $isFull ? '1' : '0' }}">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1">
                                                    <span
                                                        class="badge bg-primary me-2">{{ $class->section->gradeLevel->name }}</span>
                                                    {{ $class->section->name }}
                                                </h6>
                                                <small class="text-muted">
                                                    School Year: {{ $currentSchoolYear->name ?? 'Current' }}
                                                </small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge {{ $isFull ? 'bg-danger' : 'bg-success' }}">
                                                    {{ $enrolled }}/{{ $capacity }}
                                                </span>
                                                @if ($isFull)
                                                    <div class="small text-danger mt-1">Full</div>
                                                @else
                                                    <div class="small text-success mt-1">{{ $capacity - $enrolled }} slots
                                                        left</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="class-capacity-bar">
                                            <div class="fill {{ $capacityClass }}"
                                                style="width: {{ min($percentage, 100) }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            @empty(!$classes)
                                <span class="p-3 mb-2 rounded text-white">No classes added in this SY. Contact School
                                    Admin</span>
                            @endempty
                        </div>

                        <div class="wizard-navigation">
                            <button type="button" class="btn btn-outline-secondary" id="step3Back">
                                Back
                            </button>
                            <button type="button" class="btn btn-primary" id="step3Next" disabled>
                                Review
                            </button>
                        </div>
                    </div>

                    <!-- Step 4: Review & Submit -->
                    <div class="wizard-panel" data-panel="4">
                        <h5 class="mb-3">Review Enrollment</h5>

                        <!-- Single Student Review (for new students or single returning student) -->
                        <div id="singleStudentReview">
                            <!-- Edit Mode Toggle for Returning Students -->
                            <div id="singleEditModeToggle" class="edit-mode-toggle" style="display: none;">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="singleEditModeSwitch">
                                    <label class="form-check-label" for="singleEditModeSwitch">
                                        Enable Editing
                                    </label>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="card h-100">
                                        <div class="card-header">
                                            Student Information
                                        </div>
                                        <div class="card-body" id="summaryStudentInfo">
                                            <!-- Static view for new students -->
                                            <div id="staticStudentInfo">
                                                <div class="summary-item">
                                                    <span class="summary-label">Name</span>
                                                    <span class="summary-value" id="summaryStudentName">-</span>
                                                </div>
                                                <div class="summary-item">
                                                    <span class="summary-label">LRN</span>
                                                    <span class="summary-value" id="summaryStudentLrn">-</span>
                                                </div>
                                                <div class="summary-item">
                                                    <span class="summary-label">Gender</span>
                                                    <span class="summary-value" id="summaryStudentGender">-</span>
                                                </div>
                                                <div class="summary-item">
                                                    <span class="summary-label">Birthdate</span>
                                                    <span class="summary-value" id="summaryStudentBirthdate">-</span>
                                                </div>
                                                <div class="summary-item">
                                                    <span class="summary-label">Address</span>
                                                    <span class="summary-value" id="summaryStudentAddress">-</span>
                                                </div>
                                            </div>
                                            <!-- Editable view for returning students -->
                                            <div id="editableStudentInfo" style="display: none;">
                                                <div class="editable-row">
                                                    <span class="editable-label">First Name</span>
                                                    <div class="editable-value">
                                                        <input type="text"
                                                            class="review-editable-field single-edit-field"
                                                            name="single_student[first_name]" id="editFirstName"
                                                            disabled>
                                                    </div>
                                                </div>
                                                <div class="editable-row">
                                                    <span class="editable-label">Last Name</span>
                                                    <div class="editable-value">
                                                        <input type="text"
                                                            class="review-editable-field single-edit-field"
                                                            name="single_student[last_name]" id="editLastName"
                                                            disabled>
                                                    </div>
                                                </div>
                                                <div class="editable-row">
                                                    <span class="editable-label">LRN</span>
                                                    <div class="editable-value">
                                                        <input type="text"
                                                            class="review-editable-field single-edit-field"
                                                            name="single_student[lrn]" id="editLrn" disabled>
                                                    </div>
                                                </div>
                                                <div class="editable-row">
                                                    <span class="editable-label">Gender</span>
                                                    <div class="editable-value">
                                                        <select class="review-editable-field single-edit-field"
                                                            name="single_student[gender]" id="editGender" disabled>
                                                            <option value="male">Male</option>
                                                            <option value="female">Female</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="editable-row">
                                                    <span class="editable-label">Birthdate</span>
                                                    <div class="editable-value">
                                                        <input type="date"
                                                            class="review-editable-field single-edit-field"
                                                            name="single_student[birthdate]" id="editBirthdate"
                                                            disabled>
                                                    </div>
                                                </div>
                                                <div class="editable-row">
                                                    <span class="editable-label">Address</span>
                                                    <div class="editable-value">
                                                        <input type="text"
                                                            class="review-editable-field single-edit-field"
                                                            name="single_student[address]" id="editAddress" disabled>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card h-100">
                                        <div class="card-header">
                                            Class Information
                                        </div>
                                        <div class="card-body">
                                            <div class="summary-item">
                                                <span class="summary-label">Grade Level</span>
                                                <span class="summary-value" id="summaryGradeLevel">-</span>
                                            </div>
                                            <div class="summary-item">
                                                <span class="summary-label">Section</span>
                                                <span class="summary-value" id="summarySectionName">-</span>
                                            </div>
                                            <div class="summary-item">
                                                <span class="summary-label">Capacity</span>
                                                <span class="summary-value" id="summaryCapacity">-</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Enrollment Status Selection -->
                            <div class="row g-3 mt-2">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header">
                                            Enrollment Status
                                        </div>
                                        <div class="card-body">
                                            <div class="row g-3">
                                                <!-- For new students -->
                                                <div id="newStudentStatusOptions">
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input enrollment-status-radio"
                                                            type="radio" name="enrollment_status_radio"
                                                            id="statusEnrolled" value="enrolled" checked>
                                                        <label class="form-check-label" for="statusEnrolled">
                                                            <span class="badge bg-success me-1">Regular</span>
                                                            New student enrolling for the first time
                                                        </label>
                                                    </div>
                                                    <div class="form-check form-check-inline mt-2">
                                                        <input class="form-check-input enrollment-status-radio"
                                                            type="radio" name="enrollment_status_radio"
                                                            id="statusTransferred" value="transferred">
                                                        <label class="form-check-label" for="statusTransferred">
                                                            <span class="badge bg-info me-1">Transferee</span>
                                                            Student transferring from another school
                                                        </label>
                                                    </div>
                                                </div>
                                                <!-- For returning students -->
                                                <div id="returningStudentStatusOptions" style="display: none;">
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input enrollment-status-radio"
                                                            type="radio" name="enrollment_status_radio"
                                                            id="statusReturning" value="enrolled" checked>
                                                        <label class="form-check-label" for="statusReturning">
                                                            <span class="badge bg-success me-1">Regular</span>
                                                            Continuing from previous school year
                                                        </label>
                                                    </div>
                                                    <div id="droppedStudentInfo" class="mt-2"
                                                        style="display: none;">
                                                        <div class="alert alert-info py-2 mb-0">
                                                            <small>This student previously dropped. They are being
                                                                re-enrolled.</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="guardianSummaryCard" class="mt-3">
                                <div class="card">
                                    <div class="card-header">
                                        Guardian Information
                                    </div>
                                    <div class="card-body">
                                        <!-- Static view for new students -->
                                        <div id="staticGuardianInfo">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="summary-item">
                                                        <span class="summary-label">Name</span>
                                                        <span class="summary-value" id="summaryGuardianName">-</span>
                                                    </div>
                                                    <div class="summary-item">
                                                        <span class="summary-label">Relationship</span>
                                                        <span class="summary-value"
                                                            id="summaryGuardianRelationship">-</span>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="summary-item">
                                                        <span class="summary-label">Email</span>
                                                        <span class="summary-value" id="summaryGuardianEmail">-</span>
                                                    </div>
                                                    <div class="summary-item">
                                                        <span class="summary-label">Phone</span>
                                                        <span class="summary-value" id="summaryGuardianPhone">-</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- Editable view for returning students -->
                                        <div id="editableGuardianInfo" style="display: none;">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="editable-row">
                                                        <span class="editable-label">First Name</span>
                                                        <div class="editable-value">
                                                            <input type="text"
                                                                class="review-editable-field single-edit-field"
                                                                name="single_student[guardian_first_name]"
                                                                id="editGuardianFirstName" disabled>
                                                        </div>
                                                    </div>
                                                    <div class="editable-row">
                                                        <span class="editable-label">Last Name</span>
                                                        <div class="editable-value">
                                                            <input type="text"
                                                                class="review-editable-field single-edit-field"
                                                                name="single_student[guardian_last_name]"
                                                                id="editGuardianLastName" disabled>
                                                        </div>
                                                    </div>
                                                    <div class="editable-row">
                                                        <span class="editable-label">Relationship</span>
                                                        <div class="editable-value">
                                                            <select class="review-editable-field single-edit-field"
                                                                name="single_student[guardian_relationship]"
                                                                id="editGuardianRelationship" disabled>
                                                                <option value="">-- Select --</option>
                                                                <option value="parent">Parent</option>
                                                                <option value="sibling">Sibling</option>
                                                                <option value="relative">Relative</option>
                                                                <option value="guardian">Guardian</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="editable-row">
                                                        <span class="editable-label">Email</span>
                                                        <div class="editable-value">
                                                            <input type="email"
                                                                class="review-editable-field single-edit-field"
                                                                name="single_student[guardian_email]"
                                                                id="editGuardianEmail" disabled>
                                                        </div>
                                                    </div>
                                                    <div class="editable-row">
                                                        <span class="editable-label">Phone</span>
                                                        <div class="editable-value">
                                                            <input type="text"
                                                                class="review-editable-field single-edit-field"
                                                                name="single_student[guardian_phone]"
                                                                id="editGuardianPhone" disabled>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Class History Section for returning students -->
                            <div id="classHistoryCard" class="mt-3" style="display: none;">
                                <div class="card">
                                    <div class="card-header">
                                        Class History & Attendance
                                    </div>
                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="class-history-table" id="singleClassHistoryTable">
                                                <thead>
                                                    <tr>
                                                        <th>School Year</th>
                                                        <th>Grade</th>
                                                        <th>Section</th>
                                                        <th>Attendance</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="singleClassHistoryBody">
                                                    <!-- Will be populated dynamically -->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-warning mt-3">
                                <strong>Note:</strong> The student will be enrolled in the selected class.
                                <span id="guardianEmailNote">An email with login credentials will be sent to the
                                    guardian.</span>
                            </div>
                        </div>

                        <!-- Multi-Student Carousel Review (for multiple returning students) -->
                        <div id="multiStudentReview" style="display: none;">
                            <div class="student-carousel">
                                <!-- Carousel Header -->
                                <div class="carousel-header">
                                    <div>
                                        <div class="carousel-counter">
                                            <span id="currentStudentIndex">1</span> of <span
                                                id="totalStudentsCount">0</span> Students
                                        </div>
                                    </div>
                                    <div class="carousel-nav-buttons">
                                        <button type="button" class="carousel-nav-btn" id="carouselPrev" disabled>
                                            ←
                                        </button>
                                        <button type="button" class="carousel-nav-btn" id="carouselNext">
                                            →
                                        </button>
                                    </div>
                                </div>

                                <!-- Class Info (Shared for all students) -->
                                <div class="card mb-3">
                                    <div class="card-header py-2">
                                        Enrolling to Class
                                    </div>
                                    <div class="card-body py-2">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong id="carouselGradeLevel">-</strong> -
                                                <span id="carouselSectionName">-</span>
                                            </div>
                                            <span class="badge bg-secondary" id="carouselCapacity">-</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Carousel Slides Container -->
                                <div class="carousel-slides-container" id="carouselSlidesContainer">
                                    <!-- Slides will be dynamically inserted here -->
                                </div>

                                <!-- Progress Dots -->
                                <div class="carousel-progress" id="carouselProgress">
                                    <!-- Dots will be dynamically inserted here -->
                                </div>

                                <!-- Confirmation Summary -->
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-muted">Confirmed Students:</span>
                                        <span class="badge bg-success fs-6" id="confirmedCountBadge">0 / 0</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-success" role="progressbar"
                                            id="confirmProgressBar" style="width: 0%"></div>
                                    </div>
                                </div>

                                <!-- All Confirmed Message -->
                                <div class="all-confirmed-message mt-3" id="allConfirmedMessage">
                                    <strong>All Students Reviewed!</strong>
                                    <p class="mb-0">You can now submit the enrollment.</p>
                                </div>
                            </div>

                            <div class="alert alert-info mt-3">
                                <strong>Bulk Enrollment:</strong> All confirmed students will be enrolled to <strong
                                    id="bulkClassName">-</strong>.
                            </div>
                        </div>

                        <!-- Sticky Submit Container for Step 4 -->
                        <div id="stickySubmitContainer" class="sticky-submit-container">
                            <div class="wizard-navigation">
                                <button type="button" class="btn btn-outline-secondary" id="step4Back">
                                    Back
                                </button>
                                <button type="submit" class="btn btn-success" id="submitEnrollment">
                                    Confirm Enrollment
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<!-- My Enrollments Modal -->
<div class="modal fade" id="enrollmentModal" tabindex="-1" aria-labelledby="enrollmentModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="enrollmentModalLabel">
                    {{ $enrollmentOwnerLabel }} This Year
                    <span class="badge bg-secondary ms-2" id="myEnrollmentsMatchCount">
                        {{ $teacherEnrollments->flatten()->count() }} students
                    </span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if ($teacherEnrollments->isEmpty())
                    <div class="text-center py-4">
                        <h6 class="text-muted">No Enrollments Yet</h6>
                        <p class="text-muted small">Students you enroll will appear here.</p>
                    </div>
                @else
                    <div class="mb-3">
                        <label for="enrollmentModalSearch" class="form-label mb-1">Search Students</label>
                        <input type="text" id="enrollmentModalSearch" class="form-control"
                            placeholder="Search by LRN or student name">
                    </div>
                    <div class="accordion" id="enrollmentAccordion">
                        @foreach ($teacherEnrollments as $classId => $enrollments)
                            @php $class = $enrollments->first()->class; @endphp
                            <div class="accordion-item" data-class-id="{{ $classId }}">
                                <h2 class="accordion-header">
                                    <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}"
                                        type="button" data-bs-toggle="collapse"
                                        data-bs-target="#class{{ $classId }}">
                                        <span
                                            class="badge bg-primary me-2">{{ $class->section->gradeLevel->name }}</span>
                                        {{ $class->section->name }}
                                        <span class="badge bg-secondary ms-2 js-enrollment-count"
                                            data-class-id="{{ $classId }}">{{ $enrollments->count() }}
                                            students</span>
                                    </button>
                                </h2>
                                <div id="class{{ $classId }}"
                                    class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}"
                                    data-bs-parent="#enrollmentAccordion">
                                    <div class="accordion-body p-0">
                                        <table class="table table-hover mb-0 js-my-enrollments-datatable"
                                            id="myEnrollmentsTable{{ $classId }}">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>LRN</th>
                                                    <th>Student Name</th>
                                                    <th>Enrolled On</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($enrollments as $enrollment)
                                                    <tr>
                                                        <td>{{ $enrollment->student->lrn ?? 'N/A' }}</td>
                                                        <td>{{ $enrollment->student->first_name }}
                                                            {{ $enrollment->student->last_name }}</td>
                                                        <td>{{ $enrollment->created_at->format('M d, Y h:i A') }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    {{-- DataTables loads globally from the base layout. --}}
    <script type="application/json" id="enrollment-page-data">@json($pageData + ['oldWizardInput' => $oldWizardInput, 'wizardErrorHints' => $wizardErrorHints])</script>
    @vite('resources/js/pages/enrollment/index.js')
@endpush
