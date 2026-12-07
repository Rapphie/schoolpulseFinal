@extends('base')

<x-vendor-scripts datatables />

@section('title', 'View Class: ' . $class->section->name)

@section('content')
    @php
        $isAdviser = $isAdviser ?? $teacher && (int) $class->teacher_id === (int) $teacher->id;
        $subjects = $subjects ?? collect();
        $assignableTeachers = $assignableTeachers ?? collect();
        $gradeLevel = $class->section->gradeLevel->level ?? null;
        $isLowerGrade = !is_null($gradeLevel) && in_array($gradeLevel, [1, 2, 3]);
    @endphp
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('teacher.classes') }}">My Classes</a></li>
                        <li class="breadcrumb-item active" aria-current="page">View Class</li>
                    </ol>
                </nav>
                <h1 class="h3 mb-0 text-dark d-inline-flex align-items-center">
                    {{ $class->section->gradeLevel->name }} -
                    {{ $class->section->name }}
                    @if ($isAdviser && $class->schoolYear->is_active)
                        <button type="button" class="btn btn-link text-secondary p-0 ms-2" data-bs-toggle="modal"
                            data-bs-target="#renameSectionModal" title="Rename Section">
                            <i class="fas fa-edit"></i>
                        </button>
                    @endif
                </h1>
                <p class="mb-0 text-muted">School Year: {{ $class->schoolYear->name }}</p>
            </div>
            @if ($isAdviser)
                <div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal"
                        data-bs-target="#sectionHistoryModal">
                        <i data-feather="history" class="icon-sm me-1"></i> History
                    </button>
                </div>
            @endif
        </div>

        <div class="row">
    @include('teacher.classes.cards')

    @include('teacher.classes.class-schedule')

    @include('teacher.classes.modals/manage-schedule')

    @include('teacher.classes.modals/enroll-student')

    @include('teacher.classes.modals/section-history')

@endsection

@push('scripts')
    @php
        $classesViewPageData = [
            'isAdviser' => (bool) $isAdviser,
            'isLowerGradeSection' => (bool) $isLowerGrade,
            'sectionHistory' => $sectionHistory ?? [],
            'classViewBaseUrl' => route('teacher.classes.view', $class),
            'shouldOpenEnrollModal' => $errors->any() || session('error'),
        ];
    @endphp
    <script type="application/json" id="classes-view-page-data">@json($classesViewPageData)</script>
    @vite('resources/js/pages/teacher/classes-view.js')
@endpush
