{{-- Absenteeism analytics partial: panes/queue-tab. --}}
                            <!-- Queue Tab -->
                            <div class="tab-pane fade show active" id="queue-content" role="tabpanel" aria-labelledby="queue-tab">
                                <p class="text-muted small mb-3">
                                    Students flagged for immediate intervention based on declining trends or manual flagging.
                                </p>
                                @if (!empty($interventionQueue))
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover align-middle" id="interventionTable">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Student</th>
                                                    <th style="width: 115px;">Severity</th>
                                                    <th>Reason</th>
                                                    <th style="width: 100px;">Flag Status</th>
                                                    <th style="width: 180px;">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($interventionQueue as $item)
                                                    @php
                                                        $severity = $item['severity'] ?? 'warning';
                                                        $severityClass =
                                                            $severity === 'critical'
                                                                ? 'severity-badge-critical'
                                                                : 'severity-badge-warning';
                                                        $itemIntervention = !empty($item['student_id']) ? ($interventionStatusMap[$item['student_id']] ?? null) : null;
                                                    @endphp
                                                    <tr>
                                                        <td>
                                                            <strong>{{ $item['name'] ?? '—' }}</strong>
                                                            <div class="text-muted small">{{ $item['class_label'] ?? 'N/A' }}
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span
                                                                class="badge {{ $severityClass }}">{{ ucfirst($severity) }}</span>
                                                        </td>
                                                        <td>
                                                            <div class="small mb-1">
                                                                {{ implode('; ', $item['reason_tags'] ?? []) }}
                                                            </div>
                                                            <div class="small text-muted">
                                                                {{ $item['recommended_action'] ?? '' }}
                                                            </div>
                                                        </td>
                                                        <td class="text-center">
                                                            @if($itemIntervention && $itemIntervention['status'] === 'pending')
                                                                <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Pending</span>
                                                            @else
                                                                <span class="badge bg-light text-dark border">Unflagged</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if (!empty($item['student_id']))
                                                                <div class="d-flex flex-column gap-1">
                                                                    @if($itemIntervention && $itemIntervention['status'] === 'pending')
                                                                        <button class="btn btn-success btn-sm mend-btn"
                                                                                data-intervention-id="{{ $itemIntervention['id'] }}"
                                                                                title="Mark as mended (resolved)">
                                                                            <i class="fas fa-check me-1"></i> Mended
                                                                        </button>
                                                                    @elseif(!$itemIntervention)
                                                                        <button class="btn btn-outline-warning btn-sm flag-student-btn"
                                                                                data-student-id="{{ $item['student_id'] }}"
                                                                                data-student-name="{{ $item['name'] ?? '' }}"
                                                                                data-risk-label="{{ ucfirst($severity) }}"
                                                                                data-forecast-pct="{{ $item['risk_display_pct'] ?? 0 }}"
                                                                                title="Flag this student for intervention">
                                                                            <i class="fas fa-flag me-1"></i> Flag
                                                                        </button>
                                                                    @endif
                                                                    <div class="d-flex gap-1">
                                                                        <a href="{{ route('teacher.students.show', $item['student_id']) }}"
                                                                            class="btn btn-outline-primary btn-sm">Profile</a>
                                                                        <a href="{{ route('teacher.attendance.records', ['student_id' => $item['student_id']]) }}"
                                                                            class="btn btn-outline-secondary btn-sm">Attendance</a>
                                                                    </div>
                                                                </div>
                                                            @else
                                                                <span class="text-muted small">No action</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-shield-check fa-2x mb-2"></i>
                                        <p class="mb-0">No immediate intervention required.</p>
                                    </div>
                                @endif
                            </div>
