// Manage-section page: enrolled students table, schedule modals, day toggles,
// adviser assignment, and the student edit form.
//
// Page state is rendered by the Blade view as a JSON blob
// (#section-manage-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('section-manage-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', function() {
    // Initialize Enrolled Students DataTable
    if (typeof jQuery !== 'undefined' && $.fn.DataTable) {
        $('#enrolledStudentsTable').DataTable({
            columnDefs: [
                { orderable: false, targets: 4 }
            ],
            order: [[1, 'asc']],
            responsive: true,
            destroy: true
        });

        // Initialize Class Schedule DataTable
        if ($('#classScheduleTable').length) {
            $('#classScheduleTable').DataTable({
                columnDefs: [
                    { orderable: false, targets: 'no-sort' }
                ],
                order: [[2, 'asc']],
                responsive: true,
                destroy: true,
                paging: false,
                searching: false
            });
        }
    }

    // Initialize Section History DataTable
    const sectionHistory = pageData.sectionHistory;
    const table = $('#sectionHistoryTable').DataTable({
        data: sectionHistory,
        columns: [{
                data: 'school_year',
                title: 'School Year'
            },
            {
                data: 'adviser',
                title: 'Adviser'
            },
            {
                data: 'enrolled',
                title: 'Enrolled'
            },
            {
                data: 'capacity',
                title: 'Capacity'
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function(data, type, row) {
                    if (!row.class_id) return '';
                    const url =
                        `${pageData.sectionManageBaseUrl}?class_id=${row.class_id}`;
                    return `<a href="${url}" class="btn btn-sm btn-outline-primary" title="View">View</a>`;
                }
            }
        ],
        order: [
            [0, 'desc']
        ],
        responsive: true,
        destroy: true,
        drawCallback: function(settings) {
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
        }
    });

    $('#sectionHistoryModal').on('shown.bs.modal', function() {
        table.columns.adjust().draw();
    });
});

    (() => {
        const wireDayToggleButtons = () => {
            document.querySelectorAll('[data-day-toggle]').forEach((btn) => {
                if (btn.dataset.dayToggleBound === 'true') {
                    return;
                }

                btn.dataset.dayToggleBound = 'true';
                const showLabel = btn.dataset.showLabel || btn.textContent.trim() || 'Change days';
                const hideLabel = btn.dataset.hideLabel || 'Hide days';
                btn.dataset.showLabel = showLabel;
                btn.dataset.hideLabel = hideLabel;

                btn.addEventListener('click', () => {
                    const selector = btn.getAttribute('data-day-toggle');
                    if (!selector) {
                        return;
                    }

                    const target = document.querySelector(selector);
                    if (!target) {
                        return;
                    }

                    const isHidden = target.classList.toggle('d-none');
                    const expanded = !isHidden;
                    btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                    btn.textContent = expanded ? hideLabel : showLabel;
                });
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', wireDayToggleButtons);
        } else {
            wireDayToggleButtons();
        }

        document.addEventListener('shown.bs.modal', wireDayToggleButtons);
    })();

(function() {
    const modalEl = document.getElementById('addScheduleModal');
    if (!modalEl) return;

    const shouldReopenAddScheduleModal = pageData.shouldReopenAddScheduleModal;
    const oldSubjectId = pageData.oldSubjectId;

    const select = document.getElementById('subject_select');
    const hidden = document.getElementById('subject_id_input');

    if (select && hidden) {
        select.addEventListener('change', function() {
            hidden.value = this.value || '';
        });

        if (oldSubjectId) {
            select.value = oldSubjectId;
            hidden.value = oldSubjectId;
        }
    }

    modalEl.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const subjectId = button?.getAttribute('data-subject-id');
        const subjectName = button?.getAttribute('data-subject-name');

        const title = modalEl.querySelector('.modal-title');

        if (subjectId) {
            if (hidden) {
                hidden.value = subjectId;
            }
            if (select) {
                select.value = subjectId;
                select.setAttribute('disabled', 'disabled');
            }
            if (title && subjectName) {
                title.textContent = `Add Schedule Entry — ${subjectName}`;
            }
        } else {
            if (select) {
                select.removeAttribute('disabled');
                select.value = hidden?.value || '';
            }
        }
    });

    modalEl.addEventListener('hidden.bs.modal', function() {
        const title = modalEl.querySelector('.modal-title');

        if (select) {
            select.removeAttribute('disabled');
            select.value = '';
        }
        if (hidden) hidden.value = '';
        if (title) title.textContent = 'Add Schedule Entry';
    });

    if (shouldReopenAddScheduleModal && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const instance = bootstrap.Modal.getOrCreateInstance(modalEl);
        instance.show();
    }
})();

