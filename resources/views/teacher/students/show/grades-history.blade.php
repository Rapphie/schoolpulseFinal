{{-- Extracted from resources/views/teacher/students/show.blade.php: Grades History. --}}
{{-- The rows are built by App\Services\StudentProfileService::gradesHistory();
     this partial only renders $gradesHistory. --}}
                <!-- Grades History -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i data-feather="trending-up" class="icon-sm me-2"></i>
                            Grades History
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        @if (empty($gradesHistory))
                            <div class="text-center py-4">
                                <i data-feather="file-text" class="text-muted mb-2"
                                    style="width: 32px; height: 32px;"></i>
                                <p class="text-muted mb-0">No grades history available.</p>
                            </div>
                        @else
                            <div class="accordion accordion-flush" id="gradesHistoryAccordion">
                                @foreach ($gradesHistory as $profileIndex => $year)
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="gradesHeading{{ $profileIndex }}">
                                            <button class="accordion-button {{ $profileIndex === 0 ? '' : 'collapsed' }}"
                                                type="button" data-bs-toggle="collapse"
                                                data-bs-target="#gradesCollapse{{ $profileIndex }}"
                                                aria-expanded="{{ $profileIndex === 0 ? 'true' : 'false' }}"
                                                aria-controls="gradesCollapse{{ $profileIndex }}">
                                                <div class="d-flex justify-content-between align-items-center w-100 me-3">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <strong>{{ $year['school_year_name'] }}</strong>
                                                        @if ($year['is_current'])
                                                            <span class="badge bg-primary">Current</span>
                                                        @endif
                                                        <span class="badge bg-light text-dark">
                                                            {{ $year['grade_level_name'] }}
                                                        </span>
                                                        @if ($year['has_section'])
                                                            <span
                                                                class="text-muted small">{{ $year['section_name'] }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="d-flex align-items-center gap-2">
                                                        @if ($year['final_average'])
                                                            <span
                                                                class="fw-medium {{ $year['final_average'] >= 75 ? 'text-success' : 'text-danger' }}">
                                                                {{ number_format($year['final_average'], 2) }}
                                                            </span>
                                                        @endif
                                                        <span class="badge {{ $year['status_color'] }}">
                                                            {{ ucfirst($year['status'] ?? 'active') }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </button>
                                        </h2>
                                        <div id="gradesCollapse{{ $profileIndex }}"
                                            class="accordion-collapse collapse {{ $profileIndex === 0 ? 'show' : '' }}"
                                            aria-labelledby="gradesHeading{{ $profileIndex }}"
                                            data-bs-parent="#gradesHistoryAccordion">
                                            <div class="accordion-body p-0">
                                                @if (empty($year['subjects']))
                                                    <div class="text-center py-3">
                                                        <p class="text-muted mb-0">No grade records for this school
                                                            year.</p>
                                                    </div>
                                                @else
                                                    <div class="table-responsive">
                                                        <table class="table table-hover mb-0">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th>Subject</th>
                                                                    <th class="text-center">1st</th>
                                                                    <th class="text-center">2nd</th>
                                                                    <th class="text-center">3rd</th>
                                                                    <th class="text-center">4th</th>
                                                                    <th class="text-center">Final</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($year['subjects'] as $subject)
                                                                    <tr>
                                                                        <td>{{ $subject['name'] }}</td>
                                                                        <td class="text-center">
                                                                            {{ $subject['quarters'][1] ?? '-' }}</td>
                                                                        <td class="text-center">
                                                                            {{ $subject['quarters'][2] ?? '-' }}</td>
                                                                        <td class="text-center">
                                                                            {{ $subject['quarters'][3] ?? '-' }}</td>
                                                                        <td class="text-center">
                                                                            {{ $subject['quarters'][4] ?? '-' }}</td>
                                                                        <td class="text-center fw-bold">
                                                                            {{ $subject['final_average'] !== null ? number_format($subject['final_average'], 2) : '-' }}
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @endif
                                                <div
                                                    class="px-3 py-2 bg-light border-top d-flex justify-content-between align-items-center">
                                                    <div class="d-flex align-items-center gap-3">
                                                        @if ($year['final_average'])
                                                            <span class="small">
                                                                <strong>General Average:</strong>
                                                                <span
                                                                    class="{{ $year['final_average'] >= 75 ? 'text-success' : 'text-danger' }} fw-medium">
                                                                    {{ number_format($year['final_average'], 2) }}
                                                                </span>
                                                            </span>
                                                        @endif
                                                        @if ($year['attendance'])
                                                            <span class="small">
                                                                <strong>Attendance:</strong>
                                                                <span class="text-success"
                                                                    title="Present">{{ $year['attendance']['present'] }}</span>
                                                                <span class="text-muted">/</span>
                                                                <span class="text-danger"
                                                                    title="Absent">{{ $year['attendance']['absent'] }}</span>
                                                                <span class="text-muted">/</span>
                                                                <span class="text-warning"
                                                                    title="Late">{{ $year['attendance']['late'] }}</span>
                                                                <span class="text-muted small">(P/A/L)</span>
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <a href="{{ route('teacher.students.grades', ['student' => $student->id, 'sy' => $year['school_year_id']]) }}"
                                                        class="btn btn-outline-primary btn-sm">
                                                        <i data-feather="eye" class="icon-sm me-1"></i> View Details
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

