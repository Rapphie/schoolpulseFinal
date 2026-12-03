{{-- Enrollment page partial: enrollment-step2-profile. Included from teacher/enrollment/index.blade.php. --}}
                        <!-- Step 2: Profile Student (Student Information) -->
                        <div class="wizard-panel" data-panel="2">
                            <div id="newStudentForm">
                                <h5 class="mb-3">Student Profile</h5>

                                <!-- Student Basic Info Section -->
                                <div class="form-section">
                                    <div class="form-section-header">
                                        Basic Information <span class="badge bg-danger ms-2">Required</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label for="lrn" class="form-label">LRN <small
                                                    class="text-muted">(Optional)</small></label>
                                            <input type="text" class="form-control" id="lrn" name="lrn"
                                                value="{{ old('lrn') }}" placeholder="12-digit LRN">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="first_name" class="form-label">First Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="first_name" name="first_name"
                                                value="{{ old('first_name') }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="last_name" class="form-label">Last Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="last_name" name="last_name"
                                                value="{{ old('last_name') }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="gender" class="form-label">Gender <span
                                                    class="text-danger">*</span></label>
                                            <select class="form-select" id="gender" name="gender" required>
                                                <option value="male" {{ old('gender') == 'male' ? 'selected' : '' }}>
                                                    Male</option>
                                                <option value="female" {{ old('gender') == 'female' ? 'selected' : '' }}>
                                                    Female</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="birthdate" class="form-label">Birthdate <span
                                                    class="text-danger">*</span></label>
                                            <input type="date" class="form-control" id="birthdate" name="birthdate"
                                                value="{{ old('birthdate') }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="address" class="form-label">Address</label>
                                            <input type="text" class="form-control" id="address" name="address"
                                                value="{{ old('address') }}" placeholder="Home address">
                                        </div>
                                    </div>
                                </div>

                                <!-- Guardian Info Section -->
                                <div class="form-section">
                                    <div class="form-section-header">
                                        Guardian Information <span class="badge bg-danger ms-2">Required</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" role="switch"
                                                    id="use_existing_guardian" name="use_existing_guardian" value="1"
                                                    {{ old('use_existing_guardian') ? 'checked' : '' }}>
                                                <label class="form-check-label" for="use_existing_guardian">
                                                    Use Existing Guardian
                                                </label>
                                            </div>
                                            <input type="hidden" id="guardian_id" name="guardian_id"
                                                value="{{ old('guardian_id') }}">
                                        </div>
                                        <div class="col-md-12 d-none" id="existingGuardianSearchContainer">
                                            <label for="existing_guardian_search" class="form-label">Search Existing
                                                Guardian</label>
                                            <div class="position-relative">
                                                <input type="text" class="form-control" id="existing_guardian_search"
                                                    placeholder="Search for a guardian..." autocomplete="off">
                                                <div class="dropdown-menu w-100" id="existing_guardian_dropdown"></div>
                                            </div>
                                            <small class="text-muted">Type at least 2 characters to search guardians.</small>
                                            <div id="guardianSearchStatus" class="small mt-2 d-none"></div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="guardian_first_name" class="form-label">First Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="guardian_first_name"
                                                name="guardian_first_name" value="{{ old('guardian_first_name') }}"
                                                required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="guardian_last_name" class="form-label">Last Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="guardian_last_name"
                                                name="guardian_last_name" value="{{ old('guardian_last_name') }}"
                                                required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="guardian_email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="guardian_email"
                                                name="guardian_email" value="{{ old('guardian_email') }}"
                                                placeholder="parent@email.com">
                                            <small class="text-muted">Login credentials will be sent to this email</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="guardian_phone" class="form-label">Phone</label>
                                            <input type="text" class="form-control" id="guardian_phone"
                                                name="guardian_phone" value="{{ old('guardian_phone') }}"
                                                placeholder="09XX XXX XXXX">
                                        </div>
                                        <div class="col-md-12">
                                            <label for="guardian_relationship" class="form-label">Relationship to Student
                                                <span class="text-danger">*</span></label>
                                            <select class="form-select" id="guardian_relationship"
                                                name="guardian_relationship" required>
                                                <option value="parent"
                                                    {{ old('guardian_relationship') == 'parent' ? 'selected' : '' }}>Parent
                                                </option>
                                                <option value="sibling"
                                                    {{ old('guardian_relationship') == 'sibling' ? 'selected' : '' }}>
                                                    Sibling</option>
                                                <option value="relative"
                                                    {{ old('guardian_relationship') == 'relative' ? 'selected' : '' }}>
                                                    Relative</option>
                                                <option value="guardian"
                                                    {{ old('guardian_relationship') == 'guardian' ? 'selected' : '' }}>
                                                    Guardian</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- Additional Info Section (Collapsible) -->
                                <div class="form-section">
                                    <div class="form-section-header collapsible-header collapsed"
                                        data-bs-toggle="collapse" data-bs-target="#additionalInfoSection"
                                        aria-expanded="false">
                                        Additional Information <span class="badge bg-secondary ms-2">Optional</span>
                                    </div>
                                    <div class="collapse" id="additionalInfoSection">
                                        <div class="row g-3 pt-3">
                                            <div class="col-md-4">
                                                <label for="distance_km" class="form-label">Distance from School
                                                    (km)</label>
                                                <input type="number" step="0.01" min="0" class="form-control"
                                                    id="distance_km" name="distance_km" value="{{ old('distance_km') }}"
                                                    placeholder="e.g., 2.5">
                                            </div>
                                            <div class="col-md-4">
                                                <label for="transportation" class="form-label">Mode of
                                                    Transportation</label>
                                                <select class="form-select" id="transportation" name="transportation">
                                                    <option value="">-- Select --</option>
                                                    <option value="Walk"
                                                        {{ old('transportation') == 'Walk' ? 'selected' : '' }}>Walk
                                                    </option>
                                                    <option value="Bicycle"
                                                        {{ old('transportation') == 'Bicycle' ? 'selected' : '' }}>Bicycle
                                                    </option>
                                                    <option value="Motorcycle"
                                                        {{ old('transportation') == 'Motorcycle' ? 'selected' : '' }}>
                                                        Motorcycle</option>
                                                    <option value="Tricycle"
                                                        {{ old('transportation') == 'Tricycle' ? 'selected' : '' }}>
                                                        Tricycle</option>
                                                    <option value="Jeepney"
                                                        {{ old('transportation') == 'Jeepney' ? 'selected' : '' }}>Jeepney
                                                    </option>
                                                    <option value="Bus"
                                                        {{ old('transportation') == 'Bus' ? 'selected' : '' }}>Bus</option>
                                                    <option value="Private Vehicle"
                                                        {{ old('transportation') == 'Private Vehicle' ? 'selected' : '' }}>
                                                        Private Vehicle</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label for="family_income" class="form-label">Socioeconomic Status</label>
                                                <select class="form-select" id="family_income" name="family_income">
                                                    <option value="">-- Select --</option>
                                                    <option value="Low"
                                                        {{ old('family_income') == 'Low' ? 'selected' : '' }}>Low</option>
                                                    <option value="Medium"
                                                        {{ old('family_income') == 'Medium' ? 'selected' : '' }}>Medium
                                                    </option>
                                                    <option value="High"
                                                        {{ old('family_income') == 'High' ? 'selected' : '' }}>High
                                                    </option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Returning Student Summary - shown when students are already selected from step 1 --}}
                            <div id="returningStudentSummary" style="display: none;">
                                <h5 class="mb-2">Selected Students</h5>
                                <p class="text-muted mb-3">Review the students you're about to re-enroll</p>

                                <div class="alert alert-info mb-3">
                                    Re-enrolling <strong id="returningStudentCount">0</strong> student(s).
                                </div>

                                <div id="nextGradeLevelBadge" class="mb-3">
                                    Promoting to: <strong id="promotingToGrade">-</strong>
                                </div>

                                <div id="selectedStudentsList" class="mb-3"
                                    style="max-height: 350px; overflow-y: auto;">
                                    <!-- Selected students will be rendered here -->
                                </div>
                            </div>

                            {{-- Existing Profile Selection - shown when "enroll" type is selected, students are loaded here --}}
                            <div id="existingProfileSelection" style="display: none;">
                                <h5 class="mb-2">Select Pending Student Profile</h5>
                                <p class="text-muted mb-3">Choose a pending student profile to enroll in their current
                                    grade level</p>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label small text-muted">Filter by Grade Level</label>
                                        <select class="form-select form-select-sm" id="existingProfileGradeFilter">
                                            <option value="">All Grade Levels</option>
                                            @php
                                                // Filter for students with 'pending' status profile in the ACTIVE school year
                                                $activeSchoolYearIdForFilter = $currentSchoolYear
                                                    ? $currentSchoolYear->id
                                                    : null;
                                                $pendingStudentGradeLevels = $students
                                                    ->filter(function ($s) use ($activeSchoolYearIdForFilter) {
                                                        $activeYearProfile = $activeSchoolYearIdForFilter
                                                            ? $s->profiles->firstWhere(
                                                                'school_year_id',
                                                                $activeSchoolYearIdForFilter,
                                                            )
                                                            : null;
                                                        return $activeYearProfile &&
                                                            $activeYearProfile->status === 'pending';
                                                    })
                                                    ->map(function ($s) use ($activeSchoolYearIdForFilter) {
                                                        $activeYearProfile = $activeSchoolYearIdForFilter
                                                            ? $s->profiles->firstWhere(
                                                                'school_year_id',
                                                                $activeSchoolYearIdForFilter,
                                                            )
                                                            : null;
                                                        return $activeYearProfile?->gradeLevel;
                                                    })
                                                    ->filter()
                                                    ->unique('id')
                                                    ->sortBy('level');
                                            @endphp
                                            @foreach ($pendingStudentGradeLevels as $level)
                                                <option value="{{ $level->id }}">{{ $level->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label small text-muted">Search</label>
                                        <input type="text" class="form-control form-control-sm"
                                            id="existingProfileSearch" placeholder="Search by name, LRN, or ID...">
                                    </div>
                                    <div class="col-md-3 d-flex align-items-end">
                                        <button type="button" class="btn btn-outline-primary btn-sm w-100"
                                            id="selectAllExistingProfiles">
                                            Select All
                                        </button>
                                    </div>
                                </div>

                                <!-- Selected Students Counter -->
                                <div id="existingProfileCounter" class="alert alert-success py-2 mb-3"
                                    style="display: none;">
                                    <strong id="existingProfileCount">0</strong> students selected
                                    <button type="button" class="btn btn-link btn-sm p-0 ms-2 text-danger"
                                        id="clearExistingProfileSelection">
                                        Clear all
                                    </button>
                                </div>

                                <div id="existingProfileResults" style="max-height: 350px; overflow-y: auto;">
                                    <!-- Students will be rendered by JavaScript -->
                                </div>
                            </div>

                            <div class="wizard-navigation">
                                <button type="button" class="btn btn-outline-secondary" id="step2Back">
                                    Back
                                </button>
                                <button type="button" class="btn btn-primary" id="step2Next">
                                    Continue
                                </button>
                            </div>
                        </div>

