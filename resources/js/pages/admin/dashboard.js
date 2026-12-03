const pageData = JSON.parse(document.getElementById('dashboard-page-data')?.textContent || '{}');

// Admin dashboard: school-year timeline, charts, and modal behaviour.
//
// Page state is rendered by the Blade view as a JSON blob
// (#dashboard-page-data); no Blade expressions live in this module.

document.addEventListener('DOMContentLoaded', function() {
            // Check if Chart.js is loaded
            if (typeof window.Chart === 'undefined') {
                console.error('Chart.js is not loaded. Make sure "npm run dev" is running and app.js is loaded.');
                return;
            }
            const Chart = window.Chart;
            const bootstrap = window.bootstrap;
            const schoolYearModeModalEl = document.getElementById('schoolYearModeModal');
            const schoolYearModeName = document.getElementById('schoolYearModeName');
            const viewSchoolYearForm = document.getElementById('viewSchoolYearForm');
            const setActiveSchoolYearForm = document.getElementById('setActiveSchoolYearForm');
            const setActiveConfirmationInput = document.getElementById('setActiveConfirmationInput');
            const setActiveConfirmationHidden = document.getElementById('setActiveConfirmationHidden');
            const confirmSetActiveBtn = document.getElementById('confirmSetActiveBtn');

            const prepareSchoolYearModeModal = (yearId, yearName) => {
                if (!schoolYearModeName || !viewSchoolYearForm || !setActiveSchoolYearForm) {
                    return;
                }

                schoolYearModeName.textContent = yearName;
                viewSchoolYearForm.action = `/admin/school-year/${yearId}/view`;
                setActiveSchoolYearForm.action = `/admin/school-year/${yearId}/set-active`;

                if (setActiveConfirmationInput && confirmSetActiveBtn && setActiveConfirmationHidden) {
                    setActiveConfirmationInput.value = '';
                    setActiveConfirmationHidden.value = '';
                    confirmSetActiveBtn.disabled = true;
                }
            };

            const openSchoolYearModeModal = (yearId, yearName) => {
                if (!schoolYearModeModalEl || !yearId) {
                    return;
                }

                prepareSchoolYearModeModal(yearId, yearName);
                const modeModal = new bootstrap.Modal(schoolYearModeModalEl);
                modeModal.show();
            };

            // Auto-open Add School Year modal if there are validation errors for the add form
            if (pageData.openAddSchoolYearModal) {
                const addModal = new bootstrap.Modal(document.getElementById('addSchoolYearModal'));
                addModal.show();
            }

            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Initialize feather icons
            if (typeof feather !== 'undefined') {
                feather.replace();
            }

            // Initialize DataTables for tables (uses local assets referenced in base.blade.php)
            if (typeof jQuery !== 'undefined' && typeof jQuery().DataTable === 'function') {
                try {
                    // Only initialize DataTables if table has valid data rows (not just empty message)
                    const schoolYearsTable = $('#schoolYearsTable');
                    const hasValidRows = schoolYearsTable.find('tbody tr td').length > 1 ||
                        (schoolYearsTable.find('tbody tr td').length === 1 &&
                            !schoolYearsTable.find('tbody tr td[colspan]').length);

                    if (hasValidRows && schoolYearsTable.find('tbody tr').length > 0 &&
                        !schoolYearsTable.find('tbody tr td[colspan="6"]').length) {
                        schoolYearsTable.DataTable({
                            responsive: true,
                            lengthChange: true,
                            pageLength: 10,
                            columnDefs: [{
                                orderable: false,
                                targets: -1
                            }],
                            language: {
                                search: "_INPUT_",
                                searchPlaceholder: "Search records"
                            }
                        });
                    }

                    // Only initialize DataTables if table has valid data rows (not just empty message)
                    const activitiesTable = $('#activitiesTable');
                    if (activitiesTable.find('tbody tr').length > 0 &&
                        !activitiesTable.find('tbody tr td[colspan]').length) {
                        activitiesTable.DataTable({
                            responsive: true,
                            lengthChange: false,
                            pageLength: 5,
                            ordering: true,
                            columnDefs: [{
                                orderable: false,
                                targets: 2
                            }],
                            language: {
                                search: "_INPUT_",
                                searchPlaceholder: "Search activities"
                            }
                        });
                    }
                } catch (e) {
                    console.warn('DataTables initialization failed:', e);
                }
            } else {
                console.warn('DataTables not loaded. Skipping table enhancements.');
            }

            // Activity type filter functionality
            const activityFilter = document.getElementById('activityTypeFilter');
            if (activityFilter) {
                activityFilter.addEventListener('change', function() {
                    const filterValue = this.value;
                    const activityRows = document.querySelectorAll('.activity-row');
                    let visibleCount = 0;

                    activityRows.forEach(function(row) {
                        const rowType = row.getAttribute('data-type') || 'Other';
                        if (filterValue === 'all' || rowType === filterValue) {
                            row.style.display = '';
                            visibleCount++;
                        } else {
                            row.style.display = 'none';
                        }
                    });

                    // Show message if no activities match filter
                    const tbody = document.querySelector('#activitiesTable tbody');
                    let noResultsRow = tbody.querySelector('.no-filter-results');

                    if (visibleCount === 0 && activityRows.length > 0) {
                        if (!noResultsRow) {
                            noResultsRow = document.createElement('tr');
                            noResultsRow.className = 'no-filter-results';
                            noResultsRow.innerHTML =
                                '<td colspan="3" class="text-center text-muted">No activities found for this filter.</td>';
                            tbody.appendChild(noResultsRow);
                        }
                    } else if (noResultsRow) {
                        noResultsRow.remove();
                    }
                });
            }

            const schoolYears = pageData.timelineYears || [];

            // This is the new function that creates the visual timeline.
            function initSchoolYearTimeline() {
                const timelineContainer = document.getElementById('schoolYearTimeline');
                if (!timelineContainer) return;

                // Sort years chronologically for the timeline display
                const sortedYears = [...schoolYears].sort((a, b) => new Date(a.startDate) - new Date(b
                    .startDate));

                // Use actual current date
                const currentDate = new Date();

                let timelineHTML =
                    '<div class="d-flex w-100 align-items-center position-relative" style="height: 60px;">';

                sortedYears.forEach((year, index) => {
                    const startDate = new Date(year.startDate);
                    const endDate = new Date(year.endDate);

                    let barStyle = 'background: #6c757d;'; // Default gray for past years
                    let progressIndicatorHTML = '';
                    let quartersHTML = '';

                    // Style the current year and calculate progress
                    const totalDuration = endDate.getTime() - startDate.getTime();
                    if (year.isCurrent) {
                        const elapsedDuration = currentDate.getTime() - startDate.getTime();
                        const progressPercentage = Math.max(0, Math.min(100, (elapsedDuration /
                            totalDuration) * 100));

                        barStyle =
                            `background: linear-gradient(to right, #0d6efd ${progressPercentage}%, #a9cfff ${progressPercentage}%);`;

                        // Add the glowing marker for the current date
                        progressIndicatorHTML = `
                        <div style="position: absolute; left: ${progressPercentage}%; top: 50%; transform: translate(-50%, -50%);" title="Today: ${currentDate.toLocaleDateString()}">
                            <div style="width: 18px; height: 18px; background-color: white; border: 4px solid #e63946; border-radius: 50%; box-shadow: 0 0 12px rgba(230, 57, 70, 0.8);"></div>
                        </div>
                    `;
                    } else if (startDate > currentDate) {
                        barStyle = 'background: #a9cfff;'; // Light blue for future years
                    }

                    // Render quarter segments if available
                    if (Array.isArray(year.quarters) && year.quarters.length > 0) {
                        year.quarters.forEach(q => {
                            const qStart = new Date(q.startDate);
                            const qEnd = new Date(q.endDate);
                            const leftPct = ((qStart.getTime() - startDate.getTime()) /
                                totalDuration) * 100;
                            const widthPct = ((qEnd.getTime() - qStart.getTime()) / totalDuration) *
                                100;
                            const isCurrentQuarter = (currentDate >= qStart && currentDate <= qEnd);

                            // Quarter segment styling
                            const segmentBg = isCurrentQuarter ?
                                'linear-gradient(90deg, rgba(13,110,253,0.25), rgba(13,110,253,0.15))' :
                                'rgba(255,255,255,0.06)';

                            quartersHTML += `
                                <div class="quarter-segment position-absolute" style="left: ${leftPct}%; width: ${widthPct}%; top: 0; height: 100%; border-radius: 6px; background: ${segmentBg};"></div>
                                <span class="event-dot" style="left: ${leftPct + widthPct / 2}%; top: -12px;" title="${q.name}"></span>
                            `;
                        });
                    }

                    // Build the HTML for this year segment
                    timelineHTML += `
                    <div class="flex-grow-1 position-relative px-2">
                        <div class="timeline-bar position-relative" style="height: 12px; border-radius: 6px; ${barStyle}">
                            ${progressIndicatorHTML}
                            ${quartersHTML}
                        </div>
                        <div class="text-center text-muted small mt-2">${year.name}</div>
                    </div>
                `;

                    // Add a connector line between years
                    if (index < sortedYears.length - 1) {
                        timelineHTML +=
                            `<div style="width: 30px; height: 2px; background-color: #dee2e6;"></div>`;
                    }
                });

                timelineHTML += '</div>';

                // Add styling for the event dots
                timelineHTML += `
                <style>
                    .event-dot {
                        position: absolute;
                        width: 9px;
                        height: 9px;
                        background-color: #ffc107;
                        border-radius: 50%;
                        border: 1px solid white;
                        cursor: pointer;
                        transition: transform 0.2s;
                    }
                    .event-dot:hover {
                        transform: scale(1.5);
                    }
                </style>
            `;

                // Replace the loading spinner with the generated timeline
                timelineContainer.innerHTML = timelineHTML;
            }

            // Handle Delete Button Click
            function initSchoolYearManagement() {
                const schoolYearTableBody = document.getElementById('schoolYearTableBody');
                if (!schoolYearTableBody) return;

                if (setActiveConfirmationInput && confirmSetActiveBtn && setActiveConfirmationHidden) {
                    setActiveConfirmationInput.addEventListener('input', function() {
                        const typedValue = this.value.trim();
                        setActiveConfirmationHidden.value = typedValue;
                        confirmSetActiveBtn.disabled = typedValue !== 'CONFIRM';
                    });
                }

                schoolYearTableBody.addEventListener('click', function(event) {
                    const deleteButton = event.target.closest('.delete-year-btn');
                    if (deleteButton) {
                        const button = deleteButton;
                        const yearId = button.dataset.yearId;
                        const deleteForm = document.getElementById('deleteSchoolYearForm');
                        deleteForm.action = `/admin/school-year/${yearId}`;
                    }
                });
            }

            // School Year Dropdown Automation
            function initSchoolYearDropdowns() {
                const monthNames = ['January', 'February', 'March', 'April', 'May', 'June',
                    'July', 'August', 'September', 'October', 'November', 'December'
                ];

                // Helper function to get last day of month
                function getLastDayOfMonth(year, month) {
                    return new Date(year, month, 0).getDate();
                }

                // Helper function to format date for display
                function formatDateDisplay(year, month) {
                    const lastDay = getLastDayOfMonth(year, month);
                    const day = month === 6 ? 1 : lastDay; // June starts on 1st, others end on last day
                    return `${monthNames[month - 1]} ${day}, ${year}`;
                }

                // Helper function to format date for hidden input (YYYY-MM-DD)
                function formatDateValue(year, month, isStart = true) {
                    const day = isStart ? '01' : String(getLastDayOfMonth(year, month)).padStart(2, '0');
                    return `${year}-${String(month).padStart(2, '0')}-${day}`;
                }

                // ===== ADD SCHOOL YEAR MODAL =====
                const addStartYear = document.getElementById('addStartYear');
                const addEndYear = document.getElementById('addEndYear');
                const addStartMonth = document.getElementById('addStartMonth');
                const addEndMonth = document.getElementById('addEndMonth');
                const addEnableCustomDates = document.getElementById('addEnableCustomDates');
                const addSchoolYearPreview = document.getElementById('addSchoolYearPreview');
                const addDateRangePreview = document.getElementById('addDateRangePreview');
                const addStartDateInput = document.getElementById('start_date');
                const addEndDateInput = document.getElementById('end_date');

                function updateAddModalDates() {
                    if (!addStartYear || !addEndYear) return;

                    const startYear = parseInt(addStartYear.value);
                    const endYear = parseInt(addEndYear.value);
                    const startMonth = parseInt(addStartMonth.value);
                    const endMonth = parseInt(addEndMonth.value);

                    // Update preview
                    addSchoolYearPreview.textContent = `S.Y. ${startYear}-${endYear}`;

                    // Update date range preview
                    const startDisplay = `${monthNames[startMonth - 1]} 1, ${startYear}`;
                    const endDisplay =
                        `${monthNames[endMonth - 1]} ${getLastDayOfMonth(endYear, endMonth)}, ${endYear}`;
                    addDateRangePreview.textContent = `${startDisplay} — ${endDisplay}`;

                    // Update hidden inputs
                    addStartDateInput.value = formatDateValue(startYear, startMonth, true);
                    addEndDateInput.value = formatDateValue(endYear, endMonth, false);
                }

                if (addStartYear) {
                    // When start year changes, auto-update end year to +1
                    addStartYear.addEventListener('change', function() {
                        const newStartYear = parseInt(this.value);
                        addEndYear.value = newStartYear + 1;
                        updateAddModalDates();
                    });

                    // Month change listeners
                    addStartMonth.addEventListener('change', updateAddModalDates);
                    addEndMonth.addEventListener('change', updateAddModalDates);

                    // Toggle custom dates
                    addEnableCustomDates.addEventListener('change', function() {
                        addStartMonth.disabled = !this.checked;
                        addEndMonth.disabled = !this.checked;
                    });

                    // Initialize on page load
                    updateAddModalDates();
                }

                // ===== EDIT SCHOOL YEAR MODALS =====
                document.querySelectorAll('.edit-school-year-form').forEach(form => {
                    const modal = form.closest('.modal');
                    const startYearSelect = form.querySelector('.edit-start-year');
                    const endYearSelect = form.querySelector('.edit-end-year');
                    const startMonthSelect = form.querySelector('.edit-start-month');
                    const endMonthSelect = form.querySelector('.edit-end-month');
                    const enableCustomDates = form.querySelector('.edit-enable-custom-dates');
                    const schoolYearPreview = form.querySelector('.edit-school-year-preview');
                    const dateRangePreview = form.querySelector('.edit-date-range-preview');
                    const startDateInput = form.querySelector('.edit-start-date');
                    const endDateInput = form.querySelector('.edit-end-date');
                    const setAsCurrentCheckbox = form.querySelector('.edit-set-active-checkbox');

                    function updateEditModalDates() {
                        const startYear = parseInt(startYearSelect.value);
                        const endYear = parseInt(endYearSelect.value);
                        const startMonth = parseInt(startMonthSelect.value);
                        const endMonth = parseInt(endMonthSelect.value);

                        // Update preview
                        schoolYearPreview.textContent = `S.Y. ${startYear}-${endYear}`;

                        // Update date range preview
                        const startDisplay = `${monthNames[startMonth - 1]} 1, ${startYear}`;
                        const endDisplay =
                            `${monthNames[endMonth - 1]} ${getLastDayOfMonth(endYear, endMonth)}, ${endYear}`;
                        dateRangePreview.textContent = `${startDisplay} — ${endDisplay}`;

                        // Update hidden inputs
                        startDateInput.value = formatDateValue(startYear, startMonth, true);
                        endDateInput.value = formatDateValue(endYear, endMonth, false);
                    }

                    // When start year changes, auto-update end year to +1
                    startYearSelect.addEventListener('change', function() {
                        const newStartYear = parseInt(this.value);
                        endYearSelect.value = newStartYear + 1;
                        updateEditModalDates();
                    });

                    // Month change listeners
                    startMonthSelect.addEventListener('change', updateEditModalDates);
                    endMonthSelect.addEventListener('change', updateEditModalDates);

                    // Toggle custom dates
                    enableCustomDates.addEventListener('change', function() {
                        startMonthSelect.disabled = !this.checked;
                        endMonthSelect.disabled = !this.checked;
                    });

                    if (setAsCurrentCheckbox) {
                        setAsCurrentCheckbox.addEventListener('change', function() {
                            if (!this.checked) {
                                return;
                            }

                            this.checked = false;
                            const yearId = this.dataset.yearId;
                            const previewLabel = schoolYearPreview?.textContent?.trim() || '';
                            const parsedYearName = previewLabel.replace(/^S\.Y\.\s*/, '');
                            const yearName = parsedYearName || this.dataset.yearName || 'Selected School Year';
                            openSchoolYearModeModal(yearId, yearName);
                        });
                    }
                });
            }

            function initDashboardCharts() {
                const enrollmentChartEl = document.getElementById('enrollmentChart');
                const classDistributionChartEl = document.getElementById('classDistributionChart');
                const attendanceTrendChartEl = document.getElementById('attendanceTrendChart');
                if (!enrollmentChartEl || !classDistributionChartEl) return;

                let enrollmentChart;
                let classDistributionChart;
                let attendanceTrendChart;

                const fetchData = async () => {
                    // Show spinners while loading
                    enrollmentChartEl.innerHTML =
                        `<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>`;
                    classDistributionChartEl.innerHTML =
                        `<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>`;

                    try {
                        const response = await fetch(pageData.chartDataUrl);
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }

                        const data = await response.json();

                        updateEnrollmentChart(data.enrollmentTrends);
                        updateClassDistributionChart(data.classDistributionChart);
                        if (attendanceTrendChartEl && data.attendanceTrend) {
                            updateAttendanceTrendChart(data.attendanceTrend);
                        }
                    } catch (error) {
                        console.error('Error fetching chart data:', error);
                        enrollmentChartEl.innerHTML =
                            `<div class="text-center py-5 text-danger">Failed to load chart data. ${error.message}</div>`;
                        classDistributionChartEl.innerHTML =
                            '<div class="text-center py-5 text-danger">Failed to load chart data.</div>';
                    }
                };

                // In dashboard.blade.php

                const updateEnrollmentChart = (enrollmentTrends) => {
                    if (enrollmentChart) {
                        enrollmentChart.destroy();
                    }
                    enrollmentChartEl.innerHTML = ''; // Clear spinner

                    const canvas = document.createElement('canvas');
                    enrollmentChartEl.appendChild(canvas);

                    const ctx = canvas.getContext('2d');

                    // Get unique school years in order (using school_year_id for sorting)
                    const schoolYearMap = new Map();
                    enrollmentTrends.forEach(item => {
                        if (!schoolYearMap.has(item.school_year_id)) {
                            schoolYearMap.set(item.school_year_id, item.school_year_name);
                        }
                    });
                    const sortedSchoolYearIds = [...schoolYearMap.keys()].sort((a, b) => a - b);
                    const schoolYears = sortedSchoolYearIds.map(id => schoolYearMap.get(id));

                    const statuses = [...new Set(enrollmentTrends.map(item => item.status))].sort();

                    const datasets = statuses.map(status => {
                        const data = sortedSchoolYearIds.map(schoolYearId => {
                            const trend = enrollmentTrends.find(item => item.school_year_id ===
                                schoolYearId && item.status === status);
                            return trend ? trend.count : 0;
                        });

                        let backgroundColor, borderColor;
                        switch (status) {
                            case 'enrolled':
                                backgroundColor = 'rgba(13, 110, 253, 0.2)';
                                borderColor = 'rgba(13, 110, 253, 1)';
                                break;
                            case 'graduated':
                                backgroundColor = 'rgba(25, 135, 84, 0.2)';
                                borderColor = 'rgba(25, 135, 84, 1)';
                                break;
                            case 'transferred':
                                backgroundColor = 'rgba(255, 193, 7, 0.2)';
                                borderColor = 'rgba(255, 193, 7, 1)';
                                break;
                            case 'unenrolled':
                                backgroundColor = 'rgba(220, 53, 69, 0.2)';
                                borderColor = 'rgba(220, 53, 69, 1)';
                                break;
                            default:
                                backgroundColor = 'rgba(108, 117, 125, 0.2)';
                                borderColor = 'rgba(108, 117, 125, 1)';
                        }

                        return {
                            label: status.charAt(0).toUpperCase() + status.slice(1),
                            data: data,
                            backgroundColor: backgroundColor, // The area fill color
                            borderColor: borderColor, // The line color
                            borderWidth: 2,
                            fill: true, // **CHANGE**: Fill the area under the line
                            tension: 0.4 // **CHANGE**: Makes the line smooth/curved
                        };
                    });

                    enrollmentChart = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: schoolYears,
                            datasets: datasets
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                // **REMOVED**: The 'stacked' property is removed from scales
                                x: {
                                    title: {
                                        display: true,
                                        text: 'School Year'
                                    }
                                },
                                y: {
                                    beginAtZero: true,
                                    title: {
                                        display: true,
                                        text: 'Number of Students'
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    position: 'top'
                                },
                                tooltip: {
                                    mode: 'index',
                                    intersect: false
                                }
                            },
                            interaction: { // Improves tooltip experience on line charts
                                intersect: false,
                                mode: 'index',
                            },
                        }
                    });
                };
                const updateClassDistributionChart = (chartData) => {
                    if (classDistributionChart) {
                        classDistributionChart.destroy();
                    }
                    classDistributionChartEl.innerHTML = '';

                    const canvas = document.createElement('canvas');
                    classDistributionChartEl.appendChild(canvas);

                    classDistributionChart = new Chart(canvas, {
                        type: 'doughnut',
                        data: {
                            labels: chartData.labels,
                            datasets: [{
                                label: 'Sections',
                                data: chartData.data,
                                backgroundColor: [
                                    '#0d6efd', '#6f42c1', '#d63384', '#fd7e14', '#ffc107',
                                    '#198754', '#20c997', '#0dcaf0'
                                ],
                                hoverOffset: 4
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            let label = context.label || '';
                                            if (label) {
                                                label += ': ';
                                            }
                                            label += context.parsed + ' sections';
                                            return label;
                                        }
                                    }
                                }
                            }
                        }
                    });
                };
                const updateAttendanceTrendChart = (attendanceData) => {
                    if (attendanceTrendChart) {
                        attendanceTrendChart.destroy();
                    }
                    attendanceTrendChartEl.innerHTML = '';

                    const canvas = document.createElement('canvas');
                    attendanceTrendChartEl.appendChild(canvas);

                    const labels = attendanceData.map(item => {
                        const date = new Date(item.date);
                        return date.toLocaleDateString('en-US', {
                            month: 'short',
                            day: 'numeric'
                        });
                    });
                    const percentages = attendanceData.map(item => item.percentage);
                    const presentCounts = attendanceData.map(item => item.present);

                    attendanceTrendChart = new Chart(canvas, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Attendance Rate (%)',
                                data: percentages,
                                borderColor: '#0dcaf0',
                                backgroundColor: 'rgba(13, 202, 240, 0.1)',
                                borderWidth: 2,
                                fill: true,
                                tension: 0.4,
                                pointRadius: 3,
                                pointHoverRadius: 5
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                x: {
                                    display: true,
                                    title: {
                                        display: true,
                                        text: 'Date'
                                    }
                                },
                                y: {
                                    beginAtZero: true,
                                    max: 100,
                                    title: {
                                        display: true,
                                        text: 'Percentage (%)'
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top'
                                },
                                tooltip: {
                                    callbacks: {
                                        afterLabel: function(context) {
                                            const index = context.dataIndex;
                                            return 'Present: ' + presentCounts[index];
                                        }
                                    }
                                }
                            }
                        }
                    });
                };

                // Initial fetch
                fetchData();
            }

            // Call all initialization functions
            initSchoolYearManagement();
            initSchoolYearDropdowns();
            initDashboardCharts();
            initSchoolYearTimeline(); // Call the new timeline function

            // Edit Quarter Modal Handler
            document.querySelectorAll('.edit-quarter-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const quarterId = this.dataset.quarterId;
                    const schoolYearId = this.dataset.schoolYearId;
                    const quarterName = this.dataset.quarterName;
                    const startDate = this.dataset.startDate;
                    const endDate = this.dataset.endDate;
                    const deadline = this.dataset.deadline;
                    const isLocked = this.dataset.isLocked === '1';
                    const isSchoolYearActive = this.dataset.schoolYearActive === '1';

                    // Update modal title
                    document.getElementById('editQuarterName').textContent = quarterName;

                    // Set form action
                    document.getElementById('editQuarterForm').action =
                        `/admin/school-year/${schoolYearId}/quarters/${quarterId}`;

                    // Populate fields
                    document.getElementById('editQuarterStartDate').value = startDate;
                    document.getElementById('editQuarterEndDate').value = endDate;
                    document.getElementById('editQuarterDeadline').value = deadline || '';

                    const lockCheckbox = document.getElementById('editQuarterLocked');
                    const lockHiddenInput = document.getElementById('editQuarterLockedHidden');
                    const lockControls = document.getElementById('editQuarterLockControls');
                    const lockHint = document.getElementById('editQuarterLockHint');

                    lockCheckbox.checked = isLocked;
                    lockCheckbox.disabled = !isSchoolYearActive;
                    lockHiddenInput.disabled = !isSchoolYearActive;
                    lockControls.classList.toggle('opacity-50', !isSchoolYearActive);
                    lockHint.classList.toggle('d-none', isSchoolYearActive);

                    // Show the modal
                    const modal = new bootstrap.Modal(document.getElementById('editQuarterModal'));
                    modal.show();
                });
            });

            // Clear grade submission deadline button
            const clearDeadlineBtn = document.getElementById('editQuarterClearDeadline');
            if (clearDeadlineBtn) {
                clearDeadlineBtn.addEventListener('click', function() {
                    const input = document.getElementById('editQuarterDeadline');
                    if (input) input.value = '';
                });
            }

            // Re-initialize feather icons when quarter modals are shown
            document.querySelectorAll('[id^="quartersModal"]').forEach(modal => {
                modal.addEventListener('shown.bs.modal', function() {
                    if (typeof feather !== 'undefined') {
                        feather.replace();
                    }
                });
            });
        });
