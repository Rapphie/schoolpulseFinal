@extends('base')

@section('title', 'Absenteeism Analytics')
@section('head')
    @vite('resources/css/pages/absenteeism.css')
@endsection
@section('content')
    @include('teacher.analytics.partials/head-info')
    <!-- ML Feature Tables Section -->
    @if (isset($featureTables) && $featureTables)
        @php
            $honorsSummary ?? [];
            $recognitionTop5 ?? [];
            $interventionQueue ?? [];
            $decliningTrendRows ?? [];
            $riskCalibrationMeta ?? [];
            $showHonors = (bool) ($canViewHonors ?? false);
            $calibrationNote =
                $riskCalibrationMeta['note'] ??
                'MTSS Tier labels and forecasted attendance derived from regression model with dynamic data-driven thresholds.';
            $currentRiskRows = $featureTables['table1']['data'] ?? [];
            $highRiskCount = 0;
            $mediumRiskCount = 0;
            $lowRiskCount = 0;
            $mendedInRiskCount = 0;

            foreach ($currentRiskRows as $riskRow) {
                $label = (string) ($riskRow['Risk_Label'] ?? 'low');
                $labelLower = strtolower($label);
                $sid = $riskRow['Student_ID'] ?? null;
                $intvInfo = $sid ? ($interventionStatusMap[$sid] ?? null) : null;
                $isMended = ($intvInfo && $intvInfo['status'] === 'mended');

                if ($isMended) {
                    $mendedInRiskCount++;
                    continue;
                }

                if (str_contains($labelLower, 'high') || str_contains($label, 'Tier 3')) {
                    $highRiskCount++;
                } elseif (
                    str_contains($labelLower, 'medium') ||
                    str_contains($label, 'Tier 2') ||
                    $labelLower === 'mid'
                ) {
                    $mediumRiskCount++;
                } else {
                    $lowRiskCount++;
                }
            }

            $trackedStudentsCount = count($currentRiskRows) - $mendedInRiskCount;
        @endphp

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="card shadow-sm summary-card h-100">
                    <div class="card-body">
                        <p class="summary-caption">Tracked Students</p>
                        <p class="summary-value text-primary mb-0">{{ $trackedStudentsCount }}</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card shadow-sm summary-card h-100">
                    <div class="card-body">
                        <p class="summary-caption">High Risk (Current)</p>
                        <p class="summary-value text-danger mb-0">{{ $highRiskCount }}</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card shadow-sm summary-card h-100">
                    <div class="card-body">
                        <p class="summary-caption">Intervention Queue</p>
                        <p class="summary-value text-warning mb-0">{{ count($interventionQueue) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card shadow-sm summary-card h-100">
                    <div class="card-body">
                        <p class="summary-caption">Top Recognition</p>
                        <p class="summary-value text-success mb-0">{{ count($recognitionTop5) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <p class="text-muted small mb-0">
                    Current month risk distribution:
                    <span class="fw-semibold text-danger">{{ $highRiskCount }} high</span>,
                    <span class="fw-semibold text-warning">{{ $mediumRiskCount }} medium</span>,
                    <span class="fw-semibold text-success">{{ $lowRiskCount }} low</span>
                    @if($mendedInRiskCount > 0)
                        , <span class="fw-semibold text-muted">{{ $mendedInRiskCount }} already mended</span>
                    @endif
                    .
                </p>
            </div>
        </div>

        @php
            $t1Meta = $mtssMeta['table1'] ?? null;
            $t3Meta = $mtssMeta['table3'] ?? null;
        @endphp
        @if ($t1Meta || $t3Meta)
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header py-3 section-header">
                            <h6 class="m-0 fw-bold">Threshold Guideline (Based on Forecasted)</h6>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">

                                <div class="col-md-6">

                                    <div class="d-flex flex-column gap-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-success" style="min-width: 110px;">Low Risk (Tier
                                                1)</span>
                                            <span class="small text-muted">Forecasted Above
                                                88%</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-warning text-dark" style="min-width: 110px;">Medium
                                                Risk (Tier 2)</span>
                                            <span class="small text-muted">Forecasted between
                                                78% – 88%</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-danger" style="min-width: 110px;">High Risk (Tier
                                                3)</span>
                                            <span class="small text-muted">Forecasted
                                                78% below</span>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="card shadow-sm mb-3">
            <div class="card-header honors-toggle-header section-header d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold">{{ $showHonors ? 'Honors & Recognition' : 'Top Performing Students' }}</h6>
                <button class="btn btn-sm btn-outline-primary honors-toggle-btn" type="button" data-bs-toggle="collapse"
                    data-bs-target="#honorsRecognitionCollapse" aria-expanded="true"
                    aria-controls="honorsRecognitionCollapse">
                    <span>Show/Hide</span>
                    <i class="fas fa-chevron-down toggle-chevron" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="collapse show" id="honorsRecognitionCollapse">
            @if ($showHonors)
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card shadow-sm recognition-card h-100">
                            <div class="card-body">
                                <p class="text-muted mb-1 small">With High Honors</p>
                                <p class="recognition-value text-primary mb-0">
                                    {{ (int) ($honorsSummary['with_high_honors_count'] ?? 0) }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card shadow-sm recognition-card h-100">
                            <div class="card-body">
                                <p class="text-muted mb-1 small">With Honors</p>
                                <p class="recognition-value text-info mb-0">
                                    {{ (int) ($honorsSummary['with_honors_count'] ?? 0) }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card shadow-sm recognition-card h-100">
                            <div class="card-body">
                                <p class="text-muted mb-1 small">Top 5 Recognition</p>
                                <p class="recognition-value text-success mb-0">{{ count($recognitionTop5) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="row g-4 mb-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header py-3 section-header">
                            <h6 class="m-0 fw-bold">Top Performing Students</h6>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small mb-3">Ranked by engagement score, then performance percentage.
                            </p>
                            @if (!empty($recognitionTop5))
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle" id="recognitionTopTable"
                                        data-honors-enabled="{{ $showHonors ? '1' : '0' }}">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width: 70px;">Rank</th>
                                                <th>Student Name</th>
                                                <th class="text-center" style="width: 130px;">Engagement</th>
                                                @if ($showHonors)
                                                    <th style="width: 170px;">Honors</th>
                                                @endif
                                                <th>Strongest Subject</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($recognitionTop5 as $index => $row)
                                                @if ($showHonors)
                                                    @php
                                                        $honors = $row['HonorsClassification'] ?? 'Regular';
                                                        $honorsBadge = match ($honors) {
                                                            'With High Honors' => 'bg-primary',
                                                            'With Honors' => 'bg-info text-dark',
                                                            default => 'bg-secondary',
                                                        };
                                                    @endphp
                                                @endif
                                                <tr>
                                                    <td><span class="badge bg-dark">#{{ $index + 1 }}</span></td>
                                                    <td><strong>{{ $row['Name'] ?? '—' }}</strong></td>
                                                    <td class="text-center">
                                                        {{ number_format((float) ($row['EngagementScore'] ?? 0), 1) }}
                                                    </td>
                                                    @if ($showHonors)
                                                        <td>
                                                            <span
                                                                class="badge {{ $honorsBadge }}">{{ $honors }}</span>
                                                        </td>
                                                    @endif
                                                    <td>{{ $row['Strength'] ?? '—' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-award fa-2x mb-2"></i>
                                    <p class="mb-0">No students available for recognition.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow mb-4">
                    <div class="card-header py-3 section-header d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold">
                            Student Risk Monitoring
                        </h6>
                        <span class="badge bg-light text-dark border">
                            MTSS Tier + Forecast %
                        </span>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-4">
                            {{ $calibrationNote }}
                        </p>

    @include('teacher.analytics.partials/tab-nav')
    @include('teacher.analytics.panes/current-month-risk')
    @include('teacher.analytics.panes/next-month-forecast')
                            <!-- Table 2: Student Insights -->
                            <div class="tab-pane fade" id="table2-content" role="tabpanel" aria-labelledby="table2-tab">
                                <p class="text-muted small mb-3">
                                    Engagement score{{ $showHonors ? ', honors classification,' : '' }} and subject-level
                                    strengths/weaknesses.
                                </p>
                                @if (!empty($featureTables['table2']['data']))
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover align-middle" id="insightsTable"
                                            data-honors-enabled="{{ $showHonors ? '1' : '0' }}">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Student Name</th>
                                                    <th class="text-center" style="width: 140px;">Engagement Score</th>
                                                    @if ($showHonors)
                                                        <th style="width: 170px;">Honors</th>
                                                    @endif
                                                    <th style="width: 250px;">Strongest Subject</th>
                                                    <th style="width: 250px;">Needs Improvement</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($featureTables['table2']['data'] as $row)
                                                    @php
                                                        $eng = (float) ($row['EngagementScore'] ?? 0);
                                                        $engClass =
                                                            $eng >= 80 ? 'high' : ($eng >= 60 ? 'medium' : 'low');
                                                        $engLabel =
                                                            $eng >= 80 ? 'High' : ($eng >= 60 ? 'Moderate' : 'Low');

                                                        $strength = $row['Strength'] ?? '—';
                                                        $weakness = $row['Weakness'] ?? '—';

                                                        $isBalancedStrength =
                                                            strtolower((string) $strength) === 'balanced' ||
                                                            $strength === 'N/A';
                                                        $isBalancedWeakness =
                                                            strtolower((string) $weakness) === 'balanced' ||
                                                            $weakness === 'N/A';
                                                        $honors = $row['HonorsClassification'] ?? 'Regular';
                                                        $honorsBadge = match ($honors) {
                                                            'With High Honors' => 'bg-primary',
                                                            'With Honors' => 'bg-info text-dark',
                                                            default => 'bg-secondary',
                                                        };
                                                    @endphp
                                                    <tr>
                                                        <td>
                                                            <strong>{{ $row['Name'] ?? '—' }}</strong>
                                                        </td>
                                                        <td>
                                                            <div class="engagement-score justify-content-center">
                                                                <div
                                                                    class="engagement-circle engagement-{{ $engClass }}">
                                                                    {{ number_format($eng, 0) }}
                                                                </div>
                                                                <div class="d-flex flex-column">
                                                                    <span class="fw-semibold"
                                                                        style="font-size: 0.85rem;">{{ $engLabel }}</span>
                                                                    <span class="text-muted"
                                                                        style="font-size: 0.7rem;">Engagement</span>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        @if ($showHonors)
                                                            <td>
                                                                <span
                                                                    class="badge {{ $honorsBadge }}">{{ $honors }}</span>
                                                            </td>
                                                        @endif
                                                        <td>
                                                            @if ($isBalancedStrength)
                                                                <span class="insight-badge insight-balanced">
                                                                    <i class="fas fa-balance-scale me-1"></i> Balanced
                                                                    across subjects
                                                                </span>
                                                            @else
                                                                <span class="insight-badge insight-strength"
                                                                    title="{{ $strength }}">
                                                                    <i class="fas fa-star me-1"></i> {{ $strength }}
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if ($isBalancedWeakness)
                                                                <span class="insight-badge insight-balanced">
                                                                    <i class="fas fa-balance-scale me-1"></i> No
                                                                    significant gaps
                                                                </span>
                                                            @else
                                                                <span class="insight-badge insight-weakness"
                                                                    title="{{ $weakness }}">
                                                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                                                    {{ $weakness }}
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-chart-pie fa-2x mb-2"></i>
                                        <p>No engagement data available.</p>
                                    </div>
                                @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="row mt-4">
            <div class="col-12">
                @php
                    $fallbackTitle = 'Data Unavailable:';
                    $fallbackMessage =
                        'Unable to load student risk data. Please ensure the prediction service is running.';

                    if (! empty($analyticsPending ?? false)) {
                        $fallbackTitle = 'Preparing analytics…';
                        $fallbackMessage =
                            'The analytics snapshot is being generated in the background. This page refreshes automatically when it is ready.';
                    } elseif (($analyticsScopeMode ?? null) === 'none') {
                        $fallbackTitle = 'No Analytics Available:';
                        $fallbackMessage =
                            $analyticsAccessNotice ??
                            'No advisory class handled and no scheduled subjects handled for the current school year.';
                    } elseif (!empty($analyticsServiceWarning)) {
                        $fallbackMessage = $analyticsServiceWarning;
                    }
                @endphp
                <div class="border rounded p-3">
                    <strong>{{ $fallbackTitle }}</strong> {{ $fallbackMessage }}
                </div>
            </div>
        </div>
    @endif

            <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header py-3 section-header">
                        <h6 class="m-0 fw-bold">Early Intervention</h6>
                    </div>
                    <div class="card-body">
                        <ul class="nav nav-tabs nav-fill mb-3" id="earlyInterventionTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="queue-tab" data-bs-toggle="tab"
                                    data-bs-target="#queue-content" type="button" role="tab"
                                    aria-controls="queue-content" aria-selected="true">
                                    Queue
                                    <span class="badge bg-primary text-white ms-1">{{ count($interventionQueue ?? []) }}</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="mended-tab" data-bs-toggle="tab"
                                    data-bs-target="#mended-content" type="button" role="tab"
                                    aria-controls="mended-content" aria-selected="false">
                                    Mended
                                    <span class="badge bg-success ms-1">{{ count($mendedInterventions ?? []) }}</span>
                                </button>
                            </li>
                        </ul>
                        <div class="tab-content" id="earlyInterventionTabContent">
    @include('teacher.analytics.panes/queue-tab')
    @include('teacher.analytics.panes/mended-tab')
    @include('teacher.analytics.modals/interventions')
@endsection

@push('scripts')
    @php
        $absenteeismPageData = [
            'classesEndpoint' => route('analytics.classes-by-grade'),
            'flagUrl' => route('teacher.analytics.intervention.flag'),
            'mendUrl' => route('teacher.analytics.intervention.mend', ':id'),
            'reopenUrl' => route('teacher.analytics.intervention.reopen', ':id'),
            'analyticsPending' => (bool) ($analyticsPending ?? false),
        ];
    @endphp
    <script type="application/json" id="absenteeism-page-data">@json($absenteeismPageData)</script>
    @vite('resources/js/pages/analytics/absenteeism.js')
@endpush


<x-vendor-scripts datatables />