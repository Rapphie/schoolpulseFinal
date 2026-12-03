{{-- Enrollment page partial: enrollment-step3-class. Included from teacher/enrollment/index.blade.php. --}}
                        <!-- Step 3: Enroll to Class -->
                        <div class="wizard-panel" data-panel="3">
                            <h5 class="mb-3">Select Class</h5>

                            <div id="nextGradeLevelNotice" class="alert alert-info mb-3" style="display: none;">
                                <span id="nextGradeLevelText">Showing classes for the next grade level.</span>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Filter by Grade Level</label>
                                    <select class="form-select" id="gradeLevelFilter">
                                        <option value="">All Grade Levels</option>
                                        @php
                                            $gradeLevels = $classes
                                                ->map(fn($c) => $c->section->gradeLevel)
                                                ->unique('id')
                                                ->sortBy('id');
                                        @endphp
                                        @foreach ($gradeLevels as $level)
                                            <option value="{{ $level->id }}">{{ $level->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Search Class</label>
                                    <input type="text" class="form-control" id="classSearch"
                                        placeholder="Search by section name...">
                                </div>
                            </div>

                            <div id="classesContainer" style="max-height: 400px; overflow-y: auto;">
                                @foreach ($classes->sortBy(fn($c) => [$c->section->gradeLevel->id, $c->section->name]) as $class)
                                    @php
                                        $enrolled = $class->enrollments->count();
                                        $capacity = $class->capacity;
                                        $percentage = $capacity > 0 ? ($enrolled / $capacity) * 100 : 100;
                                        $isFull = $enrolled >= $capacity;

                                        if ($percentage >= 100) {
                                            $capacityClass = 'capacity-full';
                                        } elseif ($percentage >= 80) {
                                            $capacityClass = 'capacity-high';
                                        } elseif ($percentage >= 50) {
                                            $capacityClass = 'capacity-medium';
                                        } else {
                                            $capacityClass = 'capacity-low';
                                        }
                                    @endphp
                                    <div class="class-card {{ $isFull ? 'full' : '' }}"
                                        data-class-id="{{ $class->id }}"
                                        data-grade-level="{{ $class->section->gradeLevel->id }}"
                                        data-section-name="{{ strtolower($class->section->name) }}"
                                        data-full="{{ $isFull ? '1' : '0' }}">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1">
                                                    <span
                                                        class="badge bg-primary me-2">{{ $class->section->gradeLevel->name }}</span>
                                                    {{ $class->section->name }}
                                                </h6>
                                                <small class="text-muted">
                                                    School Year: {{ $currentSchoolYear->name ?? 'Current' }}
                                                </small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge {{ $isFull ? 'bg-danger' : 'bg-success' }}">
                                                    {{ $enrolled }}/{{ $capacity }}
                                                </span>
                                                @if ($isFull)
                                                    <div class="small text-danger mt-1">Full</div>
                                                @else
                                                    <div class="small text-success mt-1">{{ $capacity - $enrolled }} slots
                                                        left</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="class-capacity-bar">
                                            <div class="fill {{ $capacityClass }}"
                                                style="width: {{ min($percentage, 100) }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            @empty(!$classes)
                                <span class="p-3 mb-2 rounded text-white">No classes added in this SY. Contact School
                                    Admin</span>
                            @endempty
                        </div>

                        <div class="wizard-navigation">
                            <button type="button" class="btn btn-outline-secondary" id="step3Back">
                                Back
                            </button>
                            <button type="button" class="btn btn-primary" id="step3Next" disabled>
                                Review
                            </button>
                        </div>
                    </div>

