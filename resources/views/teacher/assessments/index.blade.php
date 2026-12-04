@extends('base')

@section('title', 'Grade Management - ' . $class->section->name)

@section('head')
    @vite('resources/css/pages/assessments.css')
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('teacher.assessments.list') }}">Grades</a></li>
                    <li class="breadcrumb-item">My Classes</li>
                    <li class="breadcrumb-item active" aria-current="page">Grade Management</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h4>Grade Management - {{ $class->section->gradeLevel->name }} {{ $class->section->name }}</h4>
                    @if ($selectedSubject)
                        <span class="badge bg-info">{{ $selectedSubject->name }}</span>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-2">
                    Subject:
                    @if ($subjects->count() > 1)
                        <select id="subjectFilter" class="form-select form-select-sm" style="width: 200px;">
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}"
                                    {{ $selectedSubject && $selectedSubject->id == $subject->id ? 'selected' : '' }}>
                                    {{ $subject->name }}
                                </option>
                            @endforeach
                        </select>
                    @elseif($selectedSubject)
                        <span class="badge bg-primary">{{ $selectedSubject->name }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @php
        $initialQuarterLocked = (bool) ($quarterLocks[1]['is_locked'] ?? false);
        $areAllQuartersLocked = collect($quarterLocks)->every(fn($lock) => (bool) ($lock['is_locked'] ?? false));
    @endphp

    @if ($studentsData->isEmpty())
        <div class="alert alert-info">
            <h5>No Students Found</h5>
            <p>There are no students enrolled in this class yet.</p>
        </div>
    @else
        <!-- Oral Participation Info Banner -->
        <div class="alert alert-info py-2 px-3 d-flex align-items-center mb-3 shadow-sm" role="alert">
            <i class="fas fa-comments me-2 text-primary"></i>
            <div class="flex-grow-1 small">
                <strong>Oral Participation:</strong> The "OP" column is linked to Oral Participation.
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary btn-sm" id="openRecitationMode" data-bs-toggle="modal"
                    data-bs-target="#recitationModeModal">
                    <i class="fas fa-chalkboard-teacher me-1"></i> Recitation Mode
                </button>
                <button type="button" id="configureWeightsBtn"
                    class="btn btn-secondary btn-sm text-white {{ $areAllQuartersLocked ? 'disabled' : '' }}"
                    data-bs-toggle="modal" data-bs-target="#configureWeightsModal">
                    <i class="fas fa-balance-scale me-1"></i> Configure Weights
                </button>
                <a href="{{ route('teacher.oral-participation.index', $class) }}@if ($selectedSubject) ?subject_id={{ $selectedSubject->id }} @endif"
                    id="manageOralParticipationLink"
                    class="btn btn-outline-primary btn-sm {{ $areAllQuartersLocked ? 'disabled' : '' }}"
                    title="Manage Oral Participation"
                    @if ($areAllQuartersLocked) aria-disabled="true" tabindex="-1" @endif>
                    <i class="fas fa-external-link-alt"></i>
                </a>
            </div>
        </div>

    @include('teacher.assessments.index.recitation-mode-modal')
    @include('teacher.assessments.index.configure-weights-modal')
        <!-- Quarter Tabs -->
        <div class="card shadow grade-management-card" id="gradeManagementCard">
            <div class="card-header p-0">
                <ul class="nav nav-tabs nav-tabs-lg" id="quarterTabs" role="tablist">
                    @for ($quarter = 1; $quarter <= 4; $quarter++)
                        @php
                            $isQuarterLocked = (bool) ($quarterLocks[$quarter]['is_locked'] ?? false);
                        @endphp
                        <li class="nav-item" role="presentation">
                            <button
                                class="nav-link {{ $quarter === 1 ? 'active' : '' }} {{ $isQuarterLocked ? 'text-warning' : '' }}"
                                id="quarter{{ $quarter }}-tab" data-bs-toggle="tab"
                                data-bs-target="#quarter{{ $quarter }}" type="button" role="tab"
                                aria-controls="quarter{{ $quarter }}"
                                aria-selected="{{ $quarter === 1 ? 'true' : 'false' }}">
                                @if ($isQuarterLocked)
                                    <i class="fas fa-lock me-2" title="Quarter {{ $quarter }} is locked"></i>
                                @else
                                    <i class="fas fa-calendar-alt me-2"></i>
                                @endif
                                Quarter {{ $quarter }}
                            </button>
                        </li>
                    @endfor
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="finalGrade-tab" data-bs-toggle="tab" data-bs-target="#finalGrade"
                            type="button" role="tab" aria-controls="finalGrade" aria-selected="false">
                            <i class="fas fa-chart-line me-2"></i>Final Grade
                        </button>
                    </li>
                    <li class="nav-item ms-auto d-flex align-items-center px-2" role="presentation">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="toggleFullscreen"
                            title="Enter fullscreen" aria-label="Enter fullscreen">
                            <i data-feather="maximize"></i>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body p-0">
                <div class="student-search-toolbar p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <label for="studentSearchInput" class="mb-0 fw-semibold">Search:</label>
                            <input type="text" id="studentSearchInput" class="form-control form-control-sm"
                                style="width: 260px;" placeholder="Male/Female, last name, or first name">
                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                id="clearStudentSearch">Clear</button>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge text-bg-warning grade-save-status text-white" id="quarterLockIndicator"
                                style="display: none;">
                                <i class="fas fa-lock me-1"></i><span id="quarterLockReason"></span>
                            </span>
                            <span class="badge text-bg-success grade-save-status" id="gradeSaveState"
                                title="Saved">Saved</span>
                        </div>
                    </div>
                </div>

                @php
                    $maleStudents = $studentsData->filter(
                        fn($studentData) => strtolower((string) ($studentData['student']->gender ?? '')) === 'male',
                    );
                    $femaleStudents = $studentsData->filter(
                        fn($studentData) => strtolower((string) ($studentData['student']->gender ?? '')) === 'female',
                    );
                    $unspecifiedStudents = $studentsData->filter(
                        fn($studentData) => !in_array(
                            strtolower((string) ($studentData['student']->gender ?? '')),
                            ['male', 'female'],
                            true,
                        ),
                    );
                    $studentsGroupedByGender = collect([
                        'male' => $maleStudents,
                        'female' => $femaleStudents,
                    ]);

                    if ($unspecifiedStudents->isNotEmpty()) {
                        $studentsGroupedByGender->put('unspecified', $unspecifiedStudents);
                    }

                    $genderGroupLabels = [
                        'male' => 'MALE',
                        'female' => 'FEMALE',
                        'unspecified' => 'UNSPECIFIED',
                    ];
                @endphp
                <div class="tab-content" id="quarterTabContent">
                    @for ($quarter = 1; $quarter <= 4; $quarter++)
                        @php
                            $isQuarterLocked = (bool) ($quarterLocks[$quarter]['is_locked'] ?? false);
                        @endphp
                        <div class="tab-pane fade {{ $quarter === 1 ? 'show active' : '' }}"
                            id="quarter{{ $quarter }}" role="tabpanel"
                            aria-labelledby="quarter{{ $quarter }}-tab">

                            @if ($isQuarterLocked)
                                <div class="alert alert-warning py-1 px-2 mb-2 d-flex align-items-center gap-2"
                                    style="font-size: 0.85rem;">
                                    <i class="fas fa-lock"></i>
                                    <span>Quarter {{ $quarter }} is locked
                                        ({{ $quarterLocks[$quarter]['lock_reason_label'] ?? 'Locked' }}).</span>
                                </div>
                            @endif

                            <div class="table-responsive">
                                <table class="table table-bordered grade-table mb-0" data-quarter="{{ $quarter }}">
                                    <thead class="sticky-top">
                                        @php
                                            $quarterAssessments = $assessments->get($quarter, collect());
                                            // Build types array with labels and percentages from controller data
                                            $types = [];
                                            foreach ($assessmentTypeLabels as $typeKey => $label) {
                                                $weight = ($assessmentTypeWeights[$typeKey] ?? 0) * 100;
                                                $types[$typeKey] = $label . ' (' . number_format($weight, 0) . '%)';
                                            }
                                            $limitedAssessments = [];
                                        @endphp

                                        <tr>
                                            <th rowspan="3" class="student-name">LEARNERS' NAMES</th>
                                            @foreach ($types as $type => $label)
                                                @php
                                                    $availableAssessments = $quarterAssessments->get($type, collect());

                                                    if ($type === 'performance_tasks') {
                                                        $opAssessment = $availableAssessments->firstWhere(
                                                            'type',
                                                            'oral_participation',
                                                        );
                                                        $otherAssessments = $availableAssessments->where(
                                                            'type',
                                                            '!=',
                                                            'oral_participation',
                                                        );

                                                        if (!$opAssessment) {
                                                            // If no OP assessment exists for this quarter, create a placeholder.
                                                            $opAssessment = (object) [
                                                                'id' => -999, // Virtual ID
                                                                'name' => 'Oral Participation',
                                                                'type' => 'oral_participation',
                                                                'max_score' => null, // View will display "--" until OP sessions are added
                                                            ];
                                                        }
                                                        // Re-assemble the collection with OP guaranteed to be first.
                                                        $finalAssessments = collect([$opAssessment])->merge(
                                                            $otherAssessments,
                                                        );
                                                    } else {
                                                        $finalAssessments = $availableAssessments;
                                                    }

                                                    $baseCount =
                                                        $fixedAssessmentCounts[$type] ?? $finalAssessments->count();
                                                    $limitedAssessments[$type] = $finalAssessments->take($baseCount);

                                                    // +3 for Total, PS, and Weighted Score columns
                                                    $colCount = $limitedAssessments[$type]->count() + 3;
                                                @endphp
                                                <th colspan="{{ $colCount }}" class="type-header">
                                                    {{ $label }}
                                                </th>
                                            @endforeach
                                            <th rowspan="2" class="grade-col">Initial Grade</th>
                                            <th rowspan="2" class="grade-col">FINAL</th>
                                        </tr>

                                        <tr>
                                            @foreach ($types as $type => $label)
                                                @php
                                                    $typeAssessments = $limitedAssessments[$type] ?? collect();
                                                    $ptCounter = 1;
                                                @endphp
                                                @foreach ($typeAssessments as $index => $assessment)
                                                    @php
                                                        // Check if assessment is oral participation by type
                                                        $isOralParticipation =
                                                            $assessment->type === 'oral_participation';
                                                    @endphp
                                                    <th class="assessment-header position-relative {{ $isOralParticipation ? 'oral-participation-header' : '' }}"
                                                        title="{{ $isOralParticipation ? 'Oral Participation (linked)' : $assessment->name }}">
                                                        @if ($isOralParticipation)
                                                            <span
                                                                title="Oral Participation - Edit in Oral Participation page">OP</span>
                                                        @else
                                                            {{ $ptCounter++ }}
                                                        @endif
                                                    </th>
                                                @endforeach
                                                <th class="assessment-header">Total</th>
                                                <th class="assessment-header">PS</th>
                                                <th class="assessment-header">WS</th>
                                            @endforeach
                                        </tr>

                                        <tr>
                                            @foreach ($types as $type => $label)
                                                @php
                                                    $typeAssessments = $limitedAssessments[$type] ?? collect();
                                                    $typeWeight = ($assessmentTypeWeights[$type] ?? 0) * 100;
                                                @endphp
                                                @foreach ($typeAssessments as $index => $assessment)
                                                    @php
                                                        if ($assessment->max_score !== null) {
                                                            $maxScoreDisplay =
                                                                fmod($assessment->max_score, 1) === 0.0
                                                                    ? number_format($assessment->max_score, 0)
                                                                    : rtrim(
                                                                        rtrim(
                                                                            number_format(
                                                                                $assessment->max_score,
                                                                                2,
                                                                                '.',
                                                                                '',
                                                                            ),
                                                                            '0',
                                                                        ),
                                                                        '.',
                                                                    );
                                                        } else {
                                                            $maxScoreDisplay = '--';
                                                        }
                                                        // Check if assessment is oral participation by type
                                                        $isOralParticipation =
                                                            $assessment->type === 'oral_participation';
                                                    @endphp
                                                    <th
                                                        class="highest-score-row {{ $isOralParticipation ? 'oral-participation-cell' : '' }}">
                                                        @if ($isOralParticipation)
                                                            <span style="font-size: 10px;"
                                                                title="Edit in Oral Participation page">{{ $maxScoreDisplay }}</span>
                                                        @else
                                                            <input type="number"
                                                                class="max-score-input {{ $isQuarterLocked ? 'readonly' : '' }}"
                                                                data-assessment-id="{{ $assessment->id }}"
                                                                value="{{ $assessment->max_score !== null ? $maxScoreDisplay : '' }}"
                                                                max="1000"
                                                                style="width: 30px; border: none; background: transparent; text-align: center; font-weight: bold;"
                                                                placeholder="--" {{ $isQuarterLocked ? 'readonly' : '' }}
                                                                title="{{ $isQuarterLocked ? 'Locked: ' . ($quarterLocks[$quarter]['lock_reason_label'] ?? 'Locked') : '' }}">
                                                        @endif
                                                    </th>
                                                @endforeach
                                                <th class="highest-score-row">Total</th>
                                                <th class="highest-score-row">100.00</th>
                                                <th class="highest-score-row">{{ number_format($typeWeight) }}%</th>
                                            @endforeach
                                            <th class="highest-score-row">100.00</th>
                                            <th class="highest-score-row">100</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $quarterTotalColumns = 3;
                                            foreach ($types as $type => $label) {
                                                $quarterTotalColumns +=
                                                    ($limitedAssessments[$type] ?? collect())->count() + 3;
                                            }
                                        @endphp
                                        @foreach ($studentsGroupedByGender as $genderKey => $groupedStudents)
                                            <tr class="gender-group-row" data-gender-group="{{ $genderKey }}"
                                                aria-readonly="true">
                                                <td class="gender-group-label" colspan="{{ $quarterTotalColumns }}">
                                                    {{ $genderGroupLabels[$genderKey] ?? strtoupper($genderKey) }}
                                                </td>
                                            </tr>
                                            @foreach ($groupedStudents as $studentData)
                                                @php
                                                    $studentGender = strtolower(
                                                        (string) ($studentData['student']->gender ?? 'unspecified'),
                                                    );
                                                    $searchGender =
                                                        $studentGender !== '' ? $studentGender : 'unspecified';
                                                @endphp
                                                <tr data-student-id="{{ $studentData['student']->id }}"
                                                    data-gender-group="{{ $genderKey }}"
                                                    data-student-search="{{ strtolower(trim($searchGender . ' ' . $studentData['student']->last_name . ' ' . $studentData['student']->first_name)) }}">
                                                    <td class="student-name">{{ $studentData['student']->last_name }},
                                                        {{ $studentData['student']->first_name }}</td>

                                                    @php
                                                        $quarterData = $studentData['quarters'][$quarter] ?? [];
                                                    @endphp

                                                    @foreach ($types as $type => $label)
                                                        @php
                                                            $typeAssessments = $limitedAssessments[$type] ?? collect();
                                                            $studentTypeData = $quarterData[$type] ?? [];
                                                        @endphp

                                                        {{-- Individual Assessment Columns --}}
                                                        @foreach ($typeAssessments as $index => $assessment)
                                                            @php
                                                                $studentScore = collect($studentTypeData)->first(
                                                                    function ($item) use ($assessment) {
                                                                        return isset($item['assessment']) &&
                                                                            $item['assessment']->id === $assessment->id;
                                                                    },
                                                                );
                                                                $scoreValue = $studentScore['score'] ?? '';
                                                                if (
                                                                    $scoreValue !== '' &&
                                                                    fmod((float) $scoreValue, 1) === 0.0
                                                                ) {
                                                                    $scoreValue = number_format($scoreValue, 0);
                                                                }
                                                                // Check if assessment is oral participation by type
                                                                $isOralParticipation =
                                                                    $assessment->type === 'oral_participation';
                                                            @endphp
                                                            <td
                                                                class="{{ $isQuarterLocked ? 'locked-cell' : '' }} {{ $isOralParticipation ? 'oral-participation-cell' : '' }}">
                                                                <input type="number" min="0"
                                                                    class="grade-input {{ str_replace('_', '-', $type) }}-score {{ $isQuarterLocked ? 'readonly' : '' }}"
                                                                    data-quarter="{{ $quarter }}"
                                                                    data-type="{{ $type }}"
                                                                    data-index="{{ $index }}"
                                                                    data-assessment-id="{{ $assessment->id }}"
                                                                    data-max-score="{{ $assessment->max_score }}"
                                                                    data-is-oral-participation="{{ $isOralParticipation ? '1' : '0' }}"
                                                                    value="{{ $scoreValue }}"
                                                                    {{ $isOralParticipation ? 'readonly' : '' }}
                                                                    {{ $isQuarterLocked ? 'readonly' : '' }}
                                                                    @disabled($isOralParticipation)
                                                                    title="{{ $isQuarterLocked ? 'Locked: ' . ($quarterLocks[$quarter]['lock_reason_label'] ?? 'Locked') : ($isOralParticipation ? 'Oral Participation - Edit in Oral Participation page' : '') }}">
                                                            </td>
                                                        @endforeach

                                                        {{-- Total Column --}}
                                                        <td class="calculated-field {{ str_replace('_', '-', $type) }}-total"
                                                            data-quarter="{{ $quarter }}">0</td>

                                                        {{-- PS Column --}}
                                                        <td class="calculated-field {{ str_replace('_', '-', $type) }}-ps percentage-col"
                                                            data-quarter="{{ $quarter }}">0.00</td>

                                                        {{-- Weighted Score Column --}}
                                                        <td class="calculated-field {{ str_replace('_', '-', $type) }}-weighted grade-col"
                                                            data-quarter="{{ $quarter }}">0.00</td>
                                                    @endforeach

                                                    {{-- Quarter Grade --}}
                                                    <td class="calculated-field initial-grade grade-col"
                                                        data-quarter="{{ $quarter }}">--</td>
                                                    <td class="calculated-field quarter-grade grade-col"
                                                        data-quarter="{{ $quarter }}" data-has-grade="0">--</td>
                                                </tr>
                                            @endforeach
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endfor
                    <div class="tab-pane fade" id="finalGrade" role="tabpanel" aria-labelledby="finalGrade-tab">
                        <div class="table-responsive">
                            <table class="table table-bordered grade-table mb-0">
                                <thead class="sticky-top">
                                    <tr>
                                        <th class="student-name">LEARNERS' NAMES</th>
                                        @for ($quarter = 1; $quarter <= 4; $quarter++)
                                            <th class="grade-col">Quarter {{ $quarter }}</th>
                                        @endfor
                                        <th class="grade-col">Final Grade</th>
                                        <th class="grade-col">Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $finalTotalColumns = 7;
                                    @endphp
                                    @foreach ($studentsGroupedByGender as $genderKey => $groupedStudents)
                                        <tr class="gender-group-row" data-gender-group="{{ $genderKey }}"
                                            aria-readonly="true">
                                            <td class="gender-group-label" colspan="{{ $finalTotalColumns }}">
                                                {{ $genderGroupLabels[$genderKey] ?? strtoupper($genderKey) }}
                                            </td>
                                        </tr>
                                        @foreach ($groupedStudents as $studentData)
                                            @php
                                                $studentGender = strtolower(
                                                    (string) ($studentData['student']->gender ?? 'unspecified'),
                                                );
                                                $searchGender = $studentGender !== '' ? $studentGender : 'unspecified';
                                            @endphp
                                            <tr data-student-id="{{ $studentData['student']->id }}"
                                                data-gender-group="{{ $genderKey }}"
                                                data-student-search="{{ strtolower(trim($searchGender . ' ' . $studentData['student']->last_name . ' ' . $studentData['student']->first_name)) }}">
                                                <td class="student-name">{{ $studentData['student']->last_name }},
                                                    {{ $studentData['student']->first_name }}</td>
                                                @for ($quarter = 1; $quarter <= 4; $quarter++)
                                                    <td class="calculated-field final-quarter-grade grade-col"
                                                        data-quarter="{{ $quarter }}">--</td>
                                                @endfor
                                                <td class="calculated-field final-grade grade-col">--</td>
                                                <td class="calculated-field final-remarks grade-col">--</td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-success btn-lg save-btn" id="saveAllGrades"
                @disabled($areAllQuartersLocked)>
                <i class="fas fa-save"></i> Save Grades
            </button>
        </div>
    @endif

@endsection

@push('scripts')
    @php
        $assessmentsPageData = [
            'highlightStudentId' => $highlightStudentId,
            'classId' => $class->id,
            'selectedSubjectId' => $selectedSubject?->id,
            'saveGradesEndpoint' => route('teacher.assessments.saveGrades', $class),
            'quarterLocks' => $quarterLocks,
            'typeWeights' => collect($assessmentTypeWeights)
                ->mapWithKeys(fn ($weight, $type) => [str_replace('_', '-', $type) => $weight]),
            'typeKeys' => collect(array_keys($assessmentTypeWeights))
                ->map(fn ($type) => str_replace('_', '-', $type))
                ->values(),
            'oralParticipationUrl' => route('teacher.oral-participation.index', $class),
            'updateMaxScoreUrl' => route('teacher.assessments.updateMaxScore', $class),
            'appendScoresUrl' => route('teacher.oral-participation.appendScores', $class),
            'updateWeightsUrl' => route('teacher.assessments.updateWeights', $class),
        ];
    @endphp
    <script type="application/json" id="assessments-page-data">@json($assessmentsPageData)</script>
    @vite('resources/js/pages/assessments/index.js')
@endpush


<x-vendor-scripts datatables />