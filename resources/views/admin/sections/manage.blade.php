@extends('base')

@section('title', 'Manage: ' . ($section->gradeLevel?->name ?? 'Unknown Grade') . '-' . $section->name)

@section('content')
    <div class="container-fluid">
        @php
            $gradeLevel = $section->gradeLevel->level ?? null;
            $isLowerGrade = !is_null($gradeLevel) && in_array($gradeLevel, [1, 2, 3]);
            $hasScheduleFormInput = old('subject_id') || old('teacher_id') || old('start_time') || old('end_time');
            $hasScheduleValidationErrors =
                $errors->has('subject_id') ||
                $errors->has('teacher_id') ||
                $errors->has('day_of_week') ||
                $errors->has('start_time') ||
                $errors->has('end_time');
            $showAddScheduleModalWithError = $isEditable && !$isLowerGrade && ($hasScheduleFormInput || $hasScheduleValidationErrors);
        @endphp
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.sections.index') }}">Classes</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Manage Class</li>
                    </ol>
                </nav>
                <h1 class="h3 mb-0 text-dark d-inline-flex align-items-center">
                    Manage: {{ $section->gradeLevel?->name ?? 'Unknown Grade' }}-{{ $section->name }}
                    @if ($isEditable)
                        <button type="button" class="btn btn-link text-secondary p-0 ms-2" data-bs-toggle="modal"
                            data-bs-target="#renameSectionModal" title="Rename Section">
                            <i class="fas fa-edit"></i>
                        </button>
                    @endif
                </h1>
                <p class="mb-0 text-muted">School Year: {{ $class->schoolYear?->name ?? 'N/A' }}</p>
            </div>
            <div class="d-flex justify-content-center gap-2">
                <button type="button" class="btn btn-outline-secondary btn-lg" data-bs-toggle="modal"
                    data-bs-target="#sectionHistoryModal">History</button>
                @if ($isEditable)
                    <form action="{{ route('admin.sections.destroy', $class) }}" method="POST"
                        onsubmit="return confirm('Are you sure you want to delete this section? This action cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-lg">Delete</button>
                    </form>
                @endif
            </div>
        </div>

        @if (!$isEditable)
            <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
                <i class="fas fa-info-circle me-2"></i>
                <div>You are viewing a historical school year (<strong>{{ $class->schoolYear?->name ?? 'N/A' }}</strong>). Editing is
                    disabled.</div>
            </div>
        @endif

        <div class="row">
            <!-- Adviser Card -->
            <div class="col-xl-4 col-md-6 mb-4">
                <div class="card border-left-primary shadow h-100">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                    {{ $section->gradeLevel?->name ?? 'Unknown Grade' }} Adviser
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-dark">
                                    {{ $class->teacher?->user?->first_name ?? 'Not' }}
                                    {{ $class->teacher?->user?->last_name ?? 'Assigned' }}
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-chalkboard-teacher fa-2x text-muted"></i>
                            </div>
                        </div>
                    </div>
                    @if ($isEditable)
                        <div class="card-footer text-center d-flex justify-content-center gap-2">
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                data-bs-target="#assignAdviserModal">
                                {{ $class->teacher ? 'Change' : 'Assign' }} Adviser
                            </button>
                            @if ($class->teacher)
                                <form action="{{ route('admin.sections.adviser.remove', $class) }}" method="POST"
                                    onsubmit="return confirm('Are you sure you want to remove the adviser from this class?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove Adviser</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <!-- Enrollment Card -->
            <div class="col-xl-4 col-md-6 mb-4">
                <div class="card border-left-info shadow h-100">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Enrollment</div>
                                <div class="h5 mb-0 font-weight-bold text-dark">{{ $class->enrollments->count() }} /
                                    {{ $class->capacity }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-users fa-2x text-muted"></i>
                            </div>
                        </div>
                    </div>
                    @if ($isEditable)
                        <div class="card-footer text-center">
                            <button class="btn btn-sm btn-outline-info" data-bs-toggle="modal"
                                data-bs-target="#updateCapacityModal">
                                Update Capacity
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Enrolled Students Table -->
        <div class="card shadow mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Enrolled Students</h6>
                @if ($isEditable)
                    <a href="{{ route('admin.enrollment.create', $class) }}"
                        class="btn btn-sm btn-primary d-flex align-items-center">
                        <i data-feather="plus" class="feather-sm me-1"></i> Enroll New Student
                    </a>
                @endif
            </div>
            <div class="card-body">
                @if ($class->enrollments->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-bordered" id="enrolledStudentsTable" width="100%">
                            <thead>
                                <tr>
                                    <th>LRN</th>
                                    <th>Name</th>
                                    <th>Gender</th>
                                    <th>Guardian</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($class->enrollments as $enrollment)
                                    <tr>
                                        <td>{{ $enrollment->student->lrn ?? 'N/A' }}</td>
                                        <td>{{ $enrollment->student->last_name }}, {{ $enrollment->student->first_name }}</td>
                                        <td>{{ ucfirst($enrollment->student->gender) }}</td>
                                        <td>{{ $enrollment->student->guardian?->user?->last_name ?? 'N/A' }}, {{ $enrollment->student->guardian?->user?->first_name ?? '' }} @if($enrollment->student->guardian)<span class="badge bg-secondary text-white ms-1">{{ $enrollment->student->guardian->relationship }}</span>@endif</td>
                                        <td class="d-flex gap-2">
                                            <a class="btn btn-sm btn-outline-primary"
                                                href="{{ route('admin.students.show', $enrollment->student) }}">
                                                View
                                            </a>

                                            @if ($isEditable)
                                                <a href="{{ route('admin.students.edit', $enrollment->student) }}"
                                                    class="btn btn-sm btn-outline-secondary">
                                                    Edit
                                                </a>

                                                <form
                                                    action="{{ route('admin.sections.students.destroy', [$section, $enrollment->student]) }}"
                                                    method="POST" class="m-0"
                                                    onsubmit="return confirm('Remove this student from the section? This cannot be undone.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-muted">No students are currently enrolled in this class.</p>
                @endif
            </div>
        </div>

        <!-- Class Schedule Table -->
        <div class="card shadow mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Class Schedule</h6>

            </div>
            <div class="card-body">
                @if ($subjects->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-hover" id="classScheduleTable" width="100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Subject</th>
                                    <th>Assigned Teacher</th>
                                    <th>Schedule</th>
                                    <th class="text-center no-sort">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($subjects as $subject)
                                    @php
                                        // Find the schedule for this specific subject in this class
                                        $schedule = $class->schedules->where('subject_id', $subject->id)->first();
                                        $sortTime = $schedule && $schedule->start_time && $schedule->start_time->format('H:i') !== '00:00'
                                            ? $schedule->start_time->format('H:i')
                                            : '24:00';
                                    @endphp
                                    <tr>
                                        <td class="fw-bold">{{ $subject->name }}</td>
                                        @if ($schedule)
                                            <td>{{ $schedule->teacher?->user?->first_name ?? 'Unassigned' }}
                                                {{ $schedule->teacher?->user?->last_name ?? '' }}</td>
                                            <td data-order="{{ $sortTime }}">
                                                @php
                                                    $dayArray = is_array($schedule->day_of_week)
                                                        ? $schedule->day_of_week
                                                        : explode(',', $schedule->day_of_week);
                                                @endphp
                                                <span class="d-block">
                                                    {{ implode(', ', array_map('ucfirst', array_map('trim', $dayArray))) }}</span>
                                                @php
                                                    $startTimeDisplay =
                                                        $schedule->start_time &&
                                                        $schedule->start_time->format('H:i') !== '00:00'
                                                            ? $schedule->start_time->format('g:i A')
                                                            : null;
                                                    $endTimeDisplay =
                                                        $schedule->end_time &&
                                                        $schedule->end_time->format('H:i') !== '00:00'
                                                            ? $schedule->end_time->format('g:i A')
                                                            : null;
                                                @endphp
                                                <small class="text-muted">{!! $startTimeDisplay ?? '<em>Not Set</em>' !!} -
                                                    {!! $endTimeDisplay ?? '<em>Not Set</em>' !!}</small>
                                            </td>
                                            <td class="align-middle text-center">
                                                @if ($isEditable)
                                                    <div class="d-flex justify-content-center gap-2 align-items-center">
                                                        <button class="btn btn-sm btn-outline-secondary edit-schedule-btn"
                                                            data-bs-toggle="modal" data-bs-target="#editScheduleModal"
                                                            data-schedule-id="{{ $schedule->id }}"
                                                            data-update-url="{{ route('admin.schedules.update', $schedule->id) }}"
                                                            data-class-id="{{ $class->id }}"
                                                            data-teacher-id="{{ $schedule->teacher_id }}"
                                                            data-days="{{ is_array($schedule->day_of_week) ? implode(',', $schedule->day_of_week) : $schedule->day_of_week }}"
                                                            data-start-time="{{ optional($schedule->start_time)->format('H:i') }}"
                                                            data-end-time="{{ optional($schedule->end_time)->format('H:i') }}"
                                                            data-room="{{ $schedule->room }}"
                                                            data-subject-id="{{ $schedule->subject_id }}"
                                                            data-subject-name="{{ $schedule->subject?->name }}"
                                                            data-is-lower-grade="{{ $isLowerGrade ? 'true' : 'false' }}">
                                                            Edit
                                                        </button>

                                                        @if (!$isLowerGrade)
                                                            <form
                                                                action="{{ route('admin.schedules.destroy', $schedule->id) }}"
                                                                method="POST" class="m-0"
                                                                onsubmit="return confirm('This action cannot be undone. Confirm to delete Schedule?');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button
                                                                    class="btn btn-sm btn-outline-danger">Remove</button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="text-muted"><em>View only</em></span>
                                                @endif
                                            </td>
                                        @else
                                            <td class="text-muted"><em>Not Assigned</em></td>
                                            <td class="text-muted" data-order="{{ $sortTime }}"><em>Not Set</em></td>
                                            <td class="text-center">
                                                @if ($isEditable)
                                                    @if (!$isLowerGrade)
                                                        <button class="btn btn-sm btn-primary assign-schedule-btn"
                                                            data-bs-toggle="modal" data-bs-target="#addScheduleModal"
                                                            data-subject-id="{{ $subject->id }}"
                                                            data-subject-name="{{ $subject->name }}">
                                                            Assign Schedule
                                                        </button>
                                                    @else
                                                        <span class="text-muted"><em>Assign an adviser to auto-create
                                                                schedules</em></span>
                                                    @endif
                                                @else
                                                    <span class="text-muted"><em>—</em></span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-muted">No subjects have been created for {{ $section->gradeLevel?->name ?? 'this grade level' }}
                        yet.
                        <a href="{{ route('admin.subjects.index') }}">Add subjects here.</a>
                    </p>
                @endif
            </div>
        </div>
    </div>

    @if ($isEditable && !$isLowerGrade)
        <!-- Add Schedule Modal -->
        <div class="modal fade" id="addScheduleModal" tabindex="-1" aria-labelledby="addScheduleModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addScheduleModalLabel">Add Schedule Entry</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('admin.sections.schedule.store', $class) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            @if (session('error') && $showAddScheduleModalWithError)
                                <div class="alert alert-danger" role="alert">
                                    {{ session('error') }}
                                </div>
                            @endif

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="subject_select" class="form-label">Subject</label>
                                    <select class="form-select @error('subject_id') is-invalid @enderror" id="subject_select"
                                        aria-describedby="subjectHelp">
                                        <option value="">-- Select a subject --</option>
                                        @foreach ($subjects as $subject)
                                            <option value="{{ $subject->id }}"
                                                {{ (string) old('subject_id') === (string) $subject->id ? 'selected' : '' }}>
                                                {{ $subject->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="subject_id" id="subject_id_input"
                                        value="{{ old('subject_id') }}">
                                    @error('subject_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="teacher_id" class="form-label">Teacher</label>
                                    <select class="form-select @error('teacher_id') is-invalid @enderror" name="teacher_id"
                                        required>
                                        <option value="">-- Select a teacher --</option>
                                        @foreach ($teachers as $teacher)
                                            <option value="{{ $teacher->id }}"
                                                {{ (string) old('teacher_id') === (string) $teacher->id ? 'selected' : '' }}>
                                                {{ $teacher->user?->first_name ?? 'Unknown' }}
                                                {{ $teacher->user?->last_name ?? 'Teacher' }}</option>
                                        @endforeach
                                    </select>
                                    @error('teacher_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <label class="form-label mb-0">Day(s) of the Week</label>
                                    <button class="btn btn-link btn-sm p-0" type="button"
                                        data-day-toggle="#adminDaySelector" aria-expanded="false"
                                        aria-controls="adminDaySelector" data-hide-label="Hide days">
                                        Change days
                                    </button>
                                </div>
                                <p class="small text-muted mb-2">Defaults to Monday through Friday. Expand if you need to
                                    adjust.</p>
                                <div id="adminDaySelector" class="day-selector d-none">
                                    @foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day)
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="checkbox" name="day_of_week[]"
                                                value="{{ $day }}" id="day_{{ $day }}"
                                                {{ is_array(old('day_of_week')) ? (in_array($day, old('day_of_week', [])) ? 'checked' : '') : 'checked' }}>
                                            <label class="form-check-label"
                                                for="day_{{ $day }}">{{ ucfirst($day) }}</label>
                                        </div>
                                    @endforeach
                                </div>
                                @error('day_of_week')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="start_time" class="form-label">Start Time <span
                                            class="text-danger">*</span></label>
                                    <select class="form-select @error('start_time') is-invalid @enderror" name="start_time"
                                        id="start_time" required></select>
                                    @error('start_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="end_time" class="form-label">End Time <span
                                            class="text-danger">*</span></label>
                                    <select class="form-select @error('end_time') is-invalid @enderror" name="end_time"
                                        id="end_time" required></select>
                                    @error('end_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Add to Schedule</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($isEditable)
        <!-- Edit Schedule Modal -->
        <div class="modal fade" id="editScheduleModal" tabindex="-1" aria-labelledby="editScheduleModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editScheduleModalLabel">Edit Schedule Entry</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="editScheduleForm" action="" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-body">
                            <input type="hidden" name="subject_id" id="edit_subject_id">
                            <input type="hidden" name="class_id" id="edit_class_id" value="{{ $class->id }}">
                            <input type="hidden" name="section_id" value="{{ $section->id }}">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_subject_display" class="form-label">Subject</label>
                                    <input type="text" id="edit_subject_display" class="form-control" disabled>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_teacher_id" class="form-label">Teacher</label>
                                    <select class="form-select" id="edit_teacher_id" name="teacher_id" required>
                                        <option value="">-- Select a teacher --</option>
                                        @foreach ($teachers as $teacher)
                                            <option value="{{ $teacher->id }}">{{ $teacher->user?->first_name ?? 'Unknown' }}
                                                {{ $teacher->user?->last_name ?? 'Teacher' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label mb-0">Day(s) of the Week</label>
                                <div class="small text-muted mb-2">Select the days for this schedule.</div>
                                <div id="editDaySelector">
                                    @foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day)
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input edit-day-checkbox" type="checkbox"
                                                name="day_of_week[]" value="{{ $day }}"
                                                id="edit_day_{{ $day }}">
                                            <label class="form-check-label"
                                                for="edit_day_{{ $day }}">{{ ucfirst($day) }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="edit_start_time" class="form-label">Start Time <span
                                            class="text-danger">*</span></label>
                                    <select class="form-select" name="start_time" id="edit_start_time" required></select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="edit_end_time" class="form-label">End Time <span
                                            class="text-danger">*</span></label>
                                    <select class="form-select" name="end_time" id="edit_end_time" required></select>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($isEditable)
        <!-- Assign Adviser Modal -->
        <div class="modal fade" id="assignAdviserModal" tabindex="-1" aria-labelledby="assignAdviserModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="assignAdviserModalLabel">Assign Adviser</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('admin.sections.adviser.assign', $class) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="adviser_search" class="form-label">Select Teacher</label>
                                <div class="position-relative">
                                    <input type="text" class="form-control adviser-input" id="adviser_search"
                                        placeholder="Search for a teacher..." autocomplete="off"
                                        value="{{ $class->teacher?->user ? $class->teacher->user->first_name . ' ' . $class->teacher->user->last_name : '' }}">
                                    <input type="hidden" name="teacher_id" id="adviser_teacher_id"
                                        value="{{ $class->teacher_id ?? '' }}" required>
                                    <div class="dropdown-menu adviser-menu w-100" id="adviserDropdown"></div>
                                </div>
                                <div class="form-text">Type to search teachers by name.</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($isEditable)
        <!-- Update Capacity Modal -->
        <div class="modal fade" id="updateCapacityModal" tabindex="-1" aria-labelledby="updateCapacityModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-sm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="updateCapacityModalLabel">Update Classroom Capacity</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('admin.sections.capacity.update', $class) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="capacity" class="form-label">Capacity <span
                                        class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="capacity" name="capacity"
                                    value="{{ $class->capacity }}" min="1" required>
                                <div class="form-text">Current enrollment: {{ $class->enrollments->count() }} students
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Capacity</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Rename Section Modal -->
        <div class="modal fade" id="renameSectionModal" tabindex="-1" aria-labelledby="renameSectionModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="renameSectionModalLabel">Rename Section</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('admin.sections.rename', $section) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="section_name" class="form-label">Section Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="section_name" name="name"
                                    value="{{ $section->name }}" required>
                                <div class="form-text">Grade Level: {{ $section->gradeLevel?->name ?? 'Unknown Grade' }}</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
    
    <!-- Section/Class History Modal -->
    <div class="modal fade" id="sectionHistoryModal" tabindex="-1" aria-labelledby="sectionHistoryModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="sectionHistoryModalLabel">Section/Class History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body w-100 col-md-8 col-sm-8 col-lg-8 col-xl-8">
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
        $sectionManagePageData = [
            'sectionHistory' => $sectionHistory ?? [],
            'sectionManageBaseUrl' => route('admin.sections.manage', $section),
            'shouldReopenAddScheduleModal' => $showAddScheduleModalWithError,
            'oldSubjectId' => old('subject_id'),
            'isLowerGradeSection' => $isLowerGrade,
            'oldStartTime' => old('start_time'),
            'oldEndTime' => old('end_time'),
            'classId' => $class->id,
            'teachersList' => $teachers->map(fn ($t) => [
                'id' => $t->id,
                'name' => trim(($t->user?->first_name ?? 'Unknown').' '.($t->user?->last_name ?? 'Teacher')),
            ])->values(),
            'currentTeacherId' => $class->teacher_id,
        ];
    @endphp
    <script type="application/json" id="section-manage-page-data">@json($sectionManagePageData)</script>
    @vite('resources/js/pages/admin/section-manage.js')
@endpush