(function() {
    const isLowerGradeSection = pageData.isLowerGradeSection;
    const oldStartTime = pageData.oldStartTime;
    const oldEndTime = pageData.oldEndTime;

    function normalizeTimeValue(value) {
        if (!value || typeof value !== 'string') {
            return '';
        }

        const trimmed = value.trim();
        const match = trimmed.match(/^(\d{2}:\d{2})/);

        return match ? match[1] : '';
    }

    function populateTimeDropdowns(startId, endId) {
        const startTimeSelect = document.getElementById(startId);
        const endTimeSelect = document.getElementById(endId);
        if (!startTimeSelect || !endTimeSelect) return;

        startTimeSelect.innerHTML = '<option value="">-- Select --</option>';
        endTimeSelect.innerHTML = '<option value="">-- Select --</option>';

        const currentTime = new Date();
        currentTime.setHours(7, 0, 0, 0);

        const lastTime = new Date();
        if (isLowerGradeSection) {
            lastTime.setHours(15, 30, 0, 0);
        } else {
            lastTime.setHours(16, 0, 0, 0);
        }

        while (currentTime <= lastTime) {
            const hours = currentTime.getHours();
            const minutes = currentTime.getMinutes();
            const period = hours >= 12 ? 'PM' : 'AM';
            const displayHours = hours % 12 === 0 ? 12 : hours % 12;
            const displayMinutes = minutes < 10 ? `0${minutes}` : `${minutes}`;
            const label = `${displayHours}:${displayMinutes} ${period}`;
            const value = `${hours.toString().padStart(2, '0')}:${displayMinutes}`;

            startTimeSelect.add(new Option(label, value));
            endTimeSelect.add(new Option(label, value));

            currentTime.setMinutes(minutes + 15);
        }

        if (startId === 'start_time' && oldStartTime) {
            startTimeSelect.value = normalizeTimeValue(oldStartTime);
        }

        if (endId === 'end_time' && oldEndTime) {
            endTimeSelect.value = normalizeTimeValue(oldEndTime);
        }
    }

    populateTimeDropdowns('start_time', 'end_time');
    populateTimeDropdowns('edit_start_time', 'edit_end_time');

    const editModalEl = document.getElementById('editScheduleModal');
    if (!editModalEl) return;

    editModalEl.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const updateUrl = button?.getAttribute('data-update-url');
        const teacherId = button?.getAttribute('data-teacher-id');
        const days = button?.getAttribute('data-days');
        const startTime = button?.getAttribute('data-start-time');
        const endTime = button?.getAttribute('data-end-time');
        const room = button?.getAttribute('data-room');
        const subjectId = button?.getAttribute('data-subject-id');
        const subjectName = button?.getAttribute('data-subject-name');
        const classId = button?.getAttribute('data-class-id');
        const isLowerGrade = button?.getAttribute('data-is-lower-grade') === 'true';

        const form = document.getElementById('editScheduleForm');
        const teacherSelect = document.getElementById('edit_teacher_id');
        const subjectInput = document.getElementById('edit_subject_id');
        const classInput = document.getElementById('edit_class_id');
        const subjectDisplay = document.getElementById('edit_subject_display');
        const startInput = document.getElementById('edit_start_time');
        const endInput = document.getElementById('edit_end_time');

        if (form && updateUrl) {
            form.setAttribute('action', updateUrl);
        }

        if (teacherSelect) {
            teacherSelect.value = teacherId || '';
            if (isLowerGrade) {
                teacherSelect.setAttribute('disabled', 'disabled');
                let hiddenTeacher = form.querySelector('input[name="teacher_id"][type="hidden"]');
                if (!hiddenTeacher) {
                    hiddenTeacher = document.createElement('input');
                    hiddenTeacher.type = 'hidden';
                    hiddenTeacher.name = 'teacher_id';
                    hiddenTeacher.id = 'edit_teacher_id_hidden';
                    form.appendChild(hiddenTeacher);
                }
                hiddenTeacher.value = teacherId || '';
            } else {
                teacherSelect.removeAttribute('disabled');
                const hiddenTeacher = form.querySelector(
                    'input[name="teacher_id"][type="hidden"]');
                if (hiddenTeacher) hiddenTeacher.remove();
            }
        }

        const teacherNote = editModalEl.querySelector('#teacher-restriction-note');
        if (isLowerGrade) {
            if (!teacherNote) {
                const note = document.createElement('small');
                note.id = 'teacher-restriction-note';
                note.className = 'text-muted d-block';
                note.textContent =
                    'Teacher is locked to the class adviser for Grade 1-3.';
                teacherSelect.parentNode.appendChild(note);
            }
        } else {
            if (teacherNote) teacherNote.remove();
        }

        if (subjectInput) subjectInput.value = subjectId || '';
        if (classInput) classInput.value = classId || pageData.classId;
        if (subjectDisplay) subjectDisplay.value = subjectName || '';

        const dayArray = days ? days.split(',').map(d => d.trim().toLowerCase()) : [];
        document.querySelectorAll('.edit-day-checkbox').forEach((cb) => {
            cb.checked = dayArray.includes(cb.value.toLowerCase());
        });

        if (startInput) startInput.value = normalizeTimeValue(startTime);
        if (endInput) endInput.value = normalizeTimeValue(endTime);
    });

    editModalEl.addEventListener('hidden.bs.modal', function() {
        const form = document.getElementById('editScheduleForm');
        if (form) {
            form.removeAttribute('action');
        }
        const teacherSelect = document.getElementById('edit_teacher_id');
        if (teacherSelect) {
            teacherSelect.removeAttribute('disabled');
        }
        const hiddenTeacher = form?.querySelector('input[name="teacher_id"][type="hidden"]');
        if (hiddenTeacher) hiddenTeacher.remove();
        const teacherNote = document.querySelector('#teacher-restriction-note');
        if (teacherNote) teacherNote.remove();

        document.getElementById('edit_subject_id').value = '';
        document.getElementById('edit_class_id').value = pageData.classId;
        document.getElementById('edit_subject_display').value = '';
        document.getElementById('edit_teacher_id').value = '';
        document.getElementById('edit_start_time').value = '';
        document.getElementById('edit_end_time').value = '';
        document.querySelectorAll('.edit-day-checkbox').forEach(cb => cb.checked = false);
    });
})();

