{{-- Enrollment page partial: wizard-stepper-step1. Included from teacher/enrollment/index.blade.php. --}}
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

