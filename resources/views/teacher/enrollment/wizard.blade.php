{{-- Enrollment page partial: wizard. Included from teacher/enrollment/index.blade.php. --}}
        @if (isset($error))
            <div class="alert alert-warning">
                <strong>Enrollment Closed</strong><br>
                {{ $error }}
            </div>
        @else
            <!-- Enrollment Wizard -->
            <div class="card {{ $isEnrollmentReadOnly ? 'opacity-75' : '' }}" id="enrollmentWizardCard"
                data-readonly="{{ $isEnrollmentReadOnly ? 'true' : 'false' }}">
                <div class="card-body {{ $isEnrollmentReadOnly ? 'pe-none' : '' }}">
        @include('teacher.enrollment.wizard-stepper-step1')

        @include('teacher.enrollment.enrollment-step2-profile')

        @include('teacher.enrollment.enrollment-step3-class')

                    <!-- Step 4: Review & Submit -->
                    <div class="wizard-panel" data-panel="4">
                        <h5 class="mb-3">Review Enrollment</h5>

                        <!-- Single Student Review (for new students or single returning student) -->
                        <div id="singleStudentReview">
                            <!-- Edit Mode Toggle for Returning Students -->
                            <div id="singleEditModeToggle" class="edit-mode-toggle" style="display: none;">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="singleEditModeSwitch">
                                    <label class="form-check-label" for="singleEditModeSwitch">
                                        Enable Editing
                                    </label>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="card h-100">
                                        <div class="card-header">
                                            Student Information
                                        </div>
                                        <div class="card-body" id="summaryStudentInfo">
                                            <!-- Static view for new students -->
                                            <div id="staticStudentInfo">
                                                <div class="summary-item">
                                                    <span class="summary-label">Name</span>
                                                    <span class="summary-value" id="summaryStudentName">-</span>
                                                </div>
                                                <div class="summary-item">
                                                    <span class="summary-label">LRN</span>
                                                    <span class="summary-value" id="summaryStudentLrn">-</span>
                                                </div>
                                                <div class="summary-item">
                                                    <span class="summary-label">Gender</span>
                                                    <span class="summary-value" id="summaryStudentGender">-</span>
                                                </div>
                                                <div class="summary-item">
                                                    <span class="summary-label">Birthdate</span>
                                                    <span class="summary-value" id="summaryStudentBirthdate">-</span>
                                                </div>
                                                <div class="summary-item">
                                                    <span class="summary-label">Address</span>
                                                    <span class="summary-value" id="summaryStudentAddress">-</span>
                                                </div>
                                            </div>
                                            <!-- Editable view for returning students -->
                                            <div id="editableStudentInfo" style="display: none;">
                                                <div class="editable-row">
                                                    <span class="editable-label">First Name</span>
                                                    <div class="editable-value">
                                                        <input type="text"
                                                            class="review-editable-field single-edit-field"
                                                            name="single_student[first_name]" id="editFirstName"
                                                            disabled>
                                                    </div>
                                                </div>
                                                <div class="editable-row">
                                                    <span class="editable-label">Last Name</span>
                                                    <div class="editable-value">
                                                        <input type="text"
                                                            class="review-editable-field single-edit-field"
                                                            name="single_student[last_name]" id="editLastName"
                                                            disabled>
                                                    </div>
                                                </div>
                                                <div class="editable-row">
                                                    <span class="editable-label">LRN</span>
                                                    <div class="editable-value">
                                                        <input type="text"
                                                            class="review-editable-field single-edit-field"
                                                            name="single_student[lrn]" id="editLrn" disabled>
                                                    </div>
                                                </div>
                                                <div class="editable-row">
                                                    <span class="editable-label">Gender</span>
                                                    <div class="editable-value">
                                                        <select class="review-editable-field single-edit-field"
                                                            name="single_student[gender]" id="editGender" disabled>
                                                            <option value="male">Male</option>
                                                            <option value="female">Female</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="editable-row">
                                                    <span class="editable-label">Birthdate</span>
                                                    <div class="editable-value">
                                                        <input type="date"
                                                            class="review-editable-field single-edit-field"
                                                            name="single_student[birthdate]" id="editBirthdate"
                                                            disabled>
                                                    </div>
                                                </div>
                                                <div class="editable-row">
                                                    <span class="editable-label">Address</span>
                                                    <div class="editable-value">
                                                        <input type="text"
                                                            class="review-editable-field single-edit-field"
                                                            name="single_student[address]" id="editAddress" disabled>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card h-100">
                                        <div class="card-header">
                                            Class Information
                                        </div>
                                        <div class="card-body">
                                            <div class="summary-item">
                                                <span class="summary-label">Grade Level</span>
                                                <span class="summary-value" id="summaryGradeLevel">-</span>
                                            </div>
                                            <div class="summary-item">
                                                <span class="summary-label">Section</span>
                                                <span class="summary-value" id="summarySectionName">-</span>
                                            </div>
                                            <div class="summary-item">
                                                <span class="summary-label">Capacity</span>
                                                <span class="summary-value" id="summaryCapacity">-</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Enrollment Status Selection -->
                            <div class="row g-3 mt-2">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header">
                                            Enrollment Status
                                        </div>
                                        <div class="card-body">
                                            <div class="row g-3">
                                                <!-- For new students -->
                                                <div id="newStudentStatusOptions">
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input enrollment-status-radio"
                                                            type="radio" name="enrollment_status_radio"
                                                            id="statusEnrolled" value="enrolled" checked>
                                                        <label class="form-check-label" for="statusEnrolled">
                                                            <span class="badge bg-success me-1">Regular</span>
                                                            New student enrolling for the first time
                                                        </label>
                                                    </div>
                                                    <div class="form-check form-check-inline mt-2">
                                                        <input class="form-check-input enrollment-status-radio"
                                                            type="radio" name="enrollment_status_radio"
                                                            id="statusTransferred" value="transferred">
                                                        <label class="form-check-label" for="statusTransferred">
                                                            <span class="badge bg-info me-1">Transferee</span>
                                                            Student transferring from another school
                                                        </label>
                                                    </div>
                                                </div>
                                                <!-- For returning students -->
                                                <div id="returningStudentStatusOptions" style="display: none;">
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input enrollment-status-radio"
                                                            type="radio" name="enrollment_status_radio"
                                                            id="statusReturning" value="enrolled" checked>
                                                        <label class="form-check-label" for="statusReturning">
                                                            <span class="badge bg-success me-1">Regular</span>
                                                            Continuing from previous school year
                                                        </label>
                                                    </div>
                                                    <div id="droppedStudentInfo" class="mt-2"
                                                        style="display: none;">
                                                        <div class="alert alert-info py-2 mb-0">
                                                            <small>This student previously dropped. They are being
                                                                re-enrolled.</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="guardianSummaryCard" class="mt-3">
                                <div class="card">
                                    <div class="card-header">
                                        Guardian Information
                                    </div>
                                    <div class="card-body">
                                        <!-- Static view for new students -->
                                        <div id="staticGuardianInfo">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="summary-item">
                                                        <span class="summary-label">Name</span>
                                                        <span class="summary-value" id="summaryGuardianName">-</span>
                                                    </div>
                                                    <div class="summary-item">
                                                        <span class="summary-label">Relationship</span>
                                                        <span class="summary-value"
                                                            id="summaryGuardianRelationship">-</span>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="summary-item">
                                                        <span class="summary-label">Email</span>
                                                        <span class="summary-value" id="summaryGuardianEmail">-</span>
                                                    </div>
                                                    <div class="summary-item">
                                                        <span class="summary-label">Phone</span>
                                                        <span class="summary-value" id="summaryGuardianPhone">-</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- Editable view for returning students -->
                                        <div id="editableGuardianInfo" style="display: none;">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="editable-row">
                                                        <span class="editable-label">First Name</span>
                                                        <div class="editable-value">
                                                            <input type="text"
                                                                class="review-editable-field single-edit-field"
                                                                name="single_student[guardian_first_name]"
                                                                id="editGuardianFirstName" disabled>
                                                        </div>
                                                    </div>
                                                    <div class="editable-row">
                                                        <span class="editable-label">Last Name</span>
                                                        <div class="editable-value">
                                                            <input type="text"
                                                                class="review-editable-field single-edit-field"
                                                                name="single_student[guardian_last_name]"
                                                                id="editGuardianLastName" disabled>
                                                        </div>
                                                    </div>
                                                    <div class="editable-row">
                                                        <span class="editable-label">Relationship</span>
                                                        <div class="editable-value">
                                                            <select class="review-editable-field single-edit-field"
                                                                name="single_student[guardian_relationship]"
                                                                id="editGuardianRelationship" disabled>
                                                                <option value="">-- Select --</option>
                                                                <option value="parent">Parent</option>
                                                                <option value="sibling">Sibling</option>
                                                                <option value="relative">Relative</option>
                                                                <option value="guardian">Guardian</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="editable-row">
                                                        <span class="editable-label">Email</span>
                                                        <div class="editable-value">
                                                            <input type="email"
                                                                class="review-editable-field single-edit-field"
                                                                name="single_student[guardian_email]"
                                                                id="editGuardianEmail" disabled>
                                                        </div>
                                                    </div>
                                                    <div class="editable-row">
                                                        <span class="editable-label">Phone</span>
                                                        <div class="editable-value">
                                                            <input type="text"
                                                                class="review-editable-field single-edit-field"
                                                                name="single_student[guardian_phone]"
                                                                id="editGuardianPhone" disabled>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Class History Section for returning students -->
                            <div id="classHistoryCard" class="mt-3" style="display: none;">
                                <div class="card">
                                    <div class="card-header">
                                        Class History & Attendance
                                    </div>
                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="class-history-table" id="singleClassHistoryTable">
                                                <thead>
                                                    <tr>
                                                        <th>School Year</th>
                                                        <th>Grade</th>
                                                        <th>Section</th>
                                                        <th>Attendance</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="singleClassHistoryBody">
                                                    <!-- Will be populated dynamically -->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-warning mt-3">
                                <strong>Note:</strong> The student will be enrolled in the selected class.
                                <span id="guardianEmailNote">An email with login credentials will be sent to the
                                    guardian.</span>
                            </div>
                        </div>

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
                @endif
