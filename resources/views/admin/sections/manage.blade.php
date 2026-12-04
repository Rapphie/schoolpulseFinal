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

    @include('admin.sections.schedule-and-modals')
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


<x-vendor-scripts datatables />