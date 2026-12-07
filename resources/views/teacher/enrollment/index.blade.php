@extends('base')

<x-vendor-scripts datatables />

@section('title', 'Student Enrollment')

@push('styles')
    @vite('resources/css/pages/enrollment.css')
@endpush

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

        @include('teacher.enrollment.quick-stats', ['quickStats' => $quickStats])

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
