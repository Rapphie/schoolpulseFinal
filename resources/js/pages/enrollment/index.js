// Teacher enrollment page behaviour (wizard, class search, DataTables).
//
// Page data is rendered by the Blade view as a JSON blob
// (#enrollment-page-data) so no Blade expressions leak into JavaScript.

document.addEventListener('DOMContentLoaded', function() {
    // State management
    const state = {
        currentStep: 1,
        studentType: null, // 'new', 'returning', or 'enroll'
        selectedStudentId: null, // For single new student
        selectedStudentData: null,
        selectedStudentIds: [], // For multi-select returning students
        selectedStudentsData: [], // Array of selected student objects
        selectedClassId: null,
        selectedClassData: null
    };

    const enrollmentModal = document.getElementById('enrollmentModal');
    const enrollmentModalSearch = document.getElementById('enrollmentModalSearch');
    const myEnrollmentDataTables = [];

    function formatStudentCount(count) {
        return `${count} student${count === 1 ? '' : 's'}`;
    }

    function updateMyEnrollmentCountBadges() {
        if (!window.jQuery || !$.fn.DataTable) {
            return;
        }

        let totalMatchedStudents = 0;

        $('#enrollmentModal table.js-my-enrollments-datatable').each(function() {
            if (!$.fn.DataTable.isDataTable(this)) {
                return;
            }

            const table = $(this).DataTable();
            const classId = this.id.replace('myEnrollmentsTable', '');
            const matchedStudents = table.rows({
                search: 'applied'
            }).count();

            totalMatchedStudents += matchedStudents;

            const classCountBadge = document.querySelector(
                `.js-enrollment-count[data-class-id="${classId}"]`
            );

            if (classCountBadge) {
                classCountBadge.textContent = formatStudentCount(matchedStudents);
            }
        });

        const totalCountBadge = document.getElementById('myEnrollmentsMatchCount');
        if (totalCountBadge) {
            totalCountBadge.textContent = formatStudentCount(totalMatchedStudents);
        }
    }

    function initializeMyEnrollmentDataTables() {
        if (!window.jQuery || !$.fn.DataTable) {
            return;
        }

        $('#enrollmentModal table.js-my-enrollments-datatable').each(function() {
            if ($.fn.DataTable.isDataTable(this)) {
                return;
            }

            const dataTable = $(this).DataTable({
                pageLength: 10,
                lengthChange: false,
                searching: true,
                info: true,
                autoWidth: false,
                order: [
                    [2, 'desc']
                ],
                dom: 'rtip'
            });

            dataTable.on('draw', updateMyEnrollmentCountBadges);
            myEnrollmentDataTables.push(dataTable);
        });

        updateMyEnrollmentCountBadges();
    }

    function searchMyEnrollmentDataTables(query) {
        myEnrollmentDataTables.forEach((table) => {
            table.search(query).draw();
        });

        updateMyEnrollmentCountBadges();
    }

    enrollmentModal?.addEventListener('shown.bs.modal', function() {
        initializeMyEnrollmentDataTables();
        searchMyEnrollmentDataTables(enrollmentModalSearch?.value?.trim() || '');

        if (!window.jQuery || !$.fn.DataTable) {
            return;
        }

        $('#enrollmentModal table.js-my-enrollments-datatable').each(function() {
            if ($.fn.DataTable.isDataTable(this)) {
                $(this).DataTable().columns.adjust();
            }
        });
    });

    enrollmentModalSearch?.addEventListener('input', function() {
        searchMyEnrollmentDataTables(this.value);
    });

    document.querySelectorAll('#enrollmentAccordion .accordion-collapse').forEach((collapseElement) => {
        collapseElement.addEventListener('shown.bs.collapse', function() {
            if (!window.jQuery || !$.fn.DataTable) {
                return;
            }

            $(this).find('table.js-my-enrollments-datatable').each(function() {
                if ($.fn.DataTable.isDataTable(this)) {
                    $(this).DataTable().columns.adjust();
                }
            });
        });
    });

    // All returning students data for search
    const pageData = JSON.parse(
        document.getElementById('enrollment-page-data')?.textContent || '{}'
    );

    const allStudents = pageData.allStudents || [];
    const isEnrollmentReadOnly = !!pageData.isEnrollmentReadOnly;
    const allClasses = pageData.allClasses || [];
    const currentTeacherId = pageData.currentTeacherId ?? null;
    const guardianSearchUrl = pageData.guardianSearchUrl || '';
    const previousSchoolYearId = pageData.previousSchoolYearId ?? null;
    const oldWizardInput = pageData.oldWizardInput || {};
    const wizardErrorHints = pageData.wizardErrorHints || {};

    // DOM elements
    const wizardSteps = document.querySelectorAll('.wizard-step');
    const wizardPanels = document.querySelectorAll('.wizard-panel');
    const studentTypeCards = document.querySelectorAll('.student-type-card');
    const studentResultCards = document.querySelectorAll('.student-result-card');
    const classCards = document.querySelectorAll('.class-card');

    // Navigation buttons
    const step1Next = document.getElementById('step1Next');
    const step2Back = document.getElementById('step2Back');
    const step2Next = document.getElementById('step2Next');
    const step3Back = document.getElementById('step3Back');
    const step3Next = document.getElementById('step3Next');
    const step4Back = document.getElementById('step4Back');

    // Form inputs
    const studentTypeInput = document.getElementById('studentTypeInput');
    const studentIdInput = document.getElementById('studentIdInput');
    const classIdInput = document.getElementById('classIdInput');
    const enrollmentForm = document.getElementById('enrollmentForm');
    const useExistingGuardianToggle = document.getElementById('use_existing_guardian');
    const guardianIdInput = document.getElementById('guardian_id');
    const existingGuardianSearchContainer = document.getElementById('existingGuardianSearchContainer');
    const existingGuardianSearchInput = document.getElementById('existing_guardian_search');
    const existingGuardianDropdown = document.getElementById('existing_guardian_dropdown');
    const guardianSearchStatus = document.getElementById('guardianSearchStatus');
    const guardianFirstNameInput = document.getElementById('guardian_first_name');
    const guardianLastNameInput = document.getElementById('guardian_last_name');
    const guardianRelationshipInput = document.getElementById('guardian_relationship');
    const guardianEmailInput = document.getElementById('guardian_email');
    const guardianPhoneInput = document.getElementById('guardian_phone');
    const guardianDetailsInputs = [
        guardianFirstNameInput,
        guardianLastNameInput,
        guardianRelationshipInput,
        guardianPhoneInput,
    ];
    const guardiansById = new Map();
    let guardianSearchDebounceTimer = null;

    // Initialize feather icons
    if (typeof feather !== 'undefined') {
        feather.replace();
    }

    if (isEnrollmentReadOnly) {
        document.querySelectorAll('#enrollmentWizardCard button').forEach((button) => {
            button.disabled = true;
            button.classList.add('disabled');
        });
    }

    // Helper function to enable/disable required fields in new student form
    function toggleNewStudentFormRequired(enable) {
        const newStudentForm = document.getElementById('newStudentForm');
        if (!newStudentForm) return;

        const requiredFields = newStudentForm.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            if (enable) {
                field.disabled = false;
                field.removeAttribute('data-was-required');
            } else {
                field.disabled = true;
                field.setAttribute('data-was-required', 'true');
            }
        });
    }

    function setGuardianSearchStatus(message, variant = 'muted') {
        if (!guardianSearchStatus) {
            return;
        }

        guardianSearchStatus.classList.remove('d-none', 'text-success', 'text-danger', 'text-muted');
        if (variant === 'success') {
            guardianSearchStatus.classList.add('text-success');
        } else if (variant === 'error') {
            guardianSearchStatus.classList.add('text-danger');
        } else {
            guardianSearchStatus.classList.add('text-muted');
        }
        guardianSearchStatus.textContent = message;
    }

    function clearGuardianSearchStatus() {
        if (!guardianSearchStatus) {
            return;
        }

        guardianSearchStatus.classList.add('d-none');
        guardianSearchStatus.textContent = '';
    }

    function setGuardianDetailsDisabled(disabled) {
        guardianDetailsInputs.forEach((input) => {
            if (input) {
                input.disabled = disabled;
            }
        });
    }

    function clearGuardianDetails() {
        if (guardianFirstNameInput) guardianFirstNameInput.value = '';
        if (guardianLastNameInput) guardianLastNameInput.value = '';
        if (guardianRelationshipInput) guardianRelationshipInput.value = '';
        if (guardianPhoneInput) guardianPhoneInput.value = '';
    }

    function resetGuardianSelection() {
        if (guardianIdInput) {
            guardianIdInput.value = '';
        }
        if (guardianEmailInput) {
            guardianEmailInput.value = '';
        }
        clearGuardianDetails();
        setGuardianDetailsDisabled(true);
    }

    function renderGuardianDropdown(guardians) {
        if (!existingGuardianDropdown) {
            return;
        }

        guardiansById.clear();
        existingGuardianDropdown.innerHTML = '';

        if (!guardians || guardians.length === 0) {
            existingGuardianDropdown.innerHTML =
                '<div class="dropdown-item text-muted">No guardians found</div>';
            existingGuardianDropdown.classList.add('show');

            return;
        }

        guardians.forEach((guardian) => {
            guardiansById.set(String(guardian.id), guardian);
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'dropdown-item';
            item.textContent = `${guardian.full_name} - ${guardian.email}`;
            item.dataset.id = String(guardian.id);
            item.addEventListener('click', () => {
                existingGuardianSearchInput.value = guardian.full_name || guardian.email || '';
                fillGuardianDetailsFromSelection(guardian);
                existingGuardianDropdown.classList.remove('show');
            });
            existingGuardianDropdown.appendChild(item);
        });

        existingGuardianDropdown.classList.add('show');
    }

    function fillGuardianDetailsFromSelection(guardian) {
        if (!guardian) {
            return;
        }

        if (guardianIdInput) guardianIdInput.value = guardian.id || '';
        if (guardianFirstNameInput) guardianFirstNameInput.value = guardian.first_name || '';
        if (guardianLastNameInput) guardianLastNameInput.value = guardian.last_name || '';
        if (guardianRelationshipInput) guardianRelationshipInput.value = guardian.relationship || '';
        if (guardianPhoneInput) guardianPhoneInput.value = guardian.phone || '';
        if (guardianEmailInput) guardianEmailInput.value = guardian.email || '';

        setGuardianDetailsDisabled(false);

        const connectedStudent = guardian.connected_student;
        if (connectedStudent) {
            const fullName = `${connectedStudent.first_name || ''} ${connectedStudent.last_name || ''}`.trim();
            setGuardianSearchStatus(
                `Guardian selected. Connected to student ${fullName}. Existing credentials will be used.`,
                'success'
            );
        } else {
            setGuardianSearchStatus('Guardian selected. Existing credentials will be used.', 'success');
        }
    }

    async function fetchGuardiansForDropdown() {
        if (!useExistingGuardianToggle?.checked) {
            return;
        }

        const searchText = existingGuardianSearchInput?.value?.trim() || '';
        if (searchText.length < 2) {
            if (existingGuardianDropdown) {
                existingGuardianDropdown.classList.remove('show');
                existingGuardianDropdown.innerHTML = '';
            }
            guardiansById.clear();
            resetGuardianSelection();
            setGuardianSearchStatus('Type at least 2 characters to search.', 'muted');

            return;
        }

        try {
            const response = await fetch(`${guardianSearchUrl}?q=${encodeURIComponent(searchText)}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json();
            const guardians = Array.isArray(payload.guardians) ? payload.guardians : [];

            resetGuardianSelection();
            renderGuardianDropdown(guardians);

            if (guardians.length === 0) {
                setGuardianSearchStatus('Guardian does not exist.', 'error');
            } else {
                setGuardianSearchStatus('Select a guardian from the dropdown.', 'muted');
            }
        } catch (error) {
            resetGuardianSelection();
            if (existingGuardianDropdown) {
                existingGuardianDropdown.classList.remove('show');
                existingGuardianDropdown.innerHTML = '';
            }
            setGuardianSearchStatus('Unable to search guardians right now. Please try again.', 'error');
        }
    }

    function applyExistingGuardianMode() {
        const isExistingMode = !!useExistingGuardianToggle?.checked;
        if (isExistingMode) {
            if (existingGuardianSearchContainer) {
                existingGuardianSearchContainer.classList.remove('d-none');
            }
            if (guardianEmailInput) {
                guardianEmailInput.disabled = true;
            }
            if (guardianIdInput?.value) {
                setGuardianDetailsDisabled(false);
                setGuardianSearchStatus('Existing guardian selected. Existing credentials will be used.', 'muted');
            } else {
                resetGuardianSelection();
                setGuardianSearchStatus('Search and select an existing guardian.', 'muted');
            }
        } else {
            if (existingGuardianSearchContainer) {
                existingGuardianSearchContainer.classList.add('d-none');
            }
            if (existingGuardianSearchInput) {
                existingGuardianSearchInput.value = '';
            }
            if (existingGuardianDropdown) {
                existingGuardianDropdown.classList.remove('show');
                existingGuardianDropdown.innerHTML = '';
            }
            guardiansById.clear();
            if (guardianIdInput) {
                guardianIdInput.value = '';
            }
            if (guardianEmailInput) {
                guardianEmailInput.disabled = false;
            }
            setGuardianDetailsDisabled(false);
            clearGuardianSearchStatus();
        }
    }

    if (useExistingGuardianToggle) {
        useExistingGuardianToggle.addEventListener('change', function() {
            applyExistingGuardianMode();
        });
    }

    if (existingGuardianSearchInput) {
        existingGuardianSearchInput.addEventListener('input', function() {
            if (!useExistingGuardianToggle?.checked) {
                return;
            }

            if (guardianSearchDebounceTimer) {
                clearTimeout(guardianSearchDebounceTimer);
            }

            guardianSearchDebounceTimer = setTimeout(fetchGuardiansForDropdown, 250);
        });
        existingGuardianSearchInput.addEventListener('focus', function() {
            if (!useExistingGuardianToggle?.checked) {
                return;
            }

            if ((this.value || '').trim().length >= 2) {
                fetchGuardiansForDropdown();
            }
        });
    }

    document.addEventListener('click', function(e) {
        if (!existingGuardianSearchInput || !existingGuardianDropdown) {
            return;
        }

        if (!existingGuardianSearchInput.contains(e.target) && !existingGuardianDropdown.contains(e.target)) {
            existingGuardianDropdown.classList.remove('show');
        }
    });

    applyExistingGuardianMode();

    // Step navigation functions
    function goToStep(step) {
        state.currentStep = step;

        // Update stepper
        wizardSteps.forEach((ws, index) => {
            ws.classList.remove('active', 'completed');
            if (index + 1 < step) ws.classList.add('completed');
            if (index + 1 === step) ws.classList.add('active');
        });

        // Update panels
        wizardPanels.forEach(panel => {
            panel.classList.remove('active');
            if (parseInt(panel.dataset.panel) === step) {
                panel.classList.add('active');
            }
        });

        // Re-initialize feather icons for new panel
        if (typeof feather !== 'undefined') {
            feather.replace();
        }

        // Special handling for step 1 - sync selection state with student cards
        if (step === 1) {
            // Re-render student results to reflect current selection state
            filterAndRenderStudents();
        }

        // Special handling for step 2 (Profile Student)
        if (step === 2) {
            const newStudentForm = document.getElementById('newStudentForm');
            const returningSummary = document.getElementById('returningStudentSummary');
            const existingProfileSelection = document.getElementById('existingProfileSelection');

            // Hide all sections first
            if (newStudentForm) newStudentForm.style.display = 'none';
            if (returningSummary) returningSummary.style.display = 'none';
            if (existingProfileSelection) existingProfileSelection.style.display = 'none';

            if (state.studentType === 'returning') {
                // Returning students were selected in step 1 - show summary
                returningSummary.style.display = 'block';
                updateReturningSummary();
                toggleNewStudentFormRequired(false);
                // Enable step2Next since students are already selected
                step2Next.disabled = false;
            } else if (state.studentType === 'enroll') {
                // Existing profile - load students here in step 2
                existingProfileSelection.style.display = 'block';
                filterAndRenderExistingProfiles();
                toggleNewStudentFormRequired(false);
                // Disable step2Next until students are selected
                step2Next.disabled = state.selectedStudentIds.length === 0;
            } else {
                // New student - show form
                newStudentForm.style.display = 'block';
                toggleNewStudentFormRequired(true);
                applyExistingGuardianMode();
                step2Next.disabled = false;
            }
        }

        // Special handling for step 3 (Enroll to Class) - filter by next grade level for returning students
        if (step === 3) {
            updateGradeLevelFilterForReturning();
        }

        // Update form action for returning/enroll students and toggle required fields
        if (state.studentType === 'returning' || state.studentType === 'enroll') {
            enrollmentForm.action = pageData.storePastStudentUrl;
            // Ensure new student form fields are disabled for returning/enroll students
            toggleNewStudentFormRequired(false);
        } else {
            enrollmentForm.action = pageData.storeUrl;
        }

        // Step 4: Update summary
        if (step === 4) {
            updateFinalSummary();
            updateEnrollmentStatusOptions();
        }
    }

    function updateReturningSummary() {
        const listContainer = document.getElementById('selectedStudentsList');
        const countEl = document.getElementById('returningStudentCount');
        const promotingToEl = document.getElementById('promotingToGrade');

        if (state.selectedStudentsData.length > 0) {
            countEl.textContent = state.selectedStudentsData.length;

            // Get next grade level from first student (all should be same if filtered)
            const nextGrade = state.selectedStudentsData[0]?.next_grade_level_name || 'Next Grade';
            promotingToEl.textContent = nextGrade;

            // Render all selected students
            let html = '';
            state.selectedStudentsData.forEach((s, index) => {
                html += `
                        <div class="card mb-2">
                            <div class="card-body py-2 px-3">
                                <div class="d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold">${s.first_name} ${s.last_name}</div>
                                        <div class="small text-muted">
                                            LRN: ${s.lrn || 'N/A'} • From: ${s.last_grade} → ${s.next_grade_level_name || 'N/A'}
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-student-btn" data-student-id="${s.id}" title="Remove">
                                        ×
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
            });

            listContainer.innerHTML = html;

            // Add remove handlers
            listContainer.querySelectorAll('.remove-student-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const studentId = parseInt(this.dataset.studentId);
                    state.selectedStudentIds = state.selectedStudentIds.filter(id => id !==
                        studentId);
                    state.selectedStudentsData = state.selectedStudentsData.filter(s => s
                        .id !== studentId);
                    studentIdInput.value = state.selectedStudentIds.join(',');

                    if (state.selectedStudentIds.length === 0) {
                        // Go back to step 1 if no students left
                        goToStep(1);
                    } else {
                        state.selectedStudentId = state.selectedStudentIds[0];
                        state.selectedStudentData = state.selectedStudentsData[0];
                        updateReturningSummary();
                    }
                    updateSelectedCounter();
                });
            });

            if (typeof feather !== 'undefined') {
                feather.replace();
            }
        }
    }

    // Carousel state for multi-student review
    const carouselState = {
        currentIndex: 0,
        confirmedStudents: new Set(),
    };

    function updateFinalSummary() {
        const isMultiStudent = (state.studentType === 'returning' || state.studentType === 'enroll') &&
            state.selectedStudentsData.length > 1;

        // Show/hide appropriate review sections
        document.getElementById('singleStudentReview').style.display = isMultiStudent ? 'none' : 'block';
        document.getElementById('multiStudentReview').style.display = isMultiStudent ? 'block' : 'none';

        if (isMultiStudent) {
            // Multi-student carousel
            initializeCarousel();
        } else {
            // Single student review
            if ((state.studentType === 'returning' || state.studentType === 'enroll') && state
                .selectedStudentData) {
                const s = state.selectedStudentData;
                const guardian = s.guardian || {};

                // Show edit mode toggle and editable fields for returning students
                document.getElementById('singleEditModeToggle').style.display = 'flex';
                document.getElementById('staticStudentInfo').style.display = 'none';
                document.getElementById('editableStudentInfo').style.display = 'block';
                document.getElementById('staticGuardianInfo').style.display = 'none';
                document.getElementById('editableGuardianInfo').style.display = 'block';

                // Populate editable student fields
                document.getElementById('editFirstName').value = s.first_name || '';
                document.getElementById('editLastName').value = s.last_name || '';
                document.getElementById('editLrn').value = s.lrn || '';
                document.getElementById('editGender').value = s.gender || 'male';
                document.getElementById('editBirthdate').value = s.birthdate || '';
                document.getElementById('editAddress').value = s.address || '';

                // Populate editable guardian fields
                document.getElementById('editGuardianFirstName').value = guardian.first_name || '';
                document.getElementById('editGuardianLastName').value = guardian.last_name || '';
                document.getElementById('editGuardianRelationship').value = guardian.relationship || '';
                document.getElementById('editGuardianEmail').value = guardian.email || '';
                document.getElementById('editGuardianPhone').value = guardian.phone || '';

                // Show guardian card with editable view
                document.getElementById('guardianSummaryCard').style.display = 'block';
                document.getElementById('guardianEmailNote').textContent =
                    'Guardian information will be retained.';

                // Show and populate class history
                const classHistoryCard = document.getElementById('classHistoryCard');
                const historyBody = document.getElementById('singleClassHistoryBody');

                if (s.enrollment_history && s.enrollment_history.length > 0) {
                    classHistoryCard.style.display = 'block';
                    let historyHtml = '';
                    s.enrollment_history.forEach(record => {
                        const att = record.attendance || {};
                        historyHtml += `
                                <tr>
                                    <td><strong>${record.school_year || 'N/A'}</strong></td>
                                    <td>${record.grade_level || 'N/A'}</td>
                                    <td>${record.section || 'N/A'}</td>
                                    <td>
                                        <div class="attendance-stats">
                                            <span class="attendance-stat present" title="Present">P: ${att.present || 0}</span>
                                            <span class="attendance-stat absent" title="Absent">A: ${att.absent || 0}</span>
                                            <span class="attendance-stat late" title="Late">L: ${att.late || 0}</span>
                                            <span class="attendance-stat total-issues" title="Late + Absent">L+A: ${att.total_late_absent || 0}</span>
                                        </div>
                                    </td>
                                </tr>
                            `;
                    });
                    historyBody.innerHTML = historyHtml;
                } else {
                    classHistoryCard.style.display = 'none';
                }

                // Setup single edit mode toggle listener
                const editSwitch = document.getElementById('singleEditModeSwitch');
                editSwitch.checked = false;
                editSwitch.onchange = function() {
                    const fields = document.querySelectorAll('.single-edit-field');
                    fields.forEach(field => {
                        field.disabled = !this.checked;
                    });
                };

                // Ensure the student_id hidden input is set for single returning student
                studentIdInput.value = state.selectedStudentIds.join(',');
            } else {
                // New student - show editable view for review
                document.getElementById('singleEditModeToggle').style.display = 'flex';
                document.getElementById('staticStudentInfo').style.display = 'none';
                document.getElementById('editableStudentInfo').style.display = 'block';
                document.getElementById('staticGuardianInfo').style.display = 'none';
                document.getElementById('editableGuardianInfo').style.display = 'block';
                document.getElementById('classHistoryCard').style.display = 'none';

                // Populate editable fields from step 2 form values
                document.getElementById('editFirstName').value = document.getElementById('first_name')
                .value;
                document.getElementById('editLastName').value = document.getElementById('last_name').value;
                document.getElementById('editLrn').value = document.getElementById('lrn').value;
                document.getElementById('editGender').value = document.getElementById('gender').value;
                document.getElementById('editBirthdate').value = document.getElementById('birthdate').value;
                document.getElementById('editAddress').value = document.getElementById('address').value;

                // Populate guardian fields from step 2
                document.getElementById('editGuardianFirstName').value = document.getElementById(
                    'guardian_first_name').value;
                document.getElementById('editGuardianLastName').value = document.getElementById(
                    'guardian_last_name').value;
                document.getElementById('editGuardianRelationship').value = document.getElementById(
                    'guardian_relationship').value;
                document.getElementById('editGuardianEmail').value = document.getElementById(
                    'guardian_email').value;
                document.getElementById('editGuardianPhone').value = document.getElementById(
                    'guardian_phone').value;

                // Guardian info
                document.getElementById('guardianSummaryCard').style.display = 'block';
                const usingExistingGuardian = !!useExistingGuardianToggle?.checked && !!guardianIdInput?.value;
                document.getElementById('guardianEmailNote').textContent = usingExistingGuardian ?
                    'Existing guardian credentials will be used.' :
                    'An email with login credentials will be sent to the guardian.';
                document.getElementById('editGuardianEmail').readOnly = usingExistingGuardian;

                // Setup single edit mode toggle listener
                const editSwitch = document.getElementById('singleEditModeSwitch');
                editSwitch.checked = false;
                editSwitch.onchange = function() {
                    const fields = document.querySelectorAll('.single-edit-field');
                    fields.forEach(field => {
                        field.disabled = !this.checked;
                    });
                    if (usingExistingGuardian) {
                        document.getElementById('editGuardianEmail').readOnly = true;
                    }
                };
            }

            // Class info for single student
            if (state.selectedClassData) {
                const c = state.selectedClassData;
                document.getElementById('summaryGradeLevel').textContent = c.grade_level;
                document.getElementById('summarySectionName').textContent = c.section_name;
                document.getElementById('summaryCapacity').textContent = c.enrolled + '/' + c.capacity;

                // Ensure class_id hidden input is set
                classIdInput.value = state.selectedClassId;
            }
        }

        // Re-initialize feather icons
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }

    function initializeCarousel() {
        const container = document.getElementById('carouselSlidesContainer');
        const progressContainer = document.getElementById('carouselProgress');
        const students = state.selectedStudentsData;

        // Reset carousel state
        carouselState.currentIndex = 0;
        carouselState.confirmedStudents = new Set();

        // Update total count
        document.getElementById('totalStudentsCount').textContent = students.length;

        // Update class info
        if (state.selectedClassData) {
            const c = state.selectedClassData;
            document.getElementById('carouselGradeLevel').textContent = c.grade_level;
            document.getElementById('carouselSectionName').textContent = c.section_name;
            document.getElementById('carouselCapacity').textContent =
                `${c.enrolled + students.length}/${c.capacity}`;
            document.getElementById('bulkClassName').textContent = `${c.grade_level} - ${c.section_name}`;
        }

        // Helper function to generate class history HTML
        function generateClassHistoryHtml(enrollmentHistory) {
            if (!enrollmentHistory || enrollmentHistory.length === 0) {
                return '<p class="text-muted small mb-0">No enrollment history available</p>';
            }

            let html = '<table class="class-history-table"><thead><tr>';
            html += '<th>School Year</th><th>Grade</th><th>Section</th><th>Attendance</th>';
            html += '</tr></thead><tbody>';

            enrollmentHistory.forEach(record => {
                const att = record.attendance || {};
                html += `<tr>
                        <td><strong>${record.school_year || 'N/A'}</strong></td>
                        <td>${record.grade_level || 'N/A'}</td>
                        <td>${record.section || 'N/A'}</td>
                        <td>
                            <div class="attendance-stats">
                                <span class="attendance-stat present" title="Present">P: ${att.present || 0}</span>
                                <span class="attendance-stat absent" title="Absent">A: ${att.absent || 0}</span>
                                <span class="attendance-stat late" title="Late">L: ${att.late || 0}</span>
                                <span class="attendance-stat total-issues" title="Late + Absent">L+A: ${att.total_late_absent || 0}</span>
                            </div>
                        </td>
                    </tr>`;
            });

            html += '</tbody></table>';
            return html;
        }

        // Build slides
        let slidesHtml = '';
        students.forEach((s, index) => {
            const guardian = s.guardian || {};

            slidesHtml += `
                    <div class="carousel-slide ${index === 0 ? 'active' : ''}" data-slide-index="${index}" data-student-id="${s.id}">
                        <div class="student-review-card">
                            <!-- Student Header -->
                            <div class="student-header">
                                <div class="flex-grow-1">
                                    <h5 class="mb-1">${s.first_name} ${s.last_name}</h5>
                                    <div class="text-muted">
                                        <span class="badge bg-secondary me-1">LRN: ${s.lrn || 'N/A'}</span>
                                        <span class="badge bg-info">${s.last_grade} → ${s.next_grade_level_name || 'N/A'}</span>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-light text-dark fs-6">#${index + 1}</span>
                                </div>
                            </div>

                            <!-- Edit Mode Toggle -->
                            <div class="edit-mode-toggle">
                                <div class="form-check form-switch">
                                    <input class="form-check-input edit-mode-switch" type="checkbox" id="editMode_${s.id}" data-student-id="${s.id}">
                                    <label class="form-check-label" for="editMode_${s.id}">
                                        Enable Editing
                                    </label>
                                </div>
                            </div>

                            <!-- Student Information Section -->
                            <div class="review-section">
                                <div class="review-section-header" data-toggle-section="student_${s.id}">
                                    <span>Student Information</span>
                                    <span class="toggle-indicator">▼</span>
                                </div>
                                <div class="review-section-body" id="section_student_${s.id}">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="editable-row">
                                                <span class="editable-label">First Name</span>
                                                <div class="editable-value">
                                                    <input type="text" class="review-editable-field"
                                                        name="students[${s.id}][first_name]"
                                                        value="${s.first_name}" disabled>
                                                </div>
                                            </div>
                                            <div class="editable-row">
                                                <span class="editable-label">Last Name</span>
                                                <div class="editable-value">
                                                    <input type="text" class="review-editable-field"
                                                        name="students[${s.id}][last_name]"
                                                        value="${s.last_name}" disabled>
                                                </div>
                                            </div>
                                            <div class="editable-row">
                                                <span class="editable-label">LRN</span>
                                                <div class="editable-value">
                                                    <input type="text" class="review-editable-field"
                                                        name="students[${s.id}][lrn]"
                                                        value="${s.lrn || ''}" disabled>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="editable-row">
                                                <span class="editable-label">Gender</span>
                                                <div class="editable-value">
                                                    <select class="review-editable-field"
                                                        name="students[${s.id}][gender]" disabled>
                                                        <option value="male" ${s.gender === 'male' ? 'selected' : ''}>Male</option>
                                                        <option value="female" ${s.gender === 'female' ? 'selected' : ''}>Female</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="editable-row">
                                                <span class="editable-label">Birthdate</span>
                                                <div class="editable-value">
                                                    <input type="date" class="review-editable-field"
                                                        name="students[${s.id}][birthdate]"
                                                        value="${s.birthdate || ''}" disabled>
                                                </div>
                                            </div>
                                            <div class="editable-row">
                                                <span class="editable-label">Address</span>
                                                <div class="editable-value">
                                                    <input type="text" class="review-editable-field"
                                                        name="students[${s.id}][address]"
                                                        value="${s.address || ''}" disabled>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Guardian Information Section -->
                            <div class="review-section">
                                <div class="review-section-header" data-toggle-section="guardian_${s.id}">
                                    <span>Guardian Information</span>
                                    <span class="toggle-indicator">▼</span>
                                </div>
                                <div class="review-section-body" id="section_guardian_${s.id}">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="editable-row">
                                                <span class="editable-label">First Name</span>
                                                <div class="editable-value">
                                                    <input type="text" class="review-editable-field"
                                                        name="students[${s.id}][guardian_first_name]"
                                                        value="${guardian.first_name || ''}" disabled>
                                                </div>
                                            </div>
                                            <div class="editable-row">
                                                <span class="editable-label">Last Name</span>
                                                <div class="editable-value">
                                                    <input type="text" class="review-editable-field"
                                                        name="students[${s.id}][guardian_last_name]"
                                                        value="${guardian.last_name || ''}" disabled>
                                                </div>
                                            </div>
                                            <div class="editable-row">
                                                <span class="editable-label">Relationship</span>
                                                <div class="editable-value">
                                                    <select class="review-editable-field"
                                                        name="students[${s.id}][guardian_relationship]" disabled>
                                                        <option value="">-- Select --</option>
                                                        <option value="parent" ${guardian.relationship === 'parent' ? 'selected' : ''}>Parent</option>
                                                        <option value="sibling" ${guardian.relationship === 'sibling' ? 'selected' : ''}>Sibling</option>
                                                        <option value="relative" ${guardian.relationship === 'relative' ? 'selected' : ''}>Relative</option>
                                                        <option value="guardian" ${guardian.relationship === 'guardian' ? 'selected' : ''}>Guardian</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="editable-row">
                                                <span class="editable-label">Email</span>
                                                <div class="editable-value">
                                                    <input type="email" class="review-editable-field"
                                                        name="students[${s.id}][guardian_email]"
                                                        value="${guardian.email || ''}" disabled>
                                                </div>
                                            </div>
                                            <div class="editable-row">
                                                <span class="editable-label">Phone</span>
                                                <div class="editable-value">
                                                    <input type="text" class="review-editable-field"
                                                        name="students[${s.id}][guardian_phone]"
                                                        value="${guardian.phone || ''}" disabled>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Class History Section -->
                            <div class="review-section">
                                <div class="review-section-header" data-toggle-section="history_${s.id}">
                                    <span>Class History & Attendance</span>
                                    <span class="toggle-indicator">▼</span>
                                </div>
                                <div class="review-section-body" id="section_history_${s.id}">
                                    ${generateClassHistoryHtml(s.enrollment_history)}
                                </div>
                            </div>

                            <!-- Confirm Button -->
                            <div class="text-center mt-3">
                                <button type="button" class="btn btn-outline-success confirm-student-btn" data-student-id="${s.id}" data-index="${index}">
                                    <span class="btn-text">Confirm This Student</span>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
        });
        container.innerHTML = slidesHtml;

        // Build progress dots
        let dotsHtml = '';
        students.forEach((s, index) => {
            dotsHtml +=
                `<div class="progress-dot ${index === 0 ? 'active' : ''}" data-dot-index="${index}"></div>`;
        });
        progressContainer.innerHTML = dotsHtml;

        // Setup event listeners
        setupCarouselEvents();
        setupEditModeListeners();
        setupSectionToggleListeners();
        updateCarouselUI();
        updateConfirmationProgress(); // Initialize the confirmation state

        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }

    function setupCarouselEvents() {
        // Carousel navigation - remove old listeners by cloning elements
        const prevBtn = document.getElementById('carouselPrev');
        const nextBtn = document.getElementById('carouselNext');

        if (prevBtn) {
            const newPrevBtn = prevBtn.cloneNode(true);
            prevBtn.parentNode.replaceChild(newPrevBtn, prevBtn);
            newPrevBtn.addEventListener('click', () => navigateCarousel(-1));
        }

        if (nextBtn) {
            const newNextBtn = nextBtn.cloneNode(true);
            nextBtn.parentNode.replaceChild(newNextBtn, nextBtn);
            newNextBtn.addEventListener('click', () => navigateCarousel(1));
        }

        // Progress dots (dynamically created, so no duplicate listener issue)
        document.querySelectorAll('#carouselProgress .progress-dot').forEach(dot => {
            dot.addEventListener('click', function() {
                const index = parseInt(this.dataset.dotIndex);
                goToSlide(index);
            });
        });

        // Confirm buttons (dynamically created, so no duplicate listener issue)
        document.querySelectorAll('.confirm-student-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const studentId = parseInt(this.dataset.studentId);
                const index = parseInt(this.dataset.index);
                toggleStudentConfirmation(studentId, index, this);
            });
        });
    }

    // Setup edit mode toggle listeners
    function setupEditModeListeners() {
        document.querySelectorAll('.edit-mode-switch').forEach(switchEl => {
            switchEl.addEventListener('change', function() {
                const studentId = this.dataset.studentId;
                const slide = this.closest('.carousel-slide');
                const fields = slide.querySelectorAll('.review-editable-field');

                if (this.checked) {
                    // Enable editing
                    fields.forEach(field => {
                        field.disabled = false;
                    });
                    // Mark student as having edits
                    if (!state.editedStudents) state.editedStudents = new Set();
                    state.editedStudents.add(parseInt(studentId));
                } else {
                    // Disable editing
                    fields.forEach(field => {
                        field.disabled = true;
                    });
                }
            });
        });
    }

    // Setup collapsible section toggle listeners
    function setupSectionToggleListeners() {
        document.querySelectorAll('.review-section-header[data-toggle-section]').forEach(header => {
            header.addEventListener('click', function() {
                const sectionId = this.dataset.toggleSection;
                const body = document.getElementById('section_' + sectionId);
                const indicator = this.querySelector('.toggle-indicator');

                if (body) {
                    body.classList.toggle('collapsed');
                    if (indicator) {
                        indicator.textContent = body.classList.contains('collapsed') ? '▶' :
                            '▼';
                    }
                }
            });
        });
    }

    // Collect edited student data for form submission
    function collectEditedStudentData() {
        const editedData = {};

        document.querySelectorAll('.carousel-slide').forEach(slide => {
            const studentId = slide.dataset.studentId;
            if (!studentId) return;

            const fields = slide.querySelectorAll('.review-editable-field:not(:disabled)');
            if (fields.length === 0) return; // No edits for this student

            editedData[studentId] = {};
            fields.forEach(field => {
                const name = field.name;
                // Extract field name from students[id][field_name]
                const match = name.match(/students\[\d+\]\[(\w+)\]/);
                if (match) {
                    editedData[studentId][match[1]] = field.value;
                }
            });
        });

        return editedData;
    }

    function navigateCarousel(direction) {
        const newIndex = carouselState.currentIndex + direction;
        if (newIndex >= 0 && newIndex < state.selectedStudentsData.length) {
            goToSlide(newIndex);
        }
    }

    function goToSlide(index) {
        carouselState.currentIndex = index;

        // Update slides
        document.querySelectorAll('.carousel-slide').forEach((slide, i) => {
            slide.classList.toggle('active', i === index);
        });

        // Update dots
        document.querySelectorAll('#carouselProgress .progress-dot').forEach((dot, i) => {
            dot.classList.toggle('active', i === index);
        });

        updateCarouselUI();
    }

    function toggleStudentConfirmation(studentId, index, btn) {
        console.log('toggleStudentConfirmation called:', {
            studentId,
            index,
            confirmedStudents: Array.from(carouselState.confirmedStudents)
        });

        if (carouselState.confirmedStudents.has(studentId)) {
            carouselState.confirmedStudents.delete(studentId);
            btn.classList.remove('confirmed');
            btn.querySelector('.btn-text').textContent = 'Confirm This Student';
            document.querySelectorAll('#carouselProgress .progress-dot')[index]?.classList.remove(
                'confirmed');
        } else {
            carouselState.confirmedStudents.add(studentId);
            btn.classList.add('confirmed');
            btn.querySelector('.btn-text').textContent = 'Confirmed ✓';
            document.querySelectorAll('#carouselProgress .progress-dot')[index]?.classList.add('confirmed');

            // Auto-advance to next unconfirmed student
            const nextUnconfirmed = findNextUnconfirmedIndex(index);
            if (nextUnconfirmed !== -1 && nextUnconfirmed !== index) {
                setTimeout(() => goToSlide(nextUnconfirmed), 300);
            }
        }

        updateConfirmationProgress();
        console.log('After toggle:', {
            confirmedStudents: Array.from(carouselState.confirmedStudents)
        });
    }

    function findNextUnconfirmedIndex(currentIndex) {
        const students = state.selectedStudentsData;
        // First try to find next unconfirmed after current
        for (let i = currentIndex + 1; i < students.length; i++) {
            if (!carouselState.confirmedStudents.has(students[i].id)) {
                return i;
            }
        }
        // Then try from beginning
        for (let i = 0; i < currentIndex; i++) {
            if (!carouselState.confirmedStudents.has(students[i].id)) {
                return i;
            }
        }
        return -1; // All confirmed
    }

    function updateCarouselUI() {
        const current = carouselState.currentIndex;
        const total = state.selectedStudentsData.length;

        document.getElementById('currentStudentIndex').textContent = current + 1;
        document.getElementById('carouselPrev').disabled = current === 0;
        document.getElementById('carouselNext').disabled = current === total - 1;
    }

    function updateConfirmationProgress() {
        const confirmed = carouselState.confirmedStudents.size;
        const total = state.selectedStudentsData.length;
        const percentage = (confirmed / total) * 100;

        document.getElementById('confirmedCountBadge').textContent = `${confirmed} / ${total}`;
        document.getElementById('confirmProgressBar').style.width = `${percentage}%`;

        const allConfirmedMsg = document.getElementById('allConfirmedMessage');
        const submitBtn = document.getElementById('submitEnrollment');
        const stickyContainer = document.getElementById('stickySubmitContainer');

        // Update all individual confirm buttons to show correct state
        document.querySelectorAll('.confirm-student-btn').forEach(btn => {
            const studentId = parseInt(btn.dataset.studentId);
            if (carouselState.confirmedStudents.has(studentId)) {
                btn.classList.add('confirmed');
                btn.querySelector('.btn-text').textContent = 'Confirmed ✓';
            } else {
                btn.classList.remove('confirmed');
                btn.querySelector('.btn-text').textContent = 'Confirm This Student';
            }
        });

        if (confirmed === total && total > 0) {
            allConfirmedMsg.classList.add('show');
            stickyContainer?.classList.add('all-confirmed');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i data-feather="check-circle" class="me-2"></i>Enroll All ' + total +
                ' Students';
        } else {
            allConfirmedMsg.classList.remove('show');
            stickyContainer?.classList.remove('all-confirmed');
            if (confirmed > 0) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = `Enroll ${confirmed} of ${total} Students`;
            } else {
                submitBtn.disabled = true;
                submitBtn.innerHTML = 'Confirm Students to Continue';
            }
        }

        // Update hidden input to only include confirmed students
        if (confirmed > 0) {
            const confirmedIds = Array.from(carouselState.confirmedStudents);
            studentIdInput.value = confirmedIds.join(',');
        } else {
            studentIdInput.value = '';
        }

        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }

    // Student type selection
    studentTypeCards.forEach(card => {
        card.addEventListener('click', function() {
            // Prevent selecting returning type if promotion is not open
            const qReenrollSection = document.getElementById('quickReenrollSection');
            const isPromOpen = qReenrollSection?.dataset.promotionOpen === 'true';
            if (this.dataset.type === 'returning' && !isPromOpen) {
                return;
            }

            studentTypeCards.forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
            state.studentType = this.dataset.type;
            state.selectedStudentId = null;
            state.selectedStudentData = null;
            state.selectedStudentIds = [];
            state.selectedStudentsData = [];
            studentTypeInput.value = state.studentType;
            studentIdInput.value = '';

            // For "returning" type, require student selection before enabling continue
            // For "new" and "enroll" types, enable continue immediately
            if (state.studentType === 'returning') {
                step1Next.disabled = true; // Will be enabled when a student is selected
            } else {
                step1Next.disabled = false;
            }

            // Deselect any student in all sections
            document.querySelectorAll('.student-result-card').forEach(c => c.classList
                .remove('selected'));
            updateSelectedCounter();
            updateExistingProfileCounter();

            // Show/hide Quick Re-enroll section based on student type
            // Only show for "returning" type, NOT for "enroll" (existing profile loads in step 2)
            // Also check if promotion is open
            const quickReenrollSectionDiv = document.getElementById('quickReenrollSection');
            const isPromotionOpenCheck = quickReenrollSectionDiv?.dataset.promotionOpen === 'true';
            if (quickReenrollSectionDiv) {
                if (state.studentType === 'returning' && isPromotionOpenCheck) {
                    quickReenrollSectionDiv.style.display = 'block';
                } else {
                    quickReenrollSectionDiv.style.display = 'none';
                }
            }
        });
    });

    // Returning student multi-select - use event delegation
    document.getElementById('quickStudentResults')?.addEventListener('click', function(e) {
        const card = e.target.closest('.student-result-card');
        if (!card) return;

        const studentId = parseInt(card.dataset.studentId);
        const studentData = allStudents.find(s => s.id === studentId);

        const gradeFilterVal = returningGradeFilter?.value || '';

        // If grade filter is empty (All Grade Levels), enforce single-selection behavior
        if (!gradeFilterVal) {
            if (card.classList.contains('selected')) {
                // If already selected, deselect it (resulting in zero selection)
                state.selectedStudentIds = [];
                state.selectedStudentsData = [];
                document.querySelectorAll('#quickStudentResults .student-result-card.selected')
                    .forEach(c => c.classList.remove('selected'));
                studentIdInput.value = '';
                state.selectedStudentId = null;
                state.selectedStudentData = null;
                step1Next.disabled = true;
                updateSelectedCounter();
                return;
            }

            // Deselect any other selected students and select only this one
            state.selectedStudentIds = [studentId];
            state.selectedStudentsData = [studentData];
            document.querySelectorAll('#quickStudentResults .student-result-card.selected').forEach(
                c => c.classList.remove('selected'));
            card.classList.add('selected');

            state.studentType = 'returning';
            studentTypeInput.value = 'returning';
            studentIdInput.value = state.selectedStudentIds.join(',');
            step1Next.disabled = false;

            // Single-selection compatibility
            state.selectedStudentId = state.selectedStudentIds[0];
            state.selectedStudentData = state.selectedStudentsData[0];

            // Select returning card visually
            document.querySelector('.student-type-card[data-type="returning"]')?.classList.add(
                'selected');
            studentTypeCards.forEach(c => {
                if (c.dataset.type === 'new') c.classList.remove('selected');
            });

            updateSelectedCounter();
            return;
        }

        // Multi-select behavior when a specific grade is chosen
        const index = state.selectedStudentIds.indexOf(studentId);
        if (index > -1) {
            // Deselect
            state.selectedStudentIds.splice(index, 1);
            state.selectedStudentsData = state.selectedStudentsData.filter(s => s.id !== studentId);
            card.classList.remove('selected');
        } else {
            // Select
            state.selectedStudentIds.push(studentId);
            state.selectedStudentsData.push(studentData);
            card.classList.add('selected');
        }

        // Update state
        if (state.selectedStudentIds.length > 0) {
            state.studentType = 'returning';
            studentTypeInput.value = 'returning';
            studentIdInput.value = state.selectedStudentIds.join(',');
            step1Next.disabled = false;

            // For single selection compatibility
            state.selectedStudentId = state.selectedStudentIds[0];
            state.selectedStudentData = state.selectedStudentsData[0];

            // Select returning card visually
            document.querySelector('.student-type-card[data-type="returning"]')?.classList.add(
                'selected');
            studentTypeCards.forEach(c => {
                if (c.dataset.type === 'new') c.classList.remove('selected');
            });
        } else {
            studentIdInput.value = '';
            state.selectedStudentId = null;
            state.selectedStudentData = null;
            // If no students selected and returning type is active, disable continue
            if (state.studentType === 'returning') {
                step1Next.disabled = true;
            } else if (!state.studentType) {
                step1Next.disabled = true;
            }
        }

        updateSelectedCounter();
    });

    // Update selected students counter
    function updateSelectedCounter() {
        const counter = document.getElementById('selectedStudentsCounter');
        const countEl = document.getElementById('selectedCount');
        if (counter && countEl) {
            if (state.selectedStudentIds.length > 0) {
                counter.style.display = 'flex';
                countEl.textContent = state.selectedStudentIds.length;
            } else {
                counter.style.display = 'none';
            }
        }
    }

    // Clear all selections
    document.getElementById('clearSelection')?.addEventListener('click', function() {
        state.selectedStudentIds = [];
        state.selectedStudentsData = [];
        state.selectedStudentId = null;
        state.selectedStudentData = null;
        studentIdInput.value = '';
        document.querySelectorAll('.student-result-card').forEach(c => {
            c.classList.remove('selected');
        });
        updateSelectedCounter();
    });

    // Select all visible students
    document.getElementById('selectAllStudents')?.addEventListener('click', function() {
        // Prevent multi-select across all grade levels: require a specific grade filter
        const gradeFilterVal = returningGradeFilter?.value || '';
        if (!gradeFilterVal) {
            alert('Please filter by a specific grade level to select multiple students.');
            return;
        }

        const visibleCards = document.querySelectorAll(
            '#quickStudentResults .student-result-card:not([style*="display: none"])');
        visibleCards.forEach(card => {
            const studentId = parseInt(card.dataset.studentId);
            if (!state.selectedStudentIds.includes(studentId)) {
                const studentData = allStudents.find(s => s.id === studentId);
                state.selectedStudentIds.push(studentId);
                state.selectedStudentsData.push(studentData);
                card.classList.add('selected');
                setCardChecked(card, true);
            }
        });

        if (state.selectedStudentIds.length > 0) {
            state.studentType = 'returning';
            studentTypeInput.value = 'returning';
            studentIdInput.value = state.selectedStudentIds.join(',');
            step1Next.disabled = false;
            state.selectedStudentId = state.selectedStudentIds[0];
            state.selectedStudentData = state.selectedStudentsData[0];
            document.querySelector('.student-type-card[data-type="returning"]')?.classList.add(
                'selected');
        }

        updateSelectedCounter();
    });

    // Quick search and grade filter functionality
    const quickSearch = document.getElementById('quickStudentSearch');
    const quickResults = document.getElementById('quickStudentResults');
    const returningGradeFilter = document.getElementById('returningGradeFilter');

    function filterAndRenderStudents() {
        const query = quickSearch?.value.toLowerCase().trim() || '';
        const gradeFilter = returningGradeFilter?.value || '';

        // Show only students who were enrolled in the previous school year (not pending)
        let filtered = allStudents.filter(s => {
            if (!s.enrollment_history || s.enrollment_history.length === 0) return false;
            // Check if student was enrolled in the previous school year
            const wasEnrolledLastYear = s.enrollment_history.some(
                h => h.school_year_id === previousSchoolYearId
            );
            return wasEnrolledLastYear;
        });

        // Filter by grade level
        if (gradeFilter) {
            filtered = filtered.filter(s => s.last_grade_level_id == gradeFilter);
        }

        // Filter by search query
        if (query.length > 0) {
            filtered = filtered.filter(s => {
                const fullName = (s.first_name + ' ' + s.last_name).toLowerCase();
                const lrn = (s.lrn || '').toLowerCase();
                const studentId = String(s.id);
                return fullName.includes(query) || lrn.includes(query) || studentId.includes(query);
            });
        }

        renderStudentResults(filtered, false);
    }

    if (quickSearch) {
        quickSearch.addEventListener('input', filterAndRenderStudents);
    }

    if (returningGradeFilter) {
        returningGradeFilter.addEventListener('change', filterAndRenderStudents);
    }

    // Initial render
    if (quickResults) {
        filterAndRenderStudents();
    }

    function renderStudentResults(students, showMore) {
        let html = '';
        students.forEach(s => {
            // Check if this student is in the multi-select array
            const selected = state.selectedStudentIds.includes(s.id) ? 'selected' : '';

            // Use last enrollment to show which school year they were last enrolled
            const lastEnrollment = s.enrollment_history && s.enrollment_history.length > 0 ? s
                .enrollment_history[0] : null;
            const statusBadge = lastEnrollment ?
                `<span class="badge bg-secondary ms-1">Enrolled S.Y. ${lastEnrollment.school_year}</span>` :
                '';

            const nextGrade = s.next_grade_level_name ? `→ ${s.next_grade_level_name}` : '';

            html += `
                    <div class="student-result-card ${selected}" data-student-id="${s.id}"
                        data-name="${s.first_name} ${s.last_name}" data-lrn="${s.lrn || ''}"
                        data-next-grade-level-id="${s.next_grade_level_id || ''}">
                        <div class="flex-grow-1">
                            <div class="fw-semibold">${s.first_name} ${s.last_name}${statusBadge}</div>
                            <div class="small text-muted">
                                LRN: ${s.lrn || 'N/A'} • Last Grade: ${s.last_grade} ${nextGrade}
                            </div>
                        </div>
                    </div>
                `;
        });

        if (showMore) {
            html += `<div class="text-center py-2 text-muted small">Type to search more students...</div>`;
        }

        if (students.length === 0) {
            html =
                `<div class="text-center py-3 text-muted">No students found matching your criteria</div>`;
        }

        quickResults.innerHTML = html;

        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }

    // =====================================
    // EXISTING PROFILE SELECTION (Step 2 for 'enroll' type)
    // =====================================
    const existingProfileSearch = document.getElementById('existingProfileSearch');
    const existingProfileResults = document.getElementById('existingProfileResults');
    const existingProfileGradeFilter = document.getElementById('existingProfileGradeFilter');

    function filterAndRenderExistingProfiles() {
        const query = existingProfileSearch?.value.toLowerCase().trim() || '';
        const gradeFilter = existingProfileGradeFilter?.value || '';

        // For existing profile, show only students with 'pending' status in the ACTIVE school year
        let filtered = allStudents.filter(s => s.active_year_profile_status === 'pending');

        // Filter by grade level (use last_grade_level_id since we're not promoting)
        if (gradeFilter) {
            filtered = filtered.filter(s => s.last_grade_level_id == gradeFilter);
        }

        // Filter by search query
        if (query.length > 0) {
            filtered = filtered.filter(s => {
                const fullName = (s.first_name + ' ' + s.last_name).toLowerCase();
                const lrn = (s.lrn || '').toLowerCase();
                const studentId = String(s.id);
                return fullName.includes(query) || lrn.includes(query) || studentId.includes(query);
            });
        }

        renderExistingProfileResults(filtered);
    }

    function renderExistingProfileResults(students) {
        if (!existingProfileResults) return;

        let html = '';
        students.forEach(s => {
            // Check if this student is in the multi-select array
            const selected = state.selectedStudentIds.includes(s.id) ? 'selected' : '';
            // Show pending badge for pending students
            const statusBadge = `<span class="badge bg-secondary ms-1">Pending</span>`;

            html += `
                <div class="student-result-card ${selected}" data-student-id="${s.id}"
                    data-name="${s.first_name} ${s.last_name}" data-lrn="${s.lrn || ''}"
                    data-last-grade-level-id="${s.last_grade_level_id || ''}">
                    <div class="flex-grow-1">
                        <div class="fw-semibold">${s.first_name} ${s.last_name}${statusBadge}</div>
                        <div class="small text-muted">
                            LRN: ${s.lrn || 'N/A'} • Grade: ${s.last_grade}
                        </div>
                    </div>
                </div>
            `;
        });

        if (students.length === 0) {
            html =
                `<div class="text-center py-3 text-muted">No students found matching your criteria</div>`;
        }

        existingProfileResults.innerHTML = html;

        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }

    // Event listeners for existing profile selection
    if (existingProfileSearch) {
        existingProfileSearch.addEventListener('input', filterAndRenderExistingProfiles);
    }

    if (existingProfileGradeFilter) {
        existingProfileGradeFilter.addEventListener('change', filterAndRenderExistingProfiles);
    }

    // Existing profile click handler - use event delegation
    document.getElementById('existingProfileResults')?.addEventListener('click', function(e) {
        const card = e.target.closest('.student-result-card');
        if (!card) return;

        const studentId = parseInt(card.dataset.studentId);
        const studentData = allStudents.find(s => s.id === studentId);

        const gradeFilterVal = existingProfileGradeFilter?.value || '';

        // If grade filter is empty (All Grade Levels), enforce single-selection behavior
        if (!gradeFilterVal) {
            if (card.classList.contains('selected')) {
                // Deselect
                state.selectedStudentIds = [];
                state.selectedStudentsData = [];
                document.querySelectorAll('#existingProfileResults .student-result-card.selected')
                    .forEach(c => c.classList.remove('selected'));
                studentIdInput.value = '';
                state.selectedStudentId = null;
                state.selectedStudentData = null;
                step2Next.disabled = true;
                updateExistingProfileCounter();
                return;
            }

            // Single selection
            state.selectedStudentIds = [studentId];
            state.selectedStudentsData = [studentData];
            document.querySelectorAll('#existingProfileResults .student-result-card.selected')
                .forEach(c => c.classList.remove('selected'));
            card.classList.add('selected');
        } else {
            // Multi-select when grade is filtered
            const index = state.selectedStudentIds.indexOf(studentId);
            if (index > -1) {
                // Deselect
                state.selectedStudentIds.splice(index, 1);
                state.selectedStudentsData = state.selectedStudentsData.filter(s => s.id !==
                    studentId);
                card.classList.remove('selected');
            } else {
                // Select
                state.selectedStudentIds.push(studentId);
                state.selectedStudentsData.push(studentData);
                card.classList.add('selected');
            }
        }

        // Update state
        if (state.selectedStudentIds.length > 0) {
            studentIdInput.value = state.selectedStudentIds.join(',');
            step2Next.disabled = false;
            state.selectedStudentId = state.selectedStudentIds[0];
            state.selectedStudentData = state.selectedStudentsData[0];
        } else {
            studentIdInput.value = '';
            step2Next.disabled = true;
            state.selectedStudentId = null;
            state.selectedStudentData = null;
        }

        updateExistingProfileCounter();
    });

    // Update existing profile counter
    function updateExistingProfileCounter() {
        const counter = document.getElementById('existingProfileCounter');
        const countEl = document.getElementById('existingProfileCount');
        if (counter && countEl) {
            if (state.selectedStudentIds.length > 0) {
                counter.style.display = 'flex';
                countEl.textContent = state.selectedStudentIds.length;
            } else {
                counter.style.display = 'none';
            }
        }
    }

    // Clear existing profile selection
    document.getElementById('clearExistingProfileSelection')?.addEventListener('click', function() {
        state.selectedStudentIds = [];
        state.selectedStudentsData = [];
        state.selectedStudentId = null;
        state.selectedStudentData = null;
        studentIdInput.value = '';
        step2Next.disabled = true;
        document.querySelectorAll('#existingProfileResults .student-result-card').forEach(c => {
            c.classList.remove('selected');
        });
        updateExistingProfileCounter();
    });

    // Select all existing profiles
    document.getElementById('selectAllExistingProfiles')?.addEventListener('click', function() {
        const gradeFilterVal = existingProfileGradeFilter?.value || '';
        if (!gradeFilterVal) {
            alert('Please filter by a specific grade level to select multiple students.');
            return;
        }

        const visibleCards = document.querySelectorAll(
            '#existingProfileResults .student-result-card:not([style*="display: none"])');
        visibleCards.forEach(card => {
            const studentId = parseInt(card.dataset.studentId);
            if (!state.selectedStudentIds.includes(studentId)) {
                const studentData = allStudents.find(s => s.id === studentId);
                state.selectedStudentIds.push(studentId);
                state.selectedStudentsData.push(studentData);
                card.classList.add('selected');
            }
        });

        if (state.selectedStudentIds.length > 0) {
            studentIdInput.value = state.selectedStudentIds.join(',');
            step2Next.disabled = false;
            state.selectedStudentId = state.selectedStudentIds[0];
            state.selectedStudentData = state.selectedStudentsData[0];
        }

        updateExistingProfileCounter();
    });

    // Class selection
    classCards.forEach(card => {
        card.addEventListener('click', function() {
            if (this.dataset.full === '1') return;

            classCards.forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');

            state.selectedClassId = parseInt(this.dataset.classId);
            state.selectedClassData = allClasses.find(c => c.id === state.selectedClassId);
            classIdInput.value = state.selectedClassId;
            step3Next.disabled = false;
        });
    });

    // Class filtering
    const gradeLevelFilter = document.getElementById('gradeLevelFilter');
    const classSearch = document.getElementById('classSearch');
    const nextGradeLevelNotice = document.getElementById('nextGradeLevelNotice');
    const nextGradeLevelText = document.getElementById('nextGradeLevelText');

    function filterClasses() {
        const gradeFilter = gradeLevelFilter?.value || '';
        const searchFilter = classSearch?.value.toLowerCase().trim() || '';

        // For returning/enroll students, enforce grade level filter based on selected students
        let enforceGradeLevel = null;
        if ((state.studentType === 'returning' || state.studentType === 'enroll') && state
            .selectedStudentsData.length > 0) {
            // For 'enroll' type (pending students), use current grade level (no promotion)
            // For 'returning' type, use next grade level (promotion)
            if (state.studentType === 'enroll') {
                const lastGradeLevelIds = [...new Set(state.selectedStudentsData.map(s => s
                        .last_grade_level_id)
                    .filter(Boolean))];
                if (lastGradeLevelIds.length === 1) {
                    enforceGradeLevel = lastGradeLevelIds[0].toString();
                }
            } else {
                const nextGradeLevelIds = [...new Set(state.selectedStudentsData.map(s => s
                        .next_grade_level_id)
                    .filter(Boolean))];
                if (nextGradeLevelIds.length === 1) {
                    enforceGradeLevel = nextGradeLevelIds[0].toString();
                }
            }
        }

        classCards.forEach(card => {
            let gradeMatch;
            if (enforceGradeLevel) {
                // For returning/enroll students, only show next grade level
                gradeMatch = card.dataset.gradeLevel === enforceGradeLevel;
            } else {
                gradeMatch = !gradeFilter || card.dataset.gradeLevel === gradeFilter;
            }
            const searchMatch = !searchFilter || card.dataset.sectionName.includes(searchFilter);
            card.style.display = (gradeMatch && searchMatch) ? 'block' : 'none';
        });
    }

    function updateGradeLevelFilterForReturning() {
        if ((state.studentType === 'returning' || state.studentType === 'enroll') && state
            .selectedStudentsData.length > 0) {

            // For 'enroll' type (pending students), use current grade level (no promotion)
            if (state.studentType === 'enroll') {
                const lastGradeLevelIds = [...new Set(state.selectedStudentsData.map(s => s
                        .last_grade_level_id)
                    .filter(Boolean))];

                if (lastGradeLevelIds.length === 1) {
                    const currentGradeName = state.selectedStudentsData[0].last_grade;
                    nextGradeLevelText.textContent =
                        `${state.selectedStudentsData.length} pending student(s) will be enrolled in ${currentGradeName}. Only ${currentGradeName} sections are shown.`;
                    nextGradeLevelNotice.style.display = 'flex';
                    gradeLevelFilter.value = lastGradeLevelIds[0];
                    gradeLevelFilter.disabled = true;
                } else if (lastGradeLevelIds.length > 1) {
                    nextGradeLevelText.innerHTML =
                        `<strong>Warning:</strong> Selected students are from different grade levels. Please go back and select students from the same grade level.`;
                    nextGradeLevelNotice.classList.remove('alert-info');
                    nextGradeLevelNotice.classList.add('alert-warning');
                    nextGradeLevelNotice.style.display = 'flex';
                    gradeLevelFilter.value = '';
                    gradeLevelFilter.disabled = false;
                } else {
                    nextGradeLevelNotice.style.display = 'none';
                    gradeLevelFilter.value = '';
                    gradeLevelFilter.disabled = false;
                }
            } else {
                // For 'returning' type, use next grade level (promotion)
                const nextGradeLevelIds = [...new Set(state.selectedStudentsData.map(s => s
                        .next_grade_level_id)
                    .filter(Boolean))];

                if (nextGradeLevelIds.length === 1) {
                    const nextGradeName = state.selectedStudentsData[0].next_grade_level_name;
                    nextGradeLevelText.textContent =
                        `${state.selectedStudentsData.length} student(s) will be promoted to ${nextGradeName}. Only ${nextGradeName} sections are shown.`;
                    nextGradeLevelNotice.style.display = 'flex';
                    gradeLevelFilter.value = nextGradeLevelIds[0];
                    gradeLevelFilter.disabled = true;
                } else if (nextGradeLevelIds.length > 1) {
                    nextGradeLevelText.innerHTML =
                        `<strong>Warning:</strong> Selected students are from different grade levels and will be promoted to different grades. Please go back and select students from the same grade level.`;
                    nextGradeLevelNotice.classList.remove('alert-info');
                    nextGradeLevelNotice.classList.add('alert-warning');
                    nextGradeLevelNotice.style.display = 'flex';
                    gradeLevelFilter.value = '';
                    gradeLevelFilter.disabled = false;
                } else {
                    nextGradeLevelNotice.style.display = 'none';
                    gradeLevelFilter.value = '';
                    gradeLevelFilter.disabled = false;
                }
            }
        } else {
            // Allow all grade levels for new students
            nextGradeLevelNotice.style.display = 'none';
            nextGradeLevelNotice.classList.remove('alert-warning');
            nextGradeLevelNotice.classList.add('alert-info');
            gradeLevelFilter.value = '';
            gradeLevelFilter.disabled = false;
        }
        filterClasses();
    }

    gradeLevelFilter?.addEventListener('change', filterClasses);
    classSearch?.addEventListener('input', filterClasses);

    // Navigation handlers
    step1Next?.addEventListener('click', () => goToStep(2));
    step2Back?.addEventListener('click', () => goToStep(1));
    step2Next?.addEventListener('click', () => {
        // Validate new student form (Step 2 = Profile Student)
        if (state.studentType === 'new') {
            const form = document.getElementById('newStudentForm');
            const requiredFields = form.querySelectorAll('[required]');
            let valid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    valid = false;
                } else {
                    field.classList.remove('is-invalid');
                }
            });

            if (!valid) {
                alert('Please fill in all required fields');
                return;
            }
        }

        // Validate student selection for 'enroll' type
        if (state.studentType === 'enroll' && state.selectedStudentIds.length === 0) {
            alert('Please select at least one student to enroll');
            return;
        }

        goToStep(3);
    });
    step3Back?.addEventListener('click', () => goToStep(2));
    step3Next?.addEventListener('click', () => {
        // Validate class selection (Step 3 = Enroll to Class)
        if (!state.selectedClassId) {
            alert('Please select a class to enroll the student');
            return;
        }
        goToStep(4);
    });
    step4Back?.addEventListener('click', () => goToStep(3));

    // Enrollment status radio button handlers
    const enrollmentStatusInput = document.getElementById('enrollmentStatusInput');
    const enrollmentStatusRadios = document.querySelectorAll('.enrollment-status-radio');
    const newStudentStatusOptions = document.getElementById('newStudentStatusOptions');
    const returningStudentStatusOptions = document.getElementById('returningStudentStatusOptions');
    const droppedStudentInfo = document.getElementById('droppedStudentInfo');

    enrollmentStatusRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            enrollmentStatusInput.value = this.value;
        });
    });

    // Function to update enrollment status options based on student type
    function updateEnrollmentStatusOptions() {
        if (state.studentType === 'new') {
            newStudentStatusOptions.style.display = 'block';
            returningStudentStatusOptions.style.display = 'none';
            // Default to 'enrolled' for new students
            document.getElementById('statusEnrolled').checked = true;
            enrollmentStatusInput.value = 'enrolled';
        } else if (state.studentType === 'returning' || state.studentType === 'enroll') {
            newStudentStatusOptions.style.display = 'none';
            returningStudentStatusOptions.style.display = 'block';
            // Check if selected student(s) were previously dropped
            const hasDroppedStudent = state.selectedStudentsData.some(s => s.status === 'dropped');
            if (hasDroppedStudent && droppedStudentInfo) {
                droppedStudentInfo.style.display = 'block';
            } else if (droppedStudentInfo) {
                droppedStudentInfo.style.display = 'none';
            }
            // Default to 'enrolled' for returning students
            document.getElementById('statusReturning').checked = true;
            enrollmentStatusInput.value = 'enrolled';
        }

        // Re-initialize feather icons
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }

    function restoreWizardFromOldInput() {
        const oldStudentType = (oldWizardInput.student_type || '').trim();
        const oldStudentIds = String(oldWizardInput.student_id || '')
            .split(',')
            .map((value) => parseInt(value, 10))
            .filter((value) => !Number.isNaN(value));
        const oldClassId = parseInt(oldWizardInput.class_id || '', 10);
        const oldEnrollmentStatus = (oldWizardInput.enrollment_status || '').trim();
        const hasWizardState = oldStudentType || oldStudentIds.length > 0 || !Number.isNaN(oldClassId);

        if (!hasWizardState && !wizardErrorHints.hasAnyErrors) {
            return;
        }

        if (oldStudentType) {
            const typeCard = document.querySelector(`.student-type-card[data-type="${oldStudentType}"]`);
            if (typeCard) {
                typeCard.click();
            }
        } else if (wizardErrorHints.hasProfileErrors) {
            const newStudentTypeCard = document.querySelector('.student-type-card[data-type="new"]');
            if (newStudentTypeCard) {
                newStudentTypeCard.click();
            }
        }

        if (oldStudentIds.length > 0) {
            const oldSelectedStudents = allStudents.filter((student) => oldStudentIds.includes(student.id));
            state.selectedStudentIds = oldStudentIds;
            state.selectedStudentsData = oldSelectedStudents;
            state.selectedStudentId = oldStudentIds[0] ?? null;
            state.selectedStudentData = oldSelectedStudents[0] ?? null;
            studentIdInput.value = oldStudentIds.join(',');
            step1Next.disabled = false;
            step2Next.disabled = false;
            updateSelectedCounter();
            updateExistingProfileCounter();
            filterAndRenderStudents();
            filterAndRenderExistingProfiles();
        }

        if (!Number.isNaN(oldClassId)) {
            const oldClassData = allClasses.find((schoolClass) => schoolClass.id === oldClassId);
            if (oldClassData) {
                state.selectedClassId = oldClassId;
                state.selectedClassData = oldClassData;
                classIdInput.value = String(oldClassId);
                const selectedClassCard = document.querySelector(
                    `.class-card[data-class-id="${oldClassId}"]`);
                if (selectedClassCard && selectedClassCard.dataset.full !== '1') {
                    classCards.forEach((card) => card.classList.remove('selected'));
                    selectedClassCard.classList.add('selected');
                    step3Next.disabled = false;
                }
            }
        }

        let targetStep = 1;
        if (wizardErrorHints.hasProfileErrors) {
            targetStep = 2;
        } else if (wizardErrorHints.hasClassError) {
            targetStep = 3;
        } else if (wizardErrorHints.hasStudentSelectionError) {
            targetStep = state.studentType === 'enroll' ? 2 : 1;
        } else if (state.studentType === 'new') {
            targetStep = state.selectedClassId ? 4 : 2;
        } else if ((state.studentType === 'returning' || state.studentType === 'enroll') && state
            .selectedStudentIds.length > 0) {
            targetStep = state.selectedClassId ? 4 : 3;
        } else if (state.studentType) {
            targetStep = 2;
        }

        goToStep(targetStep);
        highlightProfileValidationErrors();

        if (oldEnrollmentStatus) {
            enrollmentStatusInput.value = oldEnrollmentStatus;
            const statusRadio = document.querySelector(
                `.enrollment-status-radio[value="${oldEnrollmentStatus}"]`);
            if (statusRadio) {
                statusRadio.checked = true;
            }
        }
    }

    function highlightProfileValidationErrors() {
        if (!wizardErrorHints.hasProfileErrors || !Array.isArray(wizardErrorHints
            .profileFieldsWithErrors)) {
            return;
        }

        wizardErrorHints.profileFieldsWithErrors.forEach((fieldName) => {
            const field = document.querySelector(`#newStudentForm [name="${fieldName}"]`);
            if (field) {
                field.classList.add('is-invalid');
            }
        });
    }

    // Form submission
    enrollmentForm?.addEventListener('submit', function(e) {
        const submitBtn = document.getElementById('submitEnrollment');
        const studentUpdatesInput = document.getElementById('studentUpdatesInput');

        // Debug logging
        console.log('Form submission:', {
            studentType: state.studentType,
            studentIdInput: studentIdInput.value,
            classIdInput: classIdInput.value,
            formAction: enrollmentForm.action,
            selectedStudentsData: state.selectedStudentsData,
            selectedStudentIds: state.selectedStudentIds
        });

        // Validate that required hidden inputs are set
        // For returning/enroll students, we need a student_id
        // For new students, the student is created during enrollment (no student_id required)
        if ((state.studentType === 'returning' || state.studentType === 'enroll') && !studentIdInput
            .value) {
            e.preventDefault();
            alert('Error: No student selected. Please go back and select a student.');
            return;
        }

        if (!classIdInput.value) {
            e.preventDefault();
            alert('Error: No class selected. Please go back and select a class.');
            return;
        }

        if (state.studentType === 'new' && useExistingGuardianToggle?.checked && !guardianIdInput?.value) {
            e.preventDefault();
            setGuardianSearchStatus('Search and select an existing guardian first.', 'error');
            alert('Please search and select an existing guardian from the dropdown first.');
            return;
        }

        // Collect edited student data for returning/enroll students
        if (state.studentType === 'returning' || state.studentType === 'enroll') {
            const editedData = {};

            // For multi-student carousel
            if (state.selectedStudentsData.length > 1) {
                document.querySelectorAll('.carousel-slide').forEach(slide => {
                    const studentId = slide.dataset.studentId;
                    if (!studentId) return;

                    const editSwitch = slide.querySelector('.edit-mode-switch');
                    if (editSwitch && editSwitch.checked) {
                        editedData[studentId] = {};
                        const fields = slide.querySelectorAll('.review-editable-field');
                        fields.forEach(field => {
                            const name = field.name;
                            const match = name.match(/students\[\d+\]\[(\w+)\]/);
                            if (match) {
                                editedData[studentId][match[1]] = field.value;
                            }
                        });
                    }
                });
            } else {
                // For single returning student
                const editSwitch = document.getElementById('singleEditModeSwitch');
                if (editSwitch && editSwitch.checked && state.selectedStudentId) {
                    editedData[state.selectedStudentId] = {};
                    document.querySelectorAll('.single-edit-field').forEach(field => {
                        const name = field.name;
                        const match = name.match(/single_student\[(\w+)\]/);
                        if (match) {
                            editedData[state.selectedStudentId][match[1]] = field.value;
                        }
                    });
                }
            }

            // Set the student updates hidden input
            if (Object.keys(editedData).length > 0) {
                studentUpdatesInput.value = JSON.stringify(editedData);
                console.log('Student updates:', editedData);
            }
        }

        // For multi-student enrollment, check if any students are confirmed
        if ((state.studentType === 'returning' || state.studentType === 'enroll') && state
            .selectedStudentsData.length > 1) {
            if (carouselState.confirmedStudents.size === 0) {
                e.preventDefault();
                alert('Please confirm at least one student before submitting.');
                return;
            }

            // Update the student_id input with only confirmed students
            const confirmedIds = Array.from(carouselState.confirmedStudents);
            studentIdInput.value = confirmedIds.join(',');

            // Show confirmation dialog
            const confirmMsg =
                `You are about to enroll ${confirmedIds.length} student(s) to ${state.selectedClassData.grade_level} - ${state.selectedClassData.section_name}. Continue?`;
            if (!confirm(confirmMsg)) {
                e.preventDefault();
                return;
            }
        }

        // For new students, sync editable field values back to step 2 form fields
        if (state.studentType === 'new') {
            const editSwitch = document.getElementById('singleEditModeSwitch');
            if (editSwitch && editSwitch.checked) {
                const newStudentFieldMap = {
                    'editFirstName': 'first_name',
                    'editLastName': 'last_name',
                    'editLrn': 'lrn',
                    'editGender': 'gender',
                    'editBirthdate': 'birthdate',
                    'editAddress': 'address',
                    'editGuardianFirstName': 'guardian_first_name',
                    'editGuardianLastName': 'guardian_last_name',
                    'editGuardianRelationship': 'guardian_relationship',
                    'editGuardianEmail': 'guardian_email',
                    'editGuardianPhone': 'guardian_phone',
                };
                Object.entries(newStudentFieldMap).forEach(([editId, formId]) => {
                    const editField = document.getElementById(editId);
                    const formField = document.getElementById(formId);
                    if (editField && formField) {
                        formField.value = editField.value;
                    }
                });
            }
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="loading-spinner me-2"></span>Processing...';
    });

    restoreWizardFromOldInput();

    // Handle collapsible toggle
    document.querySelectorAll('.collapsible-header').forEach(header => {
        const targetId = header.dataset.bsTarget;
        const target = document.querySelector(targetId);
        if (target) {
            target.addEventListener('show.bs.collapse', () => header.classList.remove('collapsed'));
            target.addEventListener('hide.bs.collapse', () => header.classList.add('collapsed'));
        }
    });
});
