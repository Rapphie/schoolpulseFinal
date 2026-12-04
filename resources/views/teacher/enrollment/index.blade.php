@extends('base')

@section('title', 'Student Enrollment')

@push('styles')
    @vite('resources/css/pages/enrollment.css')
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
                    <a data-async-export href="{{ route($enrollmentExportMineRoute) }}" class="btn btn-outline-secondary btn-sm"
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
                <a data-async-export href="{{ route($enrollmentExportAllRoute, ['school_year_id' => $currentSchoolYear?->id]) }}"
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

        @include('teacher.enrollment.quick-stats')

        @include('teacher.enrollment.wizard')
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


<x-vendor-scripts datatables />