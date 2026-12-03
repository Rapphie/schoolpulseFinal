{{-- Absenteeism analytics partial: panes/next-month-forecast. --}}
                            <!-- Table 3: Next Month Forecast -->
                            <div class="tab-pane fade" id="table3-content" role="tabpanel" aria-labelledby="table3-tab">
                                <p class="text-muted small mb-3">
                                    Next-month forecast to support counseling and attendance follow-up before month-end.
                                </p>
                                @if (!empty($featureTables['table3']['data']))
                                    <!-- Risk Level Filter Tabs -->
                                    <ul class="nav nav-pills risk-filter-tabs mb-3 flex-wrap" id="table3RiskFilter"
                                        role="tablist">
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link active btn-sm" id="table3-all-tab"
                                                data-risk-filter="all" data-table-target="riskTable3" type="button">
                                                All <span class="badge bg-secondary ms-1" id="table3-count-all">0</span>
                                            </button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link btn-sm" id="table3-high-tab" data-risk-filter="high"
                                                data-table-target="riskTable3" type="button">
                                                High <span class="badge bg-danger ms-1" id="table3-count-high">0</span>
                                            </button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link btn-sm" id="table3-medium-tab"
                                                data-risk-filter="medium" data-table-target="riskTable3" type="button">
                                                Medium <span class="badge bg-warning ms-1"
                                                    id="table3-count-medium">0</span>
                                            </button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link btn-sm" id="table3-low-tab" data-risk-filter="low"
                                                data-table-target="riskTable3" type="button">
                                                Low <span class="badge bg-success ms-1" id="table3-count-low">0</span>
                                            </button>
                                        </li>
                                    </ul>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover align-middle" id="riskTable3">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Student Name</th>
                                                    <th class="text-center" style="width: 280px;">Forecasted Attendance
                                                    </th>
                                                    <th class="text-center" style="width: 160px;">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($featureTables['table3']['data'] as $row)
                                                    @php
                                                        $displayRiskLabel =
                                                            $row['Display_Risk_Label'] ?? ($row['Risk_Label'] ?? 'Low');
                                                        $forecastAtt =
                                                            (float) ($row['Forecast_Att_pct'] ??
                                                                100.0 - (float) ($row['Risk_Score'] ?? 0));
                                                        $riskCategory = strtolower(
                                                            $row['Display_Risk_Category'] ?? $displayRiskLabel,
                                                        );
                                                        $riskCategory =
                                                            $riskCategory === 'mid' ? 'medium' : $riskCategory;
                                                        $labelLower = strtolower($displayRiskLabel);
                                                        $riskBadge = match (true) {
                                                            str_contains($labelLower, 'high') => 'bg-danger',
                                                            str_contains($labelLower, 'medium') ||
                                                                str_contains($labelLower, 'mid')
                                                                => 'bg-warning text-dark',
                                                            default => 'bg-success',
                                                        };

                                                        $studentId3 = $row['Student_ID'] ?? null;
                                                        $interventionInfo3 = $studentId3 ? ($interventionStatusMap[$studentId3] ?? null) : null;
                                                        $effectiveRiskCategory3 = ($interventionInfo3 && $interventionInfo3['status'] === 'mended')
                                                            ? 'mended'
                                                            : $riskCategory;
                                                    @endphp
                                                    <tr data-risk-level="{{ $effectiveRiskCategory3 }}">
                                                        <td>
                                                            <strong>{{ $row['Name'] ?? '—' }}</strong>
                                                        </td>
                                                        <td class="text-center">
                                                            <span class="badge {{ $riskBadge }} mb-1">
                                                                {{ $displayRiskLabel }}
                                                            </span>
                                                            <br>
                                                            <small
                                                                class="text-muted">{{ number_format($forecastAtt, 1) }}%
                                                                forecast</small>
                                                        </td>
                                                        <td class="text-center">
                                                            @if($interventionInfo3 && $interventionInfo3['status'] === 'mended')
                                                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Done</span>
                                                            @elseif($interventionInfo3 && $interventionInfo3['status'] === 'pending')
                                                                <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Pending</span>
                                                            @elseif(str_contains($riskCategory, 'high') || str_contains($displayRiskLabel, 'High') || str_contains($riskCategory, 'medium') || str_contains($displayRiskLabel, 'Medium'))
                                                                <button class="btn btn-outline-warning btn-sm flag-student-btn"
                                                                        data-student-id="{{ $studentId3 }}"
                                                                        data-student-name="{{ $row['Name'] ?? '' }}"
                                                                        data-risk-label="{{ $displayRiskLabel }}"
                                                                        data-forecast-pct="{{ $forecastAtt }}"
                                                                        title="Flag this student for intervention">
                                                                    <i class="fas fa-flag me-1"></i> Flag
                                                                </button>
                                                            @else
                                                                <span class="text-muted small">—</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-calendar fa-2x mb-2"></i>
                                        <p>No forecast data available.</p>
                                    </div>
                                @endif
                            </div>

