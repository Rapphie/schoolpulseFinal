// Teacher schedules: FullCalendar month/week/day view.
//
// Page state is rendered by the Blade view as a JSON blob
// (#teacher-schedules-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('teacher-schedules-page-data')?.textContent || '{}');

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
            daysOfWeek: [1, 2, 3, 4, 5], // Monday - Friday
            startTime: '07:00',
            endTime: '18:00',
        },
        // Exclude weekends (Saturday and Sunday)
        weekends: false,
        // Increase the height of the calendar
        height: 'auto',
        contentHeight: 800,
        // Improve handling of overlapping events
        eventOverlap: false,
        slotEventOverlap: false,
        navLinks: false,
        editable: false,
        selectable: true,
        dayMaxEvents: true, // allow "more" link when too many events
        eventClick: function(info) {
            if (info.event.url) {
                window.location.href = info.event.url;
            }
        },
        allDaySlot: false, // Don't show the all-day slot
        slotMinTime: '07:00:00', // Start the calendar at 7am
        slotMaxTime: '19:00:00', // End the calendar at 7pm
        eventContent: function(arg) {
            let eventEl = document.createElement('div');
            let html = `<div class="p-1 overflow-hidden">
                            <div class="fw-bold">${arg.timeText}</div>`;

            if (arg.event.extendedProps.subject) {
                html +=
                    `<div class="fw-semibold text-truncate d-block">${arg.event.extendedProps.subject}</div>`;
            }
            if (arg.event.extendedProps.section) {
                html +=
                    `<div class="small text-truncate d-block">${arg.event.extendedProps.section}</div>`;
            }
            if (arg.event.extendedProps.teacher) {
                html +=
                    `<div class="small fst-italic text-truncate d-block">${arg.event.extendedProps.teacher}</div>`;
            }
            if (arg.event.extendedProps.room) {
                html +=
                    `<div class="small text-truncate bg-light rounded px-1 mt-1 text-dark d-block">${arg.event.extendedProps.room}</div>`;
            }
            html += `</div>`;
            eventEl.innerHTML = html;

            // Add custom styling for better visibility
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
