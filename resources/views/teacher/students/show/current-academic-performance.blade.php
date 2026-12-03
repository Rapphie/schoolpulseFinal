{{-- Extracted from resources/views/teacher/students/show.blade.php: Current Academic Performance. --}}
                <!-- Current Academic Performance -->
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">
                            <i data-feather="award" class="icon-sm me-2"></i>
                            Current Academic Performance
                        </h6>
                        @if ($currentSchoolYear)
                            <span class="badge bg-primary">{{ $currentSchoolYear->name }}</span>
                        @endif
                    </div>
                    <div class="card-body p-0">
                        @php
                            $currentYearId = $currentSchoolYear->id ?? null;
                            $currentGrades = $student->grades->where('school_year_id', $currentYearId);
                        @endphp
                        @if ($currentGrades->isEmpty())
                            <div class="text-center py-4">
                                <i data-feather="file-text" class="text-muted mb-2"
                                    style="width: 32px; height: 32px;"></i>
                                <p class="text-muted mb-0">No grade records for the current school year.</p>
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
                                        @foreach ($currentGrades->groupBy('subject_id') as $subjectId => $grades)
                                            @php
                                                $subject = $grades->first()->subject;
                                                $g1 = $grades->where('quarter', 1)->first();
                                                $g2 = $grades->where('quarter', 2)->first();
                                                $g3 = $grades->where('quarter', 3)->first();
                                                $g4 = $grades->where('quarter', 4)->first();
                                                $quarterGrades = collect([$g1, $g2, $g3, $g4])
                                                    ->filter(fn($g) => $g && $g->grade !== null)
                                                    ->pluck('grade');
                                                $finalAvg = $quarterGrades->isNotEmpty()
                                                    ? round($quarterGrades->sum() / 4, 2)
                                                    : null;
                                            @endphp
                                            <tr>
                                                <td>{{ $subject->name ?? 'Unknown' }}</td>
                                                <td class="text-center">{{ $g1->grade ?? '-' }}</td>
                                                <td class="text-center">{{ $g2->grade ?? '-' }}</td>
                                                <td class="text-center">{{ $g3->grade ?? '-' }}</td>
                                                <td class="text-center">{{ $g4->grade ?? '-' }}</td>
                                                <td class="text-center fw-bold">
                                                    {{ $finalAvg !== null ? number_format($finalAvg, 2) : '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

