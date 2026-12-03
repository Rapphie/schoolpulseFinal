{{-- Enrollment page partial: quick-stats. Included from teacher/enrollment/index.blade.php. --}}
        <!-- Quick Stats -->
        <div class="row mb-3 g-2">
            <div class="col-md-3 col-6">
                <div class="quick-stat pending h-100">
                    <div class="stat-value">{{ $students->count() }}</div>
                    <div class="stat-label">Not Yet Enrolled</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @php
                            $studentsByGrade = $students
                                ->groupBy(function ($s) {
                                    return $s->profiles->sortByDesc('school_year_id')->first()?->grade_level_id ?? 0;
                                })
                                ->map(function ($gs) {
                                    $profile = $gs->first()->profiles->sortByDesc('school_year_id')->first();
                                    return [
                                        'name' => $profile?->gradeLevel?->name ?? 'N/A',
                                        'count' => $gs->count(),
                                        'level' => $profile?->gradeLevel?->level ?? 0,
                                    ];
                                })
                                ->sortBy('level');
                        @endphp
                        @foreach ($studentsByGrade as $grade)
                            <div class="d-flex justify-content-between px-1 small text-muted">
                                <span style="font-size: 0.7rem;">{{ $grade['name'] }}</span>
                                <span style="font-size: 0.7rem;" class="fw-bold">{{ $grade['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="quick-stat classes h-100">
                    <div class="stat-value">
                        {{ $classes->filter(fn($c) => $c->enrollments->count() < $c->capacity)->count() }}</div>
                    <div class="stat-label">Classes w/ Slots</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @php
                            $classesByGrade = $classes
                                ->groupBy(fn($c) => $c->section->gradeLevel->id)
                                ->map(
                                    fn($gc) => [
                                        'name' => $gc->first()->section->gradeLevel->name,
                                        'count' => $gc
                                            ->filter(fn($c) => $c->enrollments->count() < $c->capacity)
                                            ->count(),
                                        'level' => $gc->first()->section->gradeLevel->level,
                                    ],
                                )
                                ->sortBy('level');
                        @endphp
                        @foreach ($classesByGrade as $grade)
                            @if ($grade['count'] > 0)
                                <div class="d-flex justify-content-between px-1 small text-muted">
                                    <span style="font-size: 0.7rem;">{{ $grade['name'] }}</span>
                                    <span style="font-size: 0.7rem;" class="fw-bold">{{ $grade['count'] }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="quick-stat enrolled h-100">
                    <div class="stat-value">{{ $teacherEnrollments->flatten()->count() }}</div>
                    <div class="stat-label">{{ $enrollmentOwnerLabel }}</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @php
                            $myEnrollmentsByGrade = $teacherEnrollments
                                ->flatten()
                                ->groupBy(fn($e) => $e->class->section->gradeLevel->id)
                                ->map(
                                    fn($ge) => [
                                        'name' => $ge->first()->class->section->gradeLevel->name,
                                        'count' => $ge->count(),
                                        'level' => $ge->first()->class->section->gradeLevel->level,
                                    ],
                                )
                                ->sortBy('level');
                        @endphp
                        @foreach ($myEnrollmentsByGrade as $grade)
                            <div class="d-flex justify-content-between px-1 small text-muted">
                                <span style="font-size: 0.7rem;">{{ $grade['name'] }}</span>
                                <span style="font-size: 0.7rem;" class="fw-bold">{{ $grade['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="quick-stat slots h-100">
                    <div class="stat-value">{{ $classes->sum(fn($c) => max(0, $c->capacity - $c->enrollments->count())) }}
                    </div>
                    <div class="stat-label">Available Slots</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @php
                            $slotsByGrade = $classes
                                ->groupBy(fn($c) => $c->section->gradeLevel->id)
                                ->map(
                                    fn($gc) => [
                                        'name' => $gc->first()->section->gradeLevel->name,
                                        'slots' => $gc->sum(fn($c) => max(0, $c->capacity - $c->enrollments->count())),
                                        'level' => $gc->first()->section->gradeLevel->level,
                                    ],
                                )
                                ->sortBy('level');
                        @endphp
                        @foreach ($slotsByGrade as $grade)
                            @if ($grade['slots'] > 0)
                                <div class="d-flex justify-content-between px-1 small text-muted">
                                    <span style="font-size: 0.7rem;">{{ $grade['name'] }}</span>
                                    <span style="font-size: 0.7rem;" class="fw-bold">{{ $grade['slots'] }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
