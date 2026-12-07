{{-- Enrollment page partial: quick-stats. Included from teacher/enrollment/index.blade.php. --}}
{{-- The aggregates are built by App\Services\Enrollment\EnrollmentPageDataService::quickStats();
     this partial only renders $quickStats. --}}
        <!-- Quick Stats -->
        <div class="row mb-3 g-2">
            <div class="col-md-3 col-6">
                <div class="quick-stat pending h-100">
                    <div class="stat-value">{{ $quickStats['notYetEnrolledCount'] }}</div>
                    <div class="stat-label">Not Yet Enrolled</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @foreach ($quickStats['studentsByGrade'] as $grade)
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
                        {{ $quickStats['classesWithSlotsCount'] }}</div>
                    <div class="stat-label">Classes w/ Slots</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @foreach ($quickStats['classesByGrade'] as $grade)
                            <div class="d-flex justify-content-between px-1 small text-muted">
                                <span style="font-size: 0.7rem;">{{ $grade['name'] }}</span>
                                <span style="font-size: 0.7rem;" class="fw-bold">{{ $grade['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="quick-stat enrolled h-100">
                    <div class="stat-value">{{ $quickStats['myEnrollmentsCount'] }}</div>
                    <div class="stat-label">{{ $enrollmentOwnerLabel }}</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @foreach ($quickStats['myEnrollmentsByGrade'] as $grade)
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
                    <div class="stat-value">{{ $quickStats['availableSlots'] }}
                    </div>
                    <div class="stat-label">Available Slots</div>
                    <div class="mt-2 border-top pt-2" style="max-height: 100px; overflow-y: auto;">
                        @foreach ($quickStats['slotsByGrade'] as $grade)
                            <div class="d-flex justify-content-between px-1 small text-muted">
                                <span style="font-size: 0.7rem;">{{ $grade['name'] }}</span>
                                <span style="font-size: 0.7rem;" class="fw-bold">{{ $grade['slots'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
