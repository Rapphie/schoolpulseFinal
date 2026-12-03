{{-- Enrollment page partial: enrollment-step4-review. Included from teacher/enrollment/index.blade.php. --}}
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

