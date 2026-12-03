@extends('base')

@section('title', 'Least Learned Competencies - Item Analysis')

@push('styles')
    <style>
        /* Excel-like Spreadsheet Styling */
        .llc-spreadsheet-container {
            overflow-x: auto;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            background: #fff;
        }

        .llc-spreadsheet {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .llc-spreadsheet th,
        .llc-spreadsheet td {
            border: 1px solid #dee2e6;
            padding: 0;
            text-align: center;
            min-width: 50px;
            height: 36px;
        }

        .llc-spreadsheet thead th {
            background: linear-gradient(180deg, #4e73df 0%, #3a5bc7 100%);
            color: #fff;
            font-weight: 600;
            position: sticky;
            top: 0;
            z-index: 10;
            padding: 8px 4px;
        }

        .llc-spreadsheet thead th.item-header {
            min-width: 80px;
            font-size: 12px;
        }

        .llc-spreadsheet thead th.category-header {
            background: #1cc88a;
            font-size: 12px;
            white-space: nowrap;
        }

        .llc-spreadsheet tbody td {
            background: #fff;
        }

        .llc-spreadsheet tbody td.item-number-cell {
            background: linear-gradient(180deg, #4e73df 0%, #3a5bc7 100%);
            color: #fff;
            font-weight: 600;
            text-align: center;
            padding: 8px 12px;
            white-space: nowrap;
            min-width: 80px;
        }

        .llc-spreadsheet tbody td.category-cell {
            background: #e8f4f8;
            font-weight: 500;
            font-size: 12px;
            text-align: left;
            padding: 8px 12px;
            min-width: 150px;
        }

        .llc-spreadsheet tbody td.input-cell {
            min-width: 120px;
        }

        .llc-spreadsheet tbody tr:hover td {
            background: #f0f4ff;
        }

        .llc-spreadsheet tbody tr:hover td.item-number-cell {
            background: linear-gradient(180deg, #5a7fe0 0%, #4a6bd0 100%);
        }

        .llc-spreadsheet tbody tr:hover td.mastery-high {
            background: #c3e6cb !important;
        }

        .llc-spreadsheet tbody tr:hover td.mastery-medium {
            background: #ffeeba !important;
        }

        .llc-spreadsheet tbody tr:hover td.mastery-low {
            background: #f5c6cb !important;
        }

        /* Input cells styling */
        .llc-spreadsheet .item-input {
            width: 100%;
            height: 100%;
            border: none;
            text-align: center;
            font-size: 13px;
            padding: 8px 4px;
            background: transparent;
        }

        .llc-spreadsheet .item-input:focus {
            outline: 2px solid #4e73df;
            background: #e8f0fe;
        }

        .llc-spreadsheet .item-input::-webkit-inner-spin-button,
        .llc-spreadsheet .item-input::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* Mastery rate cells */
        .llc-spreadsheet td.mastery-cell {
            font-weight: 600;
            font-size: 12px;
        }

        .llc-spreadsheet td.mastery-high {
            background: #d4edda !important;
            color: #155724;
        }

        .llc-spreadsheet td.mastery-medium {
            background: #fff3cd !important;
            color: #856404;
        }

        .llc-spreadsheet td.mastery-low {
            background: #f8d7da !important;
            color: #721c24;
        }

        /* Summary row */
        .llc-spreadsheet tfoot td {
            background: #f8f9fc;
            font-weight: 600;
            padding: 10px 12px;
        }

        .llc-spreadsheet tfoot td.summary-label {
            text-align: left;
            padding-left: 12px;
            background: #e9ecef;
        }

        .llc-spreadsheet tfoot tr.category-summary-row td {
            background: #e8f4f8;
            border-top: 2px solid #1cc88a;
        }

        .llc-spreadsheet tfoot tr.category-summary-row td:first-child {
            background: #1cc88a;
            color: #fff;
        }

        /* Card styling */
        .llc-card {
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            border: none;
            border-radius: 12px;
        }

        .llc-card .card-header {
            background: #fff;
            border-bottom: 1px solid #e3e6f0;
            padding: 16px 20px;
        }

        /* Category builder */
        .category-tag {
            display: inline-flex;
            align-items: center;
            background: #e8f4f8;
            border: 1px solid #bee5eb;
            border-radius: 20px;
            padding: 6px 12px;
            margin: 4px;
            font-size: 13px;
        }

        .category-tag .tag-name {
            font-weight: 600;
            margin-right: 8px;
        }

        .category-tag .tag-range {
            color: #6c757d;
            margin-right: 8px;
        }

        .category-tag .tag-remove {
            background: none;
            border: none;
            color: #dc3545;
            padding: 0 4px;
            cursor: pointer;
            font-size: 16px;
            line-height: 1;
        }

        /* Quick stats */
        .quick-stat {
            background: #f8f9fc;
            border-radius: 8px;
            padding: 16px;
            text-align: center;
        }

        .quick-stat .stat-value {
            font-size: 28px;
            font-weight: 700;
            line-height: 1.2;
        }

        .quick-stat .stat-label {
            font-size: 12px;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .quick-stat.stat-danger .stat-value {
            color: #e74a3b;
        }

        .quick-stat.stat-success .stat-value {
            color: #1cc88a;
        }

        .quick-stat.stat-warning .stat-value {
            color: #f6c23e;
        }

        /* Least learned list */
        .least-learned-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            background: #fef2f2;
            border-left: 4px solid #e74a3b;
            border-radius: 4px;
            margin-bottom: 8px;
        }

        .least-learned-item .item-info {
            font-weight: 600;
        }

        .least-learned-item .item-mastery {
            background: #e74a3b;
            color: #fff;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        /* History table */
        .llc-history-table th,
        .llc-history-table td {
            vertical-align: middle;
        }

        /* Instructions */
        .instruction-step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .instruction-step .step-number {
            background: #4e73df;
            color: #fff;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            margin-right: 12px;
            flex-shrink: 0;
        }

        .instruction-step .step-text {
            font-size: 13px;
            color: #5a5c69;
        }

        /* Responsive */
        @media (max-width: 768px) {

            .llc-spreadsheet th.item-header,
            .llc-spreadsheet td {
                min-width: 45px;
            }
        }
    </style>
@endpush

@section('content')

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i data-feather="check-circle" class="me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i data-feather="alert-circle" class="me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Setup Section --}}
    <div class="card llc-card mb-4" id="setupCard">
        <div class="card-header">
            <h5 class="mb-0"><i data-feather="settings" class="me-2"></i>Assessment Setup</h5>
        </div>
        <div class="card-body">
            <form id="setupForm">
                <div class="row g-3 mb-4">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Quarter</label>
                        <select id="quarter" class="form-select" required>
                            @foreach ($quarters as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Grade Level</label>
                        <select id="grade_level_id" class="form-select" required>
                            <option value="">Select...</option>
                            @foreach ($gradeLevels as $level)
                                <option value="{{ $level->id }}">{{ $level->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Section</label>
                        <select id="section_id" class="form-select" required disabled>
                            <option value="">Select grade first</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Subject</label>
                        <select id="subject_id" class="form-select" required disabled>
                            <option value="">Select section first</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Total Students</label>
                        <input type="number" id="totalStudents" class="form-control" min="1" max="100"
                            value="30" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Total Items</label>
                        <input type="number" id="totalItems" class="form-control" min="1" max="100"
                            value="20" required>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Assessment Name (optional)</label>
                        <input type="text" id="examTitle" class="form-control"
                            placeholder="e.g., 1st Periodic Test, Quiz 1">
                    </div>
                </div>

                {{-- Category Builder --}}
                <div class="border rounded p-3 bg-light mb-3">
                    <h6 class="mb-3"><i data-feather="layers" class="me-1"></i>Map Competency Categories to Items</h6>
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-4">
                            <label class="form-label small">Competency/Category Name</label>
                            <input type="text" id="categoryName" class="form-control form-control-sm"
                                placeholder="e.g., Number Sense, Reading Comprehension">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">From Item #</label>
                            <input type="number" id="itemStart" class="form-control form-control-sm" min="1">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">To Item #</label>
                            <input type="number" id="itemEnd" class="form-control form-control-sm" min="1">
                        </div>
                        <div class="col-md-2">
                            <button type="button" id="addCategoryBtn" class="btn btn-primary btn-sm w-100">
                                <i data-feather="plus" class="me-1"></i>Add
                            </button>
                        </div>
                    </div>
                    <div id="categoriesContainer">
                        <p class="text-muted small mb-0" id="noCategoriesMsg">
                            <i data-feather="info" class="me-1"></i>No categories added yet. Add categories to map test
                            items to competencies.
                        </p>
                    </div>
                </div>

                <div class="text-end">
                    <button type="button" id="generateSpreadsheetBtn" class="btn btn-success" disabled>
                        <i data-feather="grid" class="me-1"></i>Generate Spreadsheet
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Spreadsheet Section --}}
    <div class="card llc-card mb-4" id="spreadsheetCard" style="display: none;">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-1"><i data-feather="edit-3" class="me-2"></i>Item Analysis Spreadsheet</h5>
                <small class="text-muted">Enter the number of students who got each item <strong>WRONG</strong>. Press Tab
                    to move between cells.</small>
            </div>
            <div>
                <button type="button" id="backToSetupBtn" class="btn btn-outline-secondary btn-sm me-2">
                    <i data-feather="arrow-left" class="me-1"></i>Back to Setup
                </button>
                <button type="button" id="clearAllBtn" class="btn btn-outline-danger btn-sm">
                    <i data-feather="trash-2" class="me-1"></i>Clear All
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="llc-spreadsheet-container" style="max-height: 500px; overflow: auto;">
                <table class="llc-spreadsheet" id="analysisSpreadsheet">
                    <thead id="spreadsheetHead"></thead>
                    <tbody id="spreadsheetBody"></tbody>
                    <tfoot id="spreadsheetFoot"></tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- Analysis Results --}}
    <div class="card llc-card mb-4" id="resultsCard" style="display: none;">
        <div class="card-header">
            <h5 class="mb-0"><i data-feather="pie-chart" class="me-2"></i>Analysis Results</h5>
        </div>
        <div class="card-body">
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="quick-stat stat-primary">
                        <div class="stat-value" id="statTotalItems">0</div>
                        <div class="stat-label">Total Items</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="quick-stat stat-success">
                        <div class="stat-value" id="statMasteredItems">0</div>
                        <div class="stat-label">Mastered Items (â‰¥75%)</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="quick-stat stat-danger">
                        <div class="stat-value" id="statLeastLearned">0</div>
                        <div class="stat-label">Least Learned (&lt;75%)</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="quick-stat stat-warning">
                        <div class="stat-value" id="statOverallMastery">0%</div>
                        <div class="stat-label">Overall Mastery</div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-6">
                    <h6 class="mb-3"><i data-feather="alert-triangle" class="me-1 text-danger"></i>Least Learned Items
                        (Need Remediation)</h6>
                    <div id="leastLearnedList">
                        <p class="text-muted">No items flagged yet. Enter data in the spreadsheet above.</p>
                    </div>
                </div>
                <div class="col-lg-6">
                    <h6 class="mb-3"><i data-feather="bar-chart" class="me-1"></i>Mastery by Category</h6>
                    <div style="height: 300px;">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4 pt-4 border-top">
                <form id="saveAnalysisForm" method="POST" action="{{ route('teacher.least-learned.store') }}">
                    @csrf
                    <input type="hidden" name="quarter" id="hiddenQuarter">
                    <input type="hidden" name="grade_level_id" id="hiddenGradeLevel">
                    <input type="hidden" name="section_id" id="hiddenSection">
                    <input type="hidden" name="subject_id" id="hiddenSubject">
                    <input type="hidden" name="total_students" id="hiddenTotalStudents">
                    <input type="hidden" name="total_items" id="hiddenTotalItems">
                    <input type="hidden" name="exam_title" id="hiddenExamTitle">
                    <input type="hidden" name="categories_payload" id="hiddenCategoriesPayload">
                    <button type="submit" class="btn btn-success btn-lg">
                        <i data-feather="save" class="me-2"></i>Save Item Analysis Report
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- History Section --}}
    <div class="card llc-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-0"><i data-feather="clock" class="me-2"></i>Previous Analyses</h5>
                <small class="text-muted">View and review your saved item analysis reports.</small>
            </div>
            <form method="GET" action="{{ route('teacher.least-learned.index') }}" class="row g-2 align-items-end">
                <div class="col-auto">
                    <select name="filter_section" class="form-select form-select-sm">
                        <option value="">All sections</option>
                        @foreach ($sections as $section)
                            <option value="{{ $section->id }}"
                                {{ (int) ($filters['section'] ?? 0) === (int) $section->id ? 'selected' : '' }}>
                                {{ $section->name }}
                                @if ($section->gradeLevel)
                                    ({{ $section->gradeLevel->name }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <select name="filter_subject" class="form-select form-select-sm">
                        <option value="">All subjects</option>
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}"
                                {{ (int) ($filters['subject'] ?? 0) === (int) $subject->id ? 'selected' : '' }}>
                                {{ $subject->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <select name="filter_quarter" class="form-select form-select-sm">
                        <option value="">All quarters</option>
                        @foreach ($quarters as $value => $label)
                            <option value="{{ $value }}"
                                {{ (int) ($filters['quarter'] ?? 0) === (int) $value ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                </div>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover llc-history-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Assessment</th>
                            <th>Section</th>
                            <th>Subject</th>
                            <th>Quarter</th>
                            <th>Items</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($llcRecords as $record)
                            <tr>
                                <td>{{ $record->created_at?->format('M d, Y') ?? 'â€”' }}</td>
                                <td>
                                    <strong>{{ $record->exam_title ?? 'Assessment' }}</strong>
                                    <div class="text-muted small">{{ $record->total_students }} students Â·
                                        {{ $record->total_items }} items</div>
                                </td>
                                <td>
                                    {{ $record->section->name ?? 'N/A' }}
                                    <div class="text-muted small">
                                        {{ $record->section->gradeLevel->name ?? 'Grade' }}
                                    </div>
                                </td>
                                <td>{{ $record->subject->name ?? 'N/A' }}</td>
                                <td>{{ $quarters[$record->quarter] ?? 'Quarter ' . $record->quarter }}</td>
                                <td>{{ $record->llc_items_count }}</td>
                                <td class="text-end">
                                    <a href="{{ route('teacher.least-learned.show', $record) }}"
                                        class="btn btn-outline-primary btn-sm">
                                        <i data-feather="eye" class="me-1"></i>View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    <i data-feather="inbox" class="mb-2" style="width: 48px; height: 48px;"></i>
                                    <p class="mb-0">No item analysis reports saved yet.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                {{ $llcRecords->links() }}
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @php
        $pageData = [
    'sectionsEndpoint' => route('teacher.sections.by-grade-level'),
    'subjectsEndpointTemplate' => route('teacher.subjects.by-section', ['section' => '__SECTION__']),
];
    @endphp
    <script type="application/json" id="least-learned-page-data">@json($pageData)</script>
    @vite('resources/js/pages/least-learned/index.js')
@endpush
