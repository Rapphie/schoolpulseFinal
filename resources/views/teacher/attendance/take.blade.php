@extends('base')

<x-vendor-scripts jquery />

@section('title', 'Take Attendance')

@section('content')
    @if ($isActiveQuarterLocked)
        <div class="alert alert-warning d-flex align-items-start mb-3" role="alert">
            <i class="fas fa-lock mt-1 me-2"></i>
            <div>
                <strong>{{ $activeQuarter?->name ?? 'Active quarter' }} is locked.</strong>
                Attendance saving is disabled until an administrator unlocks this quarter.
                @if ($activeQuarterLockReason)
                    <span class="badge bg-warning text-dark ms-1">{{ $activeQuarterLockReason }}</span>
                @endif
            </div>
        </div>
    @endif

    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Class Selection</h6>
                </div>
                <div class="card-body">
                    <form id="classSelectionForm">
                        <div class="mb-3">
                            <label for="quarter" class="form-label">Quarter <span class="text-danger">*</span></label>
                            @if ($activeQuarter)
                                <input type="text" class="form-control" value="{{ $activeQuarter->name }}" readonly
                                    disabled>
                                <input type="hidden" id="quarter" name="quarter" value="{{ $activeQuarter->name }}"
                                    required>
                                <small class="form-text text-muted">Current active quarter is automatically
                                    selected.</small>
                            @else
                                <div class="alert alert-warning py-2 mb-0">
                                    <small><i class="fa fa-exclamation-triangle me-1"></i> No active quarter found. Please
                                        contact the administrator.</small>
                                </div>
                                <input type="hidden" id="quarter" name="quarter" value="" required>
                            @endif
                        </div>
                        <div class="mb-3">
                            <!-- Grade level selection removed: only section and quarter are selectable -->
                        </div>
                        <div class="mb-3">
                            <label for="section_id" class="form-label">Section <span class="text-danger">*</span></label>
                            <div class="dropdown" id="sectionDropdownWrapper">
                                <button class="form-select text-start" type="button" id="sectionDropdownBtn"
                                    data-bs-toggle="dropdown" aria-expanded="false" style="text-align:left;">
                                    <span id="sectionDropdownSelected" class="text-start">Select Section</span>
                                </button>
                                <ul class="dropdown-menu w-100" id="sectionDropdownMenu"
                                    aria-labelledby="sectionDropdownBtn" style="max-height:200px;overflow-y:auto;">
                                    <li class="px-3 py-2">
                                        <input type="text" class="form-control" id="sectionDropdownSearch"
                                            placeholder="Search section...">
                                    </li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>

                                    @foreach ($sections as $class)
                                        <li>
                                            <span class="dropdown-item section-option" style="cursor:pointer;"
                                                data-id="{{ $class->section->id }}"
                                                data-section-id="{{ $class->section->id }}"
                                                data-class-id="{{ $class->id }}"
                                                data-is-adviser="{{ (int) ((int) $class->teacher_id === (int) $teacherId) }}"
                                                data-grade-level="{{ (int) ($class->section->gradeLevel->level ?? 0) }}">
                                                {{ 'Grade ' . ($class->section->gradeLevel->level ?? 'Error') }} -
                                                {{ $class->section->name }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                                <input type="hidden" id="section_id" name="section_id" required>
                            </div>
                            <small class="form-text text-muted">Only your assigned sections are shown. Click to search and
                                select.</small>
                            <div class="alert alert-warning py-2 mt-2 mb-0 {{ $sections->isEmpty() ? '' : 'd-none' }}"
                                id="noHandledSubjectWarning" role="alert">
                                <i class="fa fa-exclamation-triangle me-1"></i>
                                <span id="noHandledSubjectWarningText">You do not have any handled subjects yet. Please
                                    contact the administrator.</span>
                            </div>
                        </div>

                        <div class="mb-3 d-none" id="allDayToggleWrapper">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="allDayToggle" name="all_day">
                                <label class="form-check-label fw-bold" for="allDayToggle">
                                    Apply to All Subjects of the Day
                                </label>
                            </div>
                            <div class="alert alert-warning py-2 mt-2 mb-0 d-none" id="allDayGradeWarning" role="alert">
                                All-subject attendance marks all scheduled class subjects, including those not handled by
                                you.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="subject_id" class="form-label">Subject <span class="text-danger">*</span></label>
                            <div class="dropdown" id="subjectDropdownWrapper">
                                <button class="form-select text-start" type="button" id="subjectDropdownBtn"
                                    data-bs-toggle="dropdown" aria-expanded="false" style="text-align:left;">
                                    <span id="subjectDropdownSelected" class="text-start">Select Subject</span>
                                </button>
                                <ul class="dropdown-menu w-100" id="subjectDropdownMenu"
                                    aria-labelledby="subjectDropdownBtn" style="max-height:200px;overflow-y:auto;">
                                    <li class="px-3 py-2">
                                        <input type="text" class="form-control" id="subjectDropdownSearch"
                                            placeholder="Search subject...">
                                    </li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li id="subjectDropdownLoading" class="px-3 py-2 text-muted">
                                        Please select a section first
                                    </li>
                                    <!-- Subjects will be loaded dynamically when section is selected -->
                                </ul>
                                <input type="hidden" id="subject_id" name="subject_id" required>
                            </div>
                            <small class="form-text text-muted">Select a section first to load available subjects.</small>
                        </div>

                        <div class="mb-3">
                            <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="date" name="date"
                                value="{{ date('Y-m-d') }}" required>
                        </div>
                        <button type="button" id="loadStudentsBtn" class="btn btn-primary">Load Students</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Class Information</h6>
                </div>
                <div class="card-body">
                    <div id="classInfo" style="display: none;">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Section:</strong> <span id="info-section"></span></p>
                                <p><strong>Subject:</strong> <span id="info-subject"></span></p>
                                <p><strong>Code:</strong> <span id="info-subject-code"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Schedule:</strong> <span id="info-schedule"></span></p>
                                <p><strong>Room:</strong> <span id="info-room"></span></p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <p><strong>Total Students:</strong> <span id="info-students"></span></p>
                            </div>
                        </div>
                    </div>
                    <div id="noClassInfo" class="text-center py-4">
                        <p class="text-muted">Select a class to view information</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card shadow mb-4" id="attendanceCard" style="display: none;">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Attendance Sheet</h6>
            <div>
                <div class="dropdown d-inline-block me-2">
                    <button type="button" class="btn btn-success btn-sm dropdown-toggle" id="markAllDropdown"
                        data-bs-toggle="dropdown" aria-expanded="false" @disabled($isActiveQuarterLocked)>
                        <i data-feather="check-square" class="align-middle"></i> Mark All
                    </button>
                    <ul class="dropdown-menu" aria-labelledby="markAllDropdown">
                        <li><a class="dropdown-item mark-all-status" href="#" data-status="present">Present</a>
                        </li>
                        <li><a class="dropdown-item mark-all-status" href="#" data-status="absent">Absent</a></li>
                        <li><a class="dropdown-item mark-all-status" href="#" data-status="late">Late</a></li>
                        <li><a class="dropdown-item mark-all-status" href="#" data-status="excused">Excused</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="card-body">
            <!-- Search input for attendance sheet -->
            <div class="mb-3">
                <input type="text" id="attendanceSearchInput" class="form-control"
                    placeholder="Search student by name or ID...">
            </div>
            <form id="attendanceForm" action="#" method="POST">
                @csrf
                <input type="hidden" name="section_id" id="form_section_id">
                <input type="hidden" name="subject_id" id="form_subject_id">
                <input type="hidden" name="date" id="form_date">
                <input type="hidden" name="quarter" id="form_quarter">
                <div class="table-responsive">
                    <table class="table table-bordered" id="studentsTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="10%">Student ID</th>
                                <th width="30%">Name</th>
                                <th width="15%">Status</th>
                                <th width="40%">Remarks</th>
                            </tr>
                        </thead>
                        <tbody id="studentsTableBody">
                            <!-- Students will be loaded here dynamically -->
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button type="button" class="btn btn-secondary me-2" id="cancelBtn">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveAttendanceBtn" @disabled($isActiveQuarterLocked)>Save Attendance</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Attendance Summary Modal -->
    <div class="modal fade" id="attendanceSummaryModal" tabindex="-1" aria-labelledby="attendanceSummaryModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="attendanceSummaryModalLabel">Attendance Summary</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-success mb-3" id="successAlert">
                        <i class="fa fa-check-circle"></i> Attendance has been successfully recorded.
                    </div>
                    <p><strong>Total Students:</strong> <span id="summary-total-students"></span></p>
                    <hr>
                    <h6>Absentees</h6>
                    <p><strong>Total Absents:</strong> <span id="summary-total-absent"></span></p>
                    <p><strong>Male Absents:</strong> <span id="summary-male-absent"></span></p>
                    <p><strong>Female Absents:</strong> <span id="summary-female-absent"></span></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Error Modal -->
    <div class="modal fade" id="errorModal" tabindex="-1" aria-labelledby="errorModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="errorModalTitle">Error</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="errorModalBody"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @php
        $attendanceTakePageData = [
            'isActiveQuarterLocked' => (bool) $isActiveQuarterLocked,
            'subjectsBySectionUrl' => route('teacher.subjects.by-section', ['section' => ':sectionId']),
            'getStudentsUrl' => route('teacher.attendance.get-students'),
            'saveUrl' => route('teacher.attendance.save'),
        ];
    @endphp
    <script type="application/json" id="attendance-take-page-data">@json($attendanceTakePageData)</script>
    @vite('resources/js/pages/attendance/take.js')
@endpush
