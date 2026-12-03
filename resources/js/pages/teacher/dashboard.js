const pageData = JSON.parse(document.getElementById('teacher-dashboard-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', function() {
        const dashboardUrl = pageData.dashboardUrl;
        const performanceFilter = document.getElementById('performanceFilter');
        const currentMonthLabel = document.getElementById('currentMonth');
        const calendarBody = document.getElementById('calendarBody');
        const calendarSchedules = pageData.calendarSchedules;
        const dayNames = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        const dotColors = ['bg-primary', 'bg-success', 'bg-warning', 'bg-info', 'bg-secondary'];
        const subjectColors = {};
        let colorIndex = 0;
        let currentDate = new Date();
        currentDate.setDate(1);

        function initializeTooltips() {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(trigger) {
                const existing = bootstrap.Tooltip.getInstance(trigger);
                if (existing) {
                    existing.dispose();
                }
                new bootstrap.Tooltip(trigger);
            });
        }

        function getSubjectColor(subject) {
            if (!subjectColors[subject]) {
                subjectColors[subject] = dotColors[colorIndex % dotColors.length];
                colorIndex++;
            }

            return subjectColors[subject];
        }

        function isToday(date) {
            const today = new Date();
            return date.getDate() === today.getDate()
                && date.getMonth() === today.getMonth()
                && date.getFullYear() === today.getFullYear();
        }

        function buildCalendarCell(dayNumber, muted, date) {
            const cell = document.createElement('td');

            if (muted) {
                cell.classList.add('text-muted');
            }

            if (date && isToday(date)) {
                cell.classList.add('today');
            }

            cell.append(document.createTextNode(String(dayNumber)));

            if (!muted && date) {
                const dayName = dayNames[date.getDay()];
                const schedulesForDay = calendarSchedules.filter(function(schedule) {
                    return Array.isArray(schedule.days) && schedule.days.includes(dayName);
                });

                if (schedulesForDay.length > 0) {
                    cell.classList.add('has-events');
                }

                schedulesForDay.forEach(function(schedule) {
                    const dot = document.createElement('div');
                    dot.className = 'event-dot ' + getSubjectColor(schedule.subject || 'Class');
                    dot.setAttribute('data-bs-toggle', 'tooltip');
                    dot.setAttribute('title', `${schedule.subject || 'Class'}${schedule.start_time ? ' - ' + schedule.start_time : ''}`);
                    cell.appendChild(dot);
                });
            }

            return cell;
        }

        function renderCalendar() {
            if (!calendarBody || !currentMonthLabel) {
                return;
            }

            const firstDay = new Date(currentDate.getFullYear(), currentDate.getMonth(), 1);
            const firstDayOfWeek = firstDay.getDay();
            const daysInMonth = new Date(currentDate.getFullYear(), currentDate.getMonth() + 1, 0).getDate();
            const daysInPreviousMonth = new Date(currentDate.getFullYear(), currentDate.getMonth(), 0).getDate();

            currentMonthLabel.textContent = currentDate.toLocaleString('default', {
                month: 'long',
                year: 'numeric',
            });

            calendarBody.innerHTML = '';

            let dayCounter = 1;
            let nextMonthDayCounter = 1;

            for (let rowIndex = 0; rowIndex < 6; rowIndex++) {
                const row = document.createElement('tr');

                for (let dayIndex = 0; dayIndex < 7; dayIndex++) {
                    if (rowIndex === 0 && dayIndex < firstDayOfWeek) {
                        const dayNumber = daysInPreviousMonth - firstDayOfWeek + dayIndex + 1;
                        row.appendChild(buildCalendarCell(dayNumber, true, null));
                        continue;
                    }

                    if (dayCounter > daysInMonth) {
                        row.appendChild(buildCalendarCell(nextMonthDayCounter, true, null));
                        nextMonthDayCounter++;
                        continue;
                    }

                    const date = new Date(currentDate.getFullYear(), currentDate.getMonth(), dayCounter);
                    row.appendChild(buildCalendarCell(dayCounter, false, date));
                    dayCounter++;
                }

                calendarBody.appendChild(row);

                if (dayCounter > daysInMonth) {
                    break;
                }
            }

            initializeTooltips();
        }

        if (performanceFilter) {
            performanceFilter.addEventListener('change', function() {
                const selectedSubject = this.value;
                const params = new URLSearchParams(window.location.search);

                if (!selectedSubject || selectedSubject === 'all') {
                    params.delete('subject_id');
                } else {
                    params.set('subject_id', selectedSubject);
                }

                const queryString = params.toString();
                window.location.href = queryString ? `${dashboardUrl}?${queryString}` : dashboardUrl;
            });
        }

        $('#prevMonth').on('click', function() {
            currentDate.setMonth(currentDate.getMonth() - 1);
            renderCalendar();
        });

        $('#nextMonth').on('click', function() {
            currentDate.setMonth(currentDate.getMonth() + 1);
            renderCalendar();
        });

        renderCalendar();

        // Activity filter functionality
        const activityFilter = document.getElementById('activityFilter');
        if (activityFilter) {
            activityFilter.addEventListener('change', function() {
                const filterValue = this.value;
                const activityItems = document.querySelectorAll('.activity-item');

                activityItems.forEach(function(item) {
                    const itemType = item.getAttribute('data-type') || 'other';
                    if (filterValue === 'all' || itemType === filterValue) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });

                // Show message if no activities match filter
                const visibleItems = document.querySelectorAll(
                    '.activity-item[style="display: block"]');
                const activitiesList = document.getElementById('activitiesList');
                let noResultsMsg = activitiesList.querySelector('.no-filter-results');

                if (visibleItems.length === 0 && activityItems.length > 0) {
                    if (!noResultsMsg) {
                        noResultsMsg = document.createElement('p');
                        noResultsMsg.className = 'text-center text-muted my-3 no-filter-results';
                        noResultsMsg.textContent = 'No activities found for this filter.';
                        activitiesList.appendChild(noResultsMsg);
                    }
                } else if (noResultsMsg) {
                    noResultsMsg.remove();
                }
            });
        }
    });
