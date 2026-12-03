{{-- Absenteeism analytics partial: panes/mended-tab. --}}
                            <!-- Mended Tab -->
                            <div class="tab-pane fade" id="mended-content" role="tabpanel" aria-labelledby="mended-tab">
                                <p class="text-muted small mb-3">
                                    Students who have been flagged for intervention and marked as mended (resolved).
                                </p>
                                @if(!empty($mendedInterventions) && count($mendedInterventions) > 0)
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover align-middle" id="mendedTable">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Student Name</th>
                                                    <th class="text-center" style="width: 150px;">Risk Level</th>
                                                    <th>Remarks</th>
                                                    <th class="text-center" style="width: 130px;">Flagged On</th>
                                                    <th class="text-center" style="width: 130px;">Mended On</th>
                                                    <th class="text-center" style="width: 140px;">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($mendedInterventions as $item)
                                                    <tr>
                                                        <td><strong>{{ $item['student_name'] }}</strong></td>
                                                        <td class="text-center">
                                                            <span class="badge bg-success">Mended</span>
                                                            <br>
                                                            <small class="text-muted">{{ number_format($item['forecast_pct'], 1) }}% forecast</small>
                                                        </td>
                                                        <td>
                                                            @if($item['remarks'])
                                                                {{ $item['remarks'] }}
                                                            @else
                                                                <span class="text-muted fst-italic">No remarks</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-center">{{ $item['created_at'] ?? '—' }}</td>
                                                        <td class="text-center">{{ $item['resolved_at'] ?? '—' }}</td>
                                                        <td class="text-center">
                                                            <button class="btn btn-outline-secondary btn-sm reopen-btn"
                                                                    data-intervention-id="{{ $item['intervention_id'] }}"
                                                                    title="Reopen this intervention">
                                                                <i class="fas fa-undo me-1"></i> Reopen
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                                        <p class="mb-0">No mended students yet. Flag high-risk students and mark them as mended once resolved.</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header py-3 section-header">
                        <h6 class="m-0 fw-bold">Declining Attendance Trends</h6>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">
                            Warning at 5-point drop and critical at 10-point drop from previous month.
                        </p>
                        @if (!empty($decliningTrendRows))
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle" id="decliningTrendTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Student</th>
                                            <th>Class</th>
                                            <th class="text-center" style="width: 140px;">Previous Month</th>
                                            <th class="text-center" style="width: 140px;">Current Month</th>
                                            <th class="text-center" style="width: 120px;">Drop</th>
                                            <th class="text-center" style="width: 120px;">Severity</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($decliningTrendRows as $item)
                                            @php
                                                $severity = $item['severity'] ?? 'warning';
                                                $severityClass =
                                                    $severity === 'critical'
                                                        ? 'severity-badge-critical'
                                                        : 'severity-badge-warning';
                                            @endphp
                                            <tr>
                                                <td><strong>{{ $item['name'] ?? '—' }}</strong></td>
                                                <td>{{ $item['class_label'] ?? 'N/A' }}</td>
                                                <td class="text-center">
                                                    {{ number_format((float) ($item['att_past1'] ?? 0), 1) }}%
                                                </td>
                                                <td class="text-center">
                                                    {{ number_format((float) ($item['att_current'] ?? 0), 1) }}%
                                                </td>
                                                <td class="text-center text-danger fw-semibold">
                                                    {{ number_format((float) ($item['attendance_drop'] ?? 0), 1) }}
                                                </td>
                                                <td class="text-center">
                                                    <span
                                                        class="badge {{ $severityClass }}">{{ ucfirst($severity) }}</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-chart-line fa-2x mb-2"></i>
                                <p class="mb-0">No declining attendance trends detected.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

