{{-- Extracted from resources/views/teacher/students/show.blade.php: Grades History. --}}
                <!-- Grades History -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i data-feather="trending-up" class="icon-sm me-2"></i>
                            Grades History
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        @if ($student->profiles->isEmpty())
                            <div class="text-center py-4">
                                <i data-feather="file-text" class="text-muted mb-2"
                                    style="width: 32px; height: 32px;"></i>
                                <p class="text-muted mb-0">No grades history available.</p>
                            </div>
                        @else
                            <div class="accordion accordion-flush" id="gradesHistoryAccordion">
                                @foreach ($student->profiles as $profileIndex => $profile)
                                    @php
                                        $enrollment = $student->enrollments
                                            ->where('school_year_id', $profile->school_year_id)
                                            ->first();
                                        $attendance = $attendanceByYear[$profile->school_year_id] ?? null;
                                        $yearGrades =
                                            $student->grades->where('school_year_id', $profile->school_year_id) ??
                                            collect();
                                        $statusColors = [
                                            'pending' => 'bg-secondary',
                                            'active' => 'bg-info',
                                            'enrolled' => 'bg-info',
                                            'promoted' => 'bg-success',
                                            'retained' => 'bg-warning text-dark',
                                            'dropped' => 'bg-danger',
                                            'graduated' => 'bg-primary',
                                        ];
                                        $statusColor = $statusColors[$profile->status] ?? 'bg-secondary';
                                    @endphp
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="gradesHeading{{ $profileIndex }}">
                                            <button class="accordion-button {{ $profileIndex === 0 ? '' : 'collapsed' }}"
                                                type="button" data-bs-toggle="collapse"
                                                data-bs-target="#gradesCollapse{{ $profileIndex }}"
                                                aria-expanded="{{ $profileIndex === 0 ? 'true' : 'false' }}"
                                                aria-controls="gradesCollapse{{ $profileIndex }}">
                                                <div class="d-flex justify-content-between align-items-center w-100 me-3">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <strong>{{ $profile->schoolYear->name ?? 'N/A' }}</strong>
                                                        @if ($profile->is_current)
                                                            <span class="badge bg-primary">Current</span>
                                                        @endif
                                                        <span class="badge bg-light text-dark">
                                                            {{ $profile->gradeLevel->name ?? 'N/A' }}
                                                        </span>
                                                        @if ($enrollment && $enrollment->class && $enrollment->class->section)
                                                            <span
                                                                class="text-muted small">{{ $enrollment->class->section->name }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="d-flex align-items-center gap-2">
                                                        @if ($profile->final_average)
                                                            <span
                                                                class="fw-medium {{ $profile->final_average >= 75 ? 'text-success' : 'text-danger' }}">
                                                                {{ number_format($profile->final_average, 2) }}
                                                            </span>
                                                        @endif
                                                        <span class="badge {{ $statusColor }}">
                                                            {{ ucfirst($profile->status ?? 'active') }}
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
                                                @if ($yearGrades->isEmpty())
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
                                                                @foreach ($yearGrades->groupBy('subject_id') as $subjectId => $subjectGrades)
                                                                    @php
                                                                        $subject = $subjectGrades->first()->subject;
                                                                        $g1 = $subjectGrades
                                                                            ->where('quarter', 1)
                                                                            ->first();
                                                                        $g2 = $subjectGrades
                                                                            ->where('quarter', 2)
                                                                            ->first();
                                                                        $g3 = $subjectGrades
                                                                            ->where('quarter', 3)
                                                                            ->first();
                                                                        $g4 = $subjectGrades
                                                                            ->where('quarter', 4)
                                                                            ->first();
                                                                        $quarterGrades = collect([$g1, $g2, $g3, $g4])
                                                                            ->filter(fn($g) => $g && $g->grade !== null)
                                                                            ->pluck('grade');
                                                                        $finalAvg = $quarterGrades->isNotEmpty()
                                                                            ? round($quarterGrades->sum() / 4, 2)
                                                                            : null;
                                                                    @endphp
                                                                    <tr>
                                                                        <td>{{ $subject->name ?? 'Unknown' }}</td>
                                                                        <td class="text-center">
                                                                            {{ $g1->grade ?? '-' }}</td>
                                                                        <td class="text-center">
                                                                            {{ $g2->grade ?? '-' }}</td>
                                                                        <td class="text-center">
                                                                            {{ $g3->grade ?? '-' }}</td>
                                                                        <td class="text-center">
                                                                            {{ $g4->grade ?? '-' }}</td>
                                                                        <td class="text-center fw-bold">
                                                                            {{ $finalAvg !== null ? number_format($finalAvg, 2) : '-' }}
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
                                                        @if ($profile->final_average)
                                                            <span class="small">
                                                                <strong>General Average:</strong>
                                                                <span
                                                                    class="{{ $profile->final_average >= 75 ? 'text-success' : 'text-danger' }} fw-medium">
                                                                    {{ number_format($profile->final_average, 2) }}
                                                                </span>
                                                            </span>
                                                        @endif
                                                        @if ($attendance)
                                                            <span class="small">
                                                                <strong>Attendance:</strong>
                                                                <span class="text-success"
                                                                    title="Present">{{ $attendance['present'] }}</span>
                                                                <span class="text-muted">/</span>
                                                                <span class="text-danger"
                                                                    title="Absent">{{ $attendance['absent'] }}</span>
                                                                <span class="text-muted">/</span>
                                                                <span class="text-warning"
                                                                    title="Late">{{ $attendance['late'] }}</span>
                                                                <span class="text-muted small">(P/A/L)</span>
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <a href="{{ route('teacher.students.grades', ['student' => $student->id, 'sy' => $profile->school_year_id]) }}"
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

