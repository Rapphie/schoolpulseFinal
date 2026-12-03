// Admin schedules page: FullCalendar week view (only when a teacher is
// selected) plus the grade/section filter helpers.
//
// Page state is rendered by the Blade view as a JSON blob
// (#admin-schedules-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('admin-schedules-page-data')?.textContent || '{}');

if (pageData.hasCalendar) {
    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');
        var loader = document.getElementById('calendar-loader');

        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'timeGridWeek',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
            },
            events: pageData.events,
            businessHours: {
                daysOfWeek: [1, 2, 3, 4, 5],
                startTime: '07:00',
                endTime: '18:00',
            },
            weekends: false,
            height: 'auto',
            contentHeight: 800,
            eventOverlap: false,
            slotEventOverlap: false,
            navLinks: true,
            editable: false,
            selectable: true,
            dayMaxEvents: true,
            allDaySlot: false,
            slotMinTime: '07:00:00',
            slotMaxTime: '19:00:00',
            eventClick: function(info) {
                info.jsEvent.preventDefault();
                if (info.event.url) {
                    window.open(info.event.url, "_self");
                }
            },
            eventContent: function(arg) {
                let eventEl = document.createElement('div');
                let html = `<div class="p-1 overflow-hidden">
                                <div class="fw-bold small">${arg.timeText}</div>`;

                if (arg.event.extendedProps.subject) {
                    html +=
                        `<div class="fw-semibold text-truncate d-block small">${arg.event.extendedProps.subject}</div>`;
                }
                if (arg.event.extendedProps.section) {
                    html +=
                        `<div class="small text-truncate d-block">${arg.event.extendedProps.section}</div>`;
                }
                if (arg.event.extendedProps.room) {
                    html +=
                        `<div class="small text-truncate bg-light rounded px-1 mt-1 text-dark d-block">${arg.event.extendedProps.room}</div>`;
                }
                html += `</div>`;
                eventEl.innerHTML = html;
                eventEl.style.overflow = 'hidden';
                eventEl.style.whiteSpace = 'normal';

                return {
                    domNodes: [eventEl]
                };
            },
            loading: function(isLoading) {
                if (isLoading) {
                    loader.style.display = 'block';
                    calendarEl.style.visibility = 'hidden';
                } else {
                    loader.style.display = 'none';
                    calendarEl.style.visibility = 'visible';
                }
            }
        });

        calendar.render();
    });
}

function filterSectionsByGradeLevel() {
    var gradeLevelId = document.getElementById('filterGradeLevel').value;
    var sectionSelect = document.getElementById('filterSection');
    var options = sectionSelect.querySelectorAll('option[data-grade-level-id]');

    sectionSelect.value = '';
    sectionSelect.disabled = !gradeLevelId;

    options.forEach(function(option) {
        if (!gradeLevelId || option.getAttribute('data-grade-level-id') === gradeLevelId) {
            option.style.display = '';
        } else {
            option.style.display = 'none';
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    var gradeLevelId = document.getElementById('filterGradeLevel').value;
    if (gradeLevelId) {
        var sectionSelect = document.getElementById('filterSection');
        var options = sectionSelect.querySelectorAll('option[data-grade-level-id]');
        options.forEach(function(option) {
            if (option.getAttribute('data-grade-level-id') !== gradeLevelId) {
                option.style.display = 'none';
            }
        });
    }

    const teachersList = pageData.teachersList;
    const teacherInput = document.getElementById('filterTeacherSearch');
    const teacherHidden = document.getElementById('filterTeacherId');
    const teacherMenu = document.getElementById('teacherFilterDropdown');

    if (!teacherInput || !teacherHidden || !teacherMenu) return;

    const allTeachersOption = {
        id: '',
        name: 'All Teachers'
    };

    const renderTeacherDropdown = (teachers) => {
        teacherMenu.innerHTML = '';
        if (teachers.length === 0) {
            teacherMenu.innerHTML = '<div class="dropdown-item text-muted">No teachers found</div>';
            return;
        }
        teachers.forEach(teacher => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'dropdown-item';
            item.textContent = teacher.name;
            item.dataset.id = teacher.id;
            item.addEventListener('click', () => {
                teacherInput.value = teacher.id ? teacher.name : '';
                teacherHidden.value = teacher.id;
                teacherMenu.classList.remove('show');
                document.getElementById('scheduleFilterForm').submit();
            });
            teacherMenu.appendChild(item);
        });
    };

    teacherInput.addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        let filtered = teachersList.filter(t => t.name.toLowerCase().includes(query));
        filtered = [allTeachersOption, ...filtered];
        renderTeacherDropdown(filtered);
        teacherMenu.classList.add('show');

        // Client-side filtering of teacher cards
        const cardsGrid = document.getElementById('teacherCardsGrid');
        const noResults = document.getElementById('noTeacherResults');
        if (cardsGrid && noResults) {
            const cards = cardsGrid.querySelectorAll('.teacher-card-col');
            let visibleCount = 0;
            cards.forEach(card => {
                const teacherName = card.querySelector('.teacher-card')?.dataset
                    .teacherName || '';
                if (!query || teacherName.includes(query)) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });
            noResults.classList.toggle('d-none', visibleCount > 0);
        }
    });

    teacherInput.addEventListener('focus', function() {
        const query = this.value.toLowerCase().trim();
        let filtered = query ?
            teachersList.filter(t => t.name.toLowerCase().includes(query)) :
            teachersList;
        filtered = [allTeachersOption, ...filtered];
        renderTeacherDropdown(filtered);
        teacherMenu.classList.add('show');
    });

    document.addEventListener('click', function(e) {
        if (!teacherInput.contains(e.target) && !teacherMenu.contains(e.target)) {
            teacherMenu.classList.remove('show');
        }
    });
});
