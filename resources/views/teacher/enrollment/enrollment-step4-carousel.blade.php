{{-- Enrollment page partial: enrollment-step4-carousel. Included from teacher/enrollment/index.blade.php. --}}
                        <!-- Multi-Student Carousel Review (for multiple returning students) -->
                        <div id="multiStudentReview" style="display: none;">
                            <div class="student-carousel">
                                <!-- Carousel Header -->
                                <div class="carousel-header">
                                    <div>
                                        <div class="carousel-counter">
                                            <span id="currentStudentIndex">1</span> of <span
                                                id="totalStudentsCount">0</span> Students
                                        </div>
                                    </div>
                                    <div class="carousel-nav-buttons">
                                        <button type="button" class="carousel-nav-btn" id="carouselPrev" disabled>
                                            ←
                                        </button>
                                        <button type="button" class="carousel-nav-btn" id="carouselNext">
                                            →
                                        </button>
                                    </div>
                                </div>

                                <!-- Class Info (Shared for all students) -->
                                <div class="card mb-3">
                                    <div class="card-header py-2">
                                        Enrolling to Class
                                    </div>
                                    <div class="card-body py-2">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong id="carouselGradeLevel">-</strong> -
                                                <span id="carouselSectionName">-</span>
                                            </div>
                                            <span class="badge bg-secondary" id="carouselCapacity">-</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Carousel Slides Container -->
                                <div class="carousel-slides-container" id="carouselSlidesContainer">
                                    <!-- Slides will be dynamically inserted here -->
                                </div>

                                <!-- Progress Dots -->
                                <div class="carousel-progress" id="carouselProgress">
                                    <!-- Dots will be dynamically inserted here -->
                                </div>

                                <!-- Confirmation Summary -->
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-muted">Confirmed Students:</span>
                                        <span class="badge bg-success fs-6" id="confirmedCountBadge">0 / 0</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-success" role="progressbar"
                                            id="confirmProgressBar" style="width: 0%"></div>
                                    </div>
                                </div>

                                <!-- All Confirmed Message -->
                                <div class="all-confirmed-message mt-3" id="allConfirmedMessage">
                                    <strong>All Students Reviewed!</strong>
                                    <p class="mb-0">You can now submit the enrollment.</p>
                                </div>
                            </div>

                            <div class="alert alert-info mt-3">
                                <strong>Bulk Enrollment:</strong> All confirmed students will be enrolled to <strong
                                    id="bulkClassName">-</strong>.
                            </div>
                        </div>

                        <!-- Sticky Submit Container for Step 4 -->
                        <div id="stickySubmitContainer" class="sticky-submit-container">
                            <div class="wizard-navigation">
                                <button type="button" class="btn btn-outline-secondary" id="step4Back">
                                    Back
                                </button>
                                <button type="submit" class="btn btn-success" id="submitEnrollment">
                                    Confirm Enrollment
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<!-- My Enrollments Modal -->
<div class="modal fade" id="enrollmentModal" tabindex="-1" aria-labelledby="enrollmentModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="enrollmentModalLabel">
                    {{ $enrollmentOwnerLabel }} This Year
                    <span class="badge bg-secondary ms-2" id="myEnrollmentsMatchCount">
                        {{ $teacherEnrollments->flatten()->count() }} students
                    </span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if ($teacherEnrollments->isEmpty())
                    <div class="text-center py-4">
                        <h6 class="text-muted">No Enrollments Yet</h6>
                        <p class="text-muted small">Students you enroll will appear here.</p>
                    </div>
                @else
                    <div class="mb-3">
                        <label for="enrollmentModalSearch" class="form-label mb-1">Search Students</label>
                        <input type="text" id="enrollmentModalSearch" class="form-control"
                            placeholder="Search by LRN or student name">
                    </div>
                    <div class="accordion" id="enrollmentAccordion">
                        @foreach ($teacherEnrollments as $classId => $enrollments)
                            @php $class = $enrollments->first()->class; @endphp
                            <div class="accordion-item" data-class-id="{{ $classId }}">
                                <h2 class="accordion-header">
                                    <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}"
                                        type="button" data-bs-toggle="collapse"
                                        data-bs-target="#class{{ $classId }}">
                                        <span
                                            class="badge bg-primary me-2">{{ $class->section->gradeLevel->name }}</span>
                                        {{ $class->section->name }}
                                        <span class="badge bg-secondary ms-2 js-enrollment-count"
                                            data-class-id="{{ $classId }}">{{ $enrollments->count() }}
                                            students</span>
                                    </button>
                                </h2>
                                <div id="class{{ $classId }}"
                                    class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}"
                                    data-bs-parent="#enrollmentAccordion">
                                    <div class="accordion-body p-0">
                                        <table class="table table-hover mb-0 js-my-enrollments-datatable"
                                            id="myEnrollmentsTable{{ $classId }}">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>LRN</th>
                                                    <th>Student Name</th>
                                                    <th>Enrolled On</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($enrollments as $enrollment)
                                                    <tr>
                                                        <td>{{ $enrollment->student->lrn ?? 'N/A' }}</td>
                                                        <td>{{ $enrollment->student->first_name }}
                                                            {{ $enrollment->student->last_name }}</td>
                                                        <td>{{ $enrollment->created_at->format('M d, Y h:i A') }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
