// Teacher class view: schedule modal, day toggles, section history table,
// enroll-student modal auto-open, and the enrolled-students table.
//
// Page state is rendered by the Blade view as a JSON blob
// (#classes-view-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('classes-view-page-data')?.textContent || '{}');

if (pageData.isAdviser) {
document.addEventListener('DOMContentLoaded', function() {
    const isLowerGradeSection = pageData.isLowerGradeSection;

    // â”€â”€ Time dropdown population (15-min intervals, 7 AM â€“ 5 PM) â”€â”€
    function populateTimeDropdowns(startId, endId) {
        const startSel = document.getElementById(startId);
        const endSel = document.getElementById(endId);
        if (!startSel || !endSel) return;
        startSel.innerHTML = '<option value="">-- Select --</option>';
        endSel.innerHTML = '<option value="">-- Select --</option>';
        let cur = new Date();
        cur.setHours(7, 0, 0, 0);
        const stop = new Date();
        if (isLowerGradeSection) {
            stop.setHours(15, 30, 0, 0);
        } else {
            stop.setHours(16, 0, 0, 0);
        }
        while (cur <= stop) {
            const h = cur.getHours(),
                m = cur.getMinutes();
            const ampm = h >= 12 ? 'PM' : 'AM';
            const dh = h % 12 === 0 ? 12 : h % 12;
            const dm = m < 10 ? '0' + m : m;
            const label = `${dh}:${dm} ${ampm}`;
            const val = `${h < 10 ? '0'+h : h}:${dm}`;
            startSel.add(new Option(label, val));
            endSel.add(new Option(label, val));
            cur.setMinutes(m + 15);
        }
    }
    populateTimeDropdowns('schedule_start_time', 'schedule_end_time');

    const scheduleModal = document.getElementById('manageScheduleModal');
    if (scheduleModal) {
        const form = document.getElementById('manageScheduleForm');
        const scheduleIdField = document.getElementById('schedule_id');
        const subjectIdField = document.getElementById('schedule_subject_id');
        const subjectNameField = document.getElementById('schedule_subject_name');
        const teacherSelect = document.getElementById('schedule_teacher_id');
        const roomInput = document.getElementById('schedule_room');
        const startInput = document.getElementById('schedule_start_time');
        const endInput = document.getElementById('schedule_end_time');
        const dayCheckboxes = scheduleModal.querySelectorAll('.schedule-day-checkbox');
        const modalTitle = document.getElementById('manageScheduleModalLabel');

        const defaultDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

        const setDefaultDays = () => {
            dayCheckboxes.forEach((checkbox) => {
                checkbox.checked = defaultDays.includes(checkbox.value);
            });
        };

        setDefaultDays();

        document.querySelectorAll('.edit-schedule-btn, .assign-schedule-btn').forEach((button) => {
            button.addEventListener('click', () => {
                const subjectId = button.getAttribute('data-subject-id') || '';
                const subjectName = button.getAttribute('data-subject-name') || '';
                const scheduleId = button.getAttribute('data-schedule-id') || '';
                const dayData = button.getAttribute('data-days') || '';
                const teacherId = button.getAttribute('data-teacher-id') || '';
                const startTime = button.getAttribute('data-start-time') || '';
                const endTime = button.getAttribute('data-end-time') || '';
                const room = button.getAttribute('data-room') || '';
                const isLowerGrade = button.getAttribute('data-is-lower-grade') === 'true';

                if (scheduleIdField) scheduleIdField.value = scheduleId;
                if (subjectIdField) subjectIdField.value = subjectId;
                if (subjectNameField) subjectNameField.value = subjectName;

                if (teacherSelect) {
                    const teacherOptionExists = Array.from(teacherSelect.options).some((
                        opt) => opt.value === teacherId);
                    teacherSelect.value = teacherOptionExists ? teacherId : '';

                    // For Grade 1, 2, 3: disable teacher selection
                    if (isLowerGrade) {
                        teacherSelect.setAttribute('disabled', 'disabled');
                        // Add hidden input to maintain teacher_id value
                        let hiddenTeacher = form.querySelector(
                            'input[name="teacher_id"][type="hidden"]');
                        if (!hiddenTeacher) {
                            hiddenTeacher = document.createElement('input');
                            hiddenTeacher.type = 'hidden';
                            hiddenTeacher.name = 'teacher_id';
                            hiddenTeacher.id = 'schedule_teacher_id_hidden';
                            form.appendChild(hiddenTeacher);
                        }
                        hiddenTeacher.value = teacherId || '';

                        // Add restriction note
                        let teacherNote = scheduleModal.querySelector(
                            '#teacher-restriction-note');
                        if (!teacherNote) {
                            teacherNote = document.createElement('small');
                            teacherNote.id = 'teacher-restriction-note';
                            teacherNote.className = 'text-muted d-block';
                            teacherNote.textContent =
                                'Teacher is locked to the class adviser for Grade 1-3.';
                            teacherSelect.parentNode.appendChild(teacherNote);
                        }
                    } else {
                        teacherSelect.removeAttribute('disabled');
                        const hiddenTeacher = form.querySelector(
                            'input[name="teacher_id"][type="hidden"]');
                        if (hiddenTeacher) hiddenTeacher.remove();
                        const teacherNote = scheduleModal.querySelector(
                            '#teacher-restriction-note');
                        if (teacherNote) teacherNote.remove();
                    }
                }

                if (roomInput) roomInput.value = room;
                if (startInput) startInput.value = startTime ? startTime.substring(0, 5) :
                    '';
                if (endInput) endInput.value = endTime ? endTime.substring(0, 5) : '';

                if (modalTitle) {
                    modalTitle.textContent = scheduleId ? 'Update Schedule' :
                        'Assign Schedule';
                }

                setDefaultDays();

                if (dayData) {
                    const days = dayData
                        .split(',')
                        .map((day) => day.trim().toLowerCase())
                        .filter((day) => day !== '');

                    dayCheckboxes.forEach((checkbox) => {
                        checkbox.checked = days.includes(checkbox.value);
                    });
                }
            });
        });

        scheduleModal.addEventListener('hidden.bs.modal', () => {
            if (form) {
                form.reset();
            }
            if (scheduleIdField) scheduleIdField.value = '';
            if (subjectIdField) subjectIdField.value = '';
            // Re-enable teacher select and clean up
            if (teacherSelect) {
                teacherSelect.removeAttribute('disabled');
            }
            const hiddenTeacher = form?.querySelector('input[name="teacher_id"][type="hidden"]');
            if (hiddenTeacher) hiddenTeacher.remove();
            const teacherNote = scheduleModal.querySelector('#teacher-restriction-note');
            if (teacherNote) teacherNote.remove();
            if (subjectNameField) subjectNameField.value = '';
            if (modalTitle) {
                modalTitle.textContent = 'Assign Schedule';
            }
            setDefaultDays();
        });
    }
});
}