(function() {
    const teachersList = pageData.teachersList;

    const adviserInput = document.getElementById('adviser_search');
    const adviserHidden = document.getElementById('adviser_teacher_id');
    const adviserMenu = document.getElementById('adviserDropdown');

    if (!adviserInput || !adviserHidden || !adviserMenu) return;

    const renderDropdown = (teachers) => {
        adviserMenu.innerHTML = '';
        if (teachers.length === 0) {
            adviserMenu.innerHTML =
                '<div class="dropdown-item text-muted">No teachers found</div>';
            return;
        }
        teachers.forEach(teacher => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'dropdown-item';
            item.textContent = teacher.name;
            item.dataset.id = teacher.id;
            item.addEventListener('click', () => {
                adviserInput.value = teacher.name;
                adviserHidden.value = teacher.id;
                adviserMenu.classList.remove('show');
            });
            adviserMenu.appendChild(item);
        });
    };

    adviserInput.addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        const filtered = teachersList.filter(t => t.name.toLowerCase().includes(query));
        renderDropdown(filtered);
        adviserMenu.classList.add('show');
    });

    adviserInput.addEventListener('focus', function() {
        const query = this.value.toLowerCase().trim();
        const filtered = query ?
            teachersList.filter(t => t.name.toLowerCase().includes(query)) :
            teachersList;
        renderDropdown(filtered);
        adviserMenu.classList.add('show');
    });

    document.addEventListener('click', function(e) {
        if (!adviserInput.contains(e.target) && !adviserMenu.contains(e.target)) {
            adviserMenu.classList.remove('show');
        }
    });

    const assignAdviserModal = document.getElementById('assignAdviserModal');
    if (assignAdviserModal) {
        assignAdviserModal.addEventListener('show.bs.modal', function() {
            const currentTeacherId = pageData.currentTeacherId;
            const currentTeacher = teachersList.find(t => t.id == currentTeacherId);
            if (currentTeacher) {
                adviserInput.value = currentTeacher.name;
                adviserHidden.value = currentTeacher.id;
            } else {
                adviserInput.value = '';
                adviserHidden.value = '';
            }
        });
    }
})();
