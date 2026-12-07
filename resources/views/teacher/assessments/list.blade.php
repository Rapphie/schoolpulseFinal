@extends('base')

<x-vendor-scripts datatables />

@section('title', 'My Classes')

@section('content')
    <div class="container-fluid">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('teacher.assessments.list') }}">Grades</a></li>
                <li class="breadcrumb-item active">My Classes</li>
            </ol>
        </nav>

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if (isset($error))
            <div class="alert alert-warning">{{ $error }}</div>
        @elseif($classes->isEmpty())
            <div class="alert alert-info">You do not handle any subjects for the current school year.</div>
        @else
            <div class="card shadow mb-4">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="classTable" width="100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Grade</th>
                                    <th>Section Name</th>
                                    <th>Adviser</th>
                                    <th>My Subjects in this Class</th>
                                    <th class="text-center">Students</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($classes as $class)
                                    <tr>
                                        <td>
                                            {{ $class->section->gradeLevel->name }}

                                        </td>
                                        <td>

                                            {{ $class->section->name }}
                                        </td>
                                        <td>
                                            @if ($class->teacher)
                                                {{ $class->teacher->user->first_name }}
                                                {{ $class->teacher->user->last_name }}
                                                @if ($class->teacher_id == $teacher->id)
                                                    <span class="badge bg-primary ms-2">You</span>
                                                @endif
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $subjectsInClass = $class->schedules
                                                    ->map(fn($schedule) => $schedule->subject)
                                                    ->filter();
                                            @endphp
                                            @forelse($subjectsInClass->unique('id') as $subject)
                                                <span class="badge bg-info">{{ $subject->name }}</span>
                                            @empty
                                                <span class="badge bg-secondary">None</span>
                                            @endforelse
                                        </td>
                                        <td class="text-center">{{ $class->enrollments_count }} / {{ $class->capacity }}
                                        </td>
                                        <td>
                                            @php
                                                $classSchedules = $class->schedules;
                                                $uniqueSubjects = $classSchedules
                                                    ->map(fn($schedule) => $schedule->subject)
                                                    ->filter()
                                                    ->unique('id');
                                                $subjectsCount = $uniqueSubjects->count();
                                                $singleSubject = $subjectsCount === 1 ? $uniqueSubjects->first() : null;
                                            @endphp
                                            @if ($subjectsCount > 1)
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-primary d-flex align-items-center subject-modal-btn"
                                                    data-bs-toggle="modal" data-bs-target="#subjectModal"
                                                    data-class-id="{{ $class->id }}"
                                                    data-class-name="{{ $class->section->gradeLevel->name }} - {{ $class->section->name }}">
                                                    <i data-feather="edit-3" class="me-1"></i>
                                                    <span>Assessments</span>
                                                </button>
                                            @else
                                                <a href="{{ route('teacher.assessments.index', $class) }}@if ($singleSubject) ?subject_id={{ $singleSubject->id }} @endif"
                                                    class="btn btn-sm btn-outline-primary d-flex align-items-center">
                                                    <i data-feather="edit-3" class="me-1"></i>
                                                    <span>Assessments</span>
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Subject Selection Modal -->
    <div class="modal fade" id="subjectModal" tabindex="-1" aria-labelledby="subjectModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="subjectModalLabel">Select Subject for Assessment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Please select which subject you want to manage assessments for:</p>
                    <div class="mb-3">
                        <strong>Class: <span id="modalClassName"></span></strong>
                    </div>
                    <div id="subjectsList" class="d-grid gap-2">
                        <!-- Subjects will be populated by JavaScript -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/teacher/assessments-list.js')
@endpush