(function() {
    const wireDayToggleButtons = () => {
        document.querySelectorAll('[data-day-toggle]').forEach((btn) => {
            if (btn.dataset.dayToggleBound === 'true') return;
            btn.dataset.dayToggleBound = 'true';

            const showLabel = btn.dataset.showLabel || btn.textContent.trim() || 'Change days';
            const hideLabel = btn.dataset.hideLabel || btn.dataset.hideLabel || 'Hide days';
            btn.dataset.showLabel = showLabel;
            btn.dataset.hideLabel = hideLabel;

            btn.addEventListener('click', () => {
                const selector = btn.getAttribute('data-day-toggle');
                if (!selector) return;
                const target = document.querySelector(selector);
                if (!target) return;

                const isHidden = target.classList.toggle('d-none');
                const expanded = !isHidden;
                btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                btn.textContent = expanded ? hideLabel : showLabel;
            });
        });
    };

    const setTeacherDefaultDays = () => {
        const defaultDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
        // Apply defaults to all day-selector blocks (teacher page and modals)
        document.querySelectorAll('.day-selector .schedule-day-checkbox').forEach((cb) => {
            try {
                cb.checked = defaultDays.includes(cb.value.toLowerCase());
            } catch (e) {
                // ignore
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            wireDayToggleButtons();
            setTeacherDefaultDays();
        });
    } else {
        wireDayToggleButtons();
        setTeacherDefaultDays();
    }
})();

if (pageData.isAdviser) {
document.addEventListener('DOMContentLoaded', function() {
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
                        `${pageData.classViewBaseUrl}?class_id=${row.class_id}`;
                    return `<a href="${url}" class="btn btn-sm btn-outline-primary">View</a>`;
                }
            }
        ],
        order: [
            [0, 'desc']
        ],
        responsive: true,
        destroy: true
    });

    $('#sectionHistoryModal').on('shown.bs.modal', function() {
        table.columns.adjust().draw();
    });
});
}

if (pageData.shouldOpenEnrollModal) {
document.addEventListener('DOMContentLoaded', function() {
    try {
        var modalEl = document.getElementById('enrollStudentModal');
        if (modalEl) {
            var modal = new bootstrap.Modal(modalEl);
            modal.show();
        }
    } catch (e) {
        console.warn('Could not show enroll modal automatically:', e);
    }
});
}

        document.addEventListener('DOMContentLoaded', function() {
if (typeof jQuery !== 'undefined' && $.fn.DataTable) {
    $('#teacherEnrolledStudentsTable').DataTable({
        columnDefs: [
            { orderable: false, targets: 4 },
            { className: 'text-start', targets: 1 }
        ],
        order: [[1, 'asc']],
        responsive: true,
        destroy: true
    });

    $('.schedule-table').each(function() {
        if (!$.fn.DataTable.isDataTable(this)) {
            $(this).DataTable({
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
    });
}
        });
