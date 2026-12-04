import '../../lib/chart';

const pageData = JSON.parse(document.getElementById('attendance-report-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', () => {
    const analyticsUrl = pageData.analyticsUrl;
    const initialState = pageData.initialState;

    const state = typeof structuredClone === 'function' ?
        structuredClone(initialState) :
        JSON.parse(JSON.stringify(initialState));

    const schoolYearSelect = document.getElementById('attendanceSchoolYearSelect');
    const gradeSelect = document.getElementById('attendanceGradeSelect');
    const classSelect = document.getElementById('attendanceClassSelect');
    const classSelectHelper = document.getElementById('classSelectHelper');
    const loader = document.getElementById('attendanceLoader');
    const viewingYearName = document.getElementById('attendanceViewingYearName');
    const rateValue = document.getElementById('attendanceRateValue');
    const sessionsValue = document.getElementById('attendanceSessionsValue');
    const presentValue = document.getElementById('attendancePresentValue');
    const absentValue = document.getElementById('attendanceAbsentValue');
    const lateValue = document.getElementById('attendanceLateValue');
    const lateRateBadge = document.getElementById('attendanceLateRate');
    const todayDate = document.getElementById('todaySnapshotDate');
    const todayPresent = document.getElementById('todayPresentValue');
    const todayAbsent = document.getElementById('todayAbsentValue');
    const todayLate = document.getElementById('todayLateValue');
    const statusListContainer = document.getElementById('statusDistributionList');
    const classLeaderboardBody = document.getElementById('classLeaderboardBody');
    const dailyChartEmpty = document.getElementById('dailyChartEmpty');
    const initialClassSelection = classSelect?.dataset?.selectedClass || '';

    const monthlyCanvas = document.getElementById('monthlyAttendanceChart');
    const statusCanvas = document.getElementById('statusDistributionChart');
    const dailyCanvas = document.getElementById('dailyAttendanceChart');

    const charts = {
        monthly: null,
        status: null,
        daily: null,
    };

    rebuildMonthlyChart();
    rebuildStatusChart();
    rebuildDailyChart();

    populateClassSelect(initialClassSelection);
    updateSummaryCards();
    renderStatusList(state.statusDistribution);
    renderClassLeaderboard(state.classLeaderboard);
    toggleDailyChart(state.dailySparkline);

    schoolYearSelect.addEventListener('change', handleFilterChange);
    gradeSelect.addEventListener('change', () => {
        populateClassSelect();
        handleFilterChange();
    });
    classSelect.addEventListener('change', handleFilterChange);

    function populateClassSelect(preservedValue = '') {
        const selectedGrade = gradeSelect.value;
        const optionsMap = state.classOptionsMap || {};
        const previousValue = preservedValue || classSelect.value;

        classSelect.innerHTML = '<option value="">All Classes</option>';

        if (!selectedGrade) {
            classSelect.value = '';
            classSelect.disabled = true;
            classSelectHelper.textContent = 'Select a grade level to enable the class filter.';
            return;
        }

        const options = optionsMap[selectedGrade] || [];
        if (!options.length) {
            classSelect.disabled = true;
            classSelectHelper.textContent = 'No classes found for this grade in the selected school year.';
            return;
        }

        options.forEach((option) => {
            const opt = document.createElement('option');
            opt.value = option.id;
            opt.textContent = option.label;
            classSelect.appendChild(opt);
        });

        classSelect.disabled = false;
        classSelectHelper.textContent = 'Filtering classes within the selected grade level.';

        if (previousValue && options.some((option) => String(option.id) === String(previousValue))) {
            classSelect.value = previousValue;
        } else {
            classSelect.value = '';
        }
    }

    async function handleFilterChange() {
        const params = new URLSearchParams();
        if (schoolYearSelect.value) {
            params.append('school_year_id', schoolYearSelect.value);
        }
        if (gradeSelect.value) {
            params.append('grade_level_id', gradeSelect.value);
        }
        if (gradeSelect.value && classSelect.value) {
            params.append('class_id', classSelect.value);
        }
        params.append('_', Date.now());

        toggleLoading(true);

        try {
            const response = await fetch(`${analyticsUrl}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error('Unable to refresh attendance analytics.');
            }

            const payload = await response.json();

            state.summary = payload.attendanceSummary || initialState.summary;
            state.statusDistribution = payload.statusDistribution || [];
            state.monthlyTrend = payload.monthlyTrend || initialState.monthlyTrend;
            state.dailySparkline = payload.dailySparkline || initialState.dailySparkline;
            state.classLeaderboard = payload.classLeaderboard || [];
            state.todaySnapshot = payload.todaySnapshot || initialState.todaySnapshot;
            state.classOptionsMap = payload.classOptionsMap ?? state.classOptionsMap;

            if (payload.schoolYearLabel) {
                viewingYearName.textContent = payload.schoolYearLabel;
            }

            populateClassSelect();
            updateSummaryCards();
            renderStatusList(state.statusDistribution);
            renderClassLeaderboard(state.classLeaderboard);
            rebuildMonthlyChart();
            rebuildStatusChart();
            rebuildDailyChart();
            toggleDailyChart(state.dailySparkline);
            updateCardLinks();
            updateExportLink();
        } catch (error) {
            console.error(error);
            alert('Unable to refresh attendance analytics. Please try again.');
        } finally {
            toggleLoading(false);
        }
    }

    function toggleLoading(isLoading) {
        loader.classList.toggle('d-none', !isLoading);
        schoolYearSelect.disabled = isLoading;
        gradeSelect.disabled = isLoading;
        classSelect.disabled = isLoading || !gradeSelect.value || classSelect.options.length <= 1;
    }

    function updateSummaryCards() {
        rateValue.textContent = `${(state.summary.present_rate ?? 0).toFixed(1)}%`;
        sessionsValue.textContent = Number(state.summary.total_records || 0).toLocaleString();
        presentValue.textContent = Number(state.summary.present || 0).toLocaleString();
        absentValue.textContent = Number(state.summary.absent || 0).toLocaleString();
        lateValue.textContent = Number(state.summary.late || 0).toLocaleString();
        lateRateBadge.textContent = `${(state.summary.late_rate ?? 0).toFixed(1)}%`;

        todayDate.textContent = state.todaySnapshot.date || '';
        todayPresent.textContent = Number(state.todaySnapshot.present || 0).toLocaleString();
        todayAbsent.textContent = Number(state.todaySnapshot.absent || 0).toLocaleString();
        todayLate.textContent = Number(state.todaySnapshot.late || 0).toLocaleString();
    }

    function renderStatusList(distribution) {
        if (!statusListContainer) return;
        if (!distribution || !distribution.length) {
            statusListContainer.innerHTML =
                '<p class="text-muted text-center mb-0">No attendance data for the selected filters.</p>';
            return;
        }

        const rows = distribution.map((item) => {
            const label = item.label || item.status || 'Status';
            const percentage = (item.percentage ?? 0).toFixed(1);
            return `<div class="d-flex justify-content-between align-items-center mb-2">
                        <span>${label}</span>
                        <span class="fw-semibold">${percentage}%</span>
                    </div>`;
        });

        statusListContainer.innerHTML = rows.join('');
    }

    function renderClassLeaderboard(data) {
        if (!classLeaderboardBody) return;
        if (!data || !data.length) {
            classLeaderboardBody.innerHTML =
                '<tr><td colspan="4" class="text-center text-muted py-4">No class-level data yet.</td></tr>';
            return;
        }

        classLeaderboardBody.innerHTML = data.map((row) => {
            const rate = (row.attendance_rate ?? 0).toFixed(1);
            return `<tr>
                        <td>${row.label || 'Class'}</td>
                        <td>${rate}%</td>
                        <td>${Number(row.present || 0).toLocaleString()}</td>
                        <td>${Number(row.absent || 0).toLocaleString()}</td>
                    </tr>`;
        }).join('');
    }

    function toggleDailyChart(dataset) {
        if (!dailyChartEmpty || !dailyCanvas) return;
        const hasData = dataset.labels && dataset.labels.length;
        dailyChartEmpty.classList.toggle('d-none', hasData);
        dailyCanvas.classList.toggle('d-none', !hasData);
    }

    function rebuildMonthlyChart() {
        if (!monthlyCanvas) return;
        if (charts.monthly) {
            charts.monthly.destroy();
        }
        charts.monthly = buildMonthlyTrendChart(monthlyCanvas, state.monthlyTrend);
    }

    function rebuildStatusChart() {
        if (!statusCanvas) return;
        if (charts.status) {
            charts.status.destroy();
        }
        charts.status = buildStatusChart(statusCanvas, state.statusDistribution);
    }

    function rebuildDailyChart() {
        if (!dailyCanvas) return;
        if (charts.daily) {
            charts.daily.destroy();
        }
        charts.daily = buildDailyChart(dailyCanvas, state.dailySparkline);
    }

    function buildMonthlyTrendChart(canvas, dataset) {
        if (!canvas) return null;
        return new Chart(canvas, {
            type: 'line',
            data: {
                labels: dataset.labels || [],
                datasets: [{
                        label: 'Present',
                        data: dataset.present || [],
                        borderColor: 'rgba(25,135,84,1)',
                        backgroundColor: 'rgba(25,135,84,0.15)',
                        tension: 0.35,
                        fill: true,
                    },
                    {
                        label: 'Absent',
                        data: dataset.absent || [],
                        borderColor: 'rgba(220,53,69,1)',
                        backgroundColor: 'rgba(220,53,69,0.1)',
                        tension: 0.35,
                        fill: true,
                    },
                    {
                        label: 'Late',
                        data: dataset.late || [],
                        borderColor: 'rgba(255,193,7,1)',
                        backgroundColor: 'rgba(255,193,7,0.2)',
                        tension: 0.35,
                        fill: true,
                    },
                ],
            },
            options: {
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
                stacked: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                        },
                    },
                },
            },
        });
    }

    function getStatusChartDataset(distribution) {
        const palette = {
            present: 'rgba(25,135,84,0.85)',
            absent: 'rgba(220,53,69,0.85)',
            late: 'rgba(255,193,7,0.85)',
            default: 'rgba(108,117,125,0.65)'
        };

        const labels = [];
        const values = [];
        const colors = [];

        (distribution || []).forEach((item) => {
            const statusKey = (item.status || '').toLowerCase();
            labels.push(item.label || item.status || 'Status');
            values.push(item.total || 0);
            colors.push(palette[statusKey] || palette.default);
        });

        return {
            labels,
            values,
            colors,
        };
    }

    function buildStatusChart(canvas, distribution) {
        if (!canvas) return null;
        const dataset = getStatusChartDataset(distribution);
        return new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: dataset.labels,
                datasets: [{
                    data: dataset.values,
                    backgroundColor: dataset.colors,
                    borderWidth: 1,
                }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                },
            },
        });
    }

    function buildDailyChart(canvas, dataset) {
        if (!canvas) return null;
        return new Chart(canvas, {
            type: 'bar',
            data: {
                labels: dataset.labels || [],
                datasets: [{
                    label: 'Presence Rate %',
                    data: dataset.attendance_rate || [],
                    backgroundColor: 'rgba(13,110,253,0.7)',
                    borderWidth: 0,
                }],
            },
            options: {
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: (value) => `${value}%`,
                        },
                    },
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                },
            },
        });
    }

    function updateCardLinks() {
        const detailBaseUrl = pageData.detailBaseUrl;
        const cardLinks = document.querySelectorAll('.card-link-wrapper');

        cardLinks.forEach(link => {
            const type = link.dataset.type;
            if (!type) return;

            const params = new URLSearchParams();
            if (schoolYearSelect.value) {
                params.append('school_year_id', schoolYearSelect.value);
            }
            if (gradeSelect.value) {
                params.append('grade_level_id', gradeSelect.value);
            }
            if (gradeSelect.value && classSelect.value) {
                params.append('class_id', classSelect.value);
            }

            const baseUrl = detailBaseUrl.replace('__TYPE__', type);
            link.href = params.toString() ? `${baseUrl}?${params.toString()}` : baseUrl;
        });
    }

    function updateExportLink() {
        const exportLink = document.getElementById('attendanceExportLink');
        if (!exportLink) return;

        const exportBaseUrl = pageData.exportBaseUrl;
        const params = new URLSearchParams();
        if (schoolYearSelect.value) {
            params.append('school_year_id', schoolYearSelect.value);
        }
        if (gradeSelect.value) {
            params.append('grade_level_id', gradeSelect.value);
        }
        if (gradeSelect.value && classSelect.value) {
            params.append('class_id', classSelect.value);
        }

        exportLink.href = params.toString() ? `${exportBaseUrl}?${params.toString()}` : exportBaseUrl;
    }

    // Initial updates
    updateCardLinks();
    updateExportLink();
});
