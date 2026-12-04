import '../../lib/chart';

// Admin cumulative report: summary cards, charts, and filtered refresh.
//
// Page state is rendered by the Blade view as a JSON blob
// (#cumulative-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('cumulative-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', () => {
    const analyticsUrl = pageData.analyticsUrl;
    const initialState = pageData.initialState;
    const state = typeof structuredClone === 'function' ?
        structuredClone(initialState) :
        JSON.parse(JSON.stringify(initialState));

    const schoolYearSelect = document.getElementById('cumulativeSchoolYearSelect');
    const gradeSelect = document.getElementById('cumulativeGradeSelect');
    const classSelect = document.getElementById('cumulativeClassSelect');
    const classHelper = document.getElementById('cumulativeClassHelper');
    const loader = document.getElementById('cumulativeLoader');
    const viewingYearName = document.getElementById('cumulativeViewingYearName');
    const exportBtn = document.getElementById('cumulativeExportBtn');
    const initialClassValue = classSelect && classSelect.dataset ?
        (classSelect.dataset.selectedClass || '') :
        '';

    const uniqueStudentsValue = document.getElementById('uniqueStudentsValue');
    const classCountValue = document.getElementById('classCountValue');
    const avgPerClassValue = document.getElementById('avgPerClassValue');
    const attendancePresentValue = document.getElementById('attendancePresentValue');
    const attendanceAbsentValue = document.getElementById('attendanceAbsentValue');
    const attendanceLateValue = document.getElementById('attendanceLateValue');
    const attendanceSummaryRateValue = document.getElementById('attendanceSummaryRateValue');
    const gradeAverageValue = document.getElementById('gradeAverageValue');
    const gradeHighestValue = document.getElementById('gradeHighestValue');
    const gradeLowestValue = document.getElementById('gradeLowestValue');
    const gradePassingValue = document.getElementById('gradePassingValue');
    const gradeBreakdownList = document.getElementById('gradeBreakdownList');
    const genderBreakdownList = document.getElementById('genderBreakdownList');
    const classDistributionBody = document.getElementById('classDistributionBody');
    const attendanceLeaderboardBody = document.getElementById('attendanceLeaderboardBody');
    const gradeLevelAverageBody = document.getElementById('gradeLevelAverageBody');

    const gradeLevelCanvas = document.getElementById('gradeLevelChart');
    const enrollmentTrendCanvas = document.getElementById('enrollmentTrendChart');
    const attendanceTrendCanvas = document.getElementById('attendanceTrendChart');
    const gradeDistributionCanvas = document.getElementById('gradeDistributionChart');

    const charts = {
        gradeLevel: null,
        enrollmentTrend: null,
        attendanceTrend: null,
        gradeDistribution: null,
    };

    // Card link routes
    const cardRoutes = pageData.cardRoutes;
    const exportBaseUrl = pageData.exportBaseUrl;

    populateClassSelect(initialClassValue);
    updateSummaryCards();
    updateCardLinks();
    updateEnrollmentSnapshot();
    updateAttendanceSummary();
    updateGradesSummary();
    renderClassLeaderboard(state.classLeaderboard);
    rebuildGradeLevelChart();
    rebuildEnrollmentTrendChart();
    rebuildAttendanceTrendChart();
    rebuildGradeDistributionChart();
    renderGradeLevelAverages(state.gradeLevelBreakdown);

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
            classHelper.textContent = 'Select a grade level to enable the class filter.';
            return;
        }

        const options = optionsMap[selectedGrade] || [];
        if (!options.length) {
            classSelect.disabled = true;
            classHelper.textContent = 'No classes found for this grade in the selected school year.';
            return;
        }

        options.forEach((option) => {
            const opt = document.createElement('option');
            opt.value = option.id;
            opt.textContent = option.label;
            classSelect.appendChild(opt);
        });

        classSelect.disabled = false;
        classHelper.textContent = 'Filtering classes within the selected grade level.';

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
                throw new Error('Unable to refresh analytics.');
            }

            const payload = await response.json();

            state.summaryCards = payload.summaryCards || initialState.summaryCards;
            state.enrollmentSnapshot = payload.enrollmentSnapshot || initialState.enrollmentSnapshot;
            state.attendanceTrend = payload.attendanceTrend || initialState.attendanceTrend;
            state.attendanceSummary = payload.attendanceSummary || initialState.attendanceSummary;
            state.gradesSummary = payload.gradesSummary || initialState.gradesSummary;
            state.gradeDistribution = payload.gradeDistribution || initialState.gradeDistribution;
            state.gradeLevelBreakdown = payload.gradeLevelBreakdown || initialState.gradeLevelBreakdown;
            state.classLeaderboard = payload.classLeaderboard || initialState.classLeaderboard;
            state.classOptionsMap = payload.classOptionsMap ?? initialState.classOptionsMap;

            if (payload.schoolYearLabel) {
                viewingYearName.textContent = payload.schoolYearLabel;
            }

            populateClassSelect();
            updateSummaryCards();
            updateCardLinks();
            updateEnrollmentSnapshot();
            updateAttendanceSummary();
            updateGradesSummary();
            renderClassLeaderboard(state.classLeaderboard);
            renderGradeLevelAverages(state.gradeLevelBreakdown);
            rebuildGradeLevelChart();
            rebuildEnrollmentTrendChart();
            rebuildAttendanceTrendChart();
            rebuildGradeDistributionChart();
        } catch (error) {
            console.error(error);
            alert('Unable to refresh analytics. Please try again.');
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

    function formatValue(value, precision = 0, suffix = '') {
        if (precision > 0) {
            return `${Number(value ?? 0).toFixed(precision)}${suffix}`;
        }

        return `${Number(value ?? 0).toLocaleString()}${suffix}`;
    }

    function updateSummaryCards() {
        const cards = state.summaryCards || {};
        Object.keys(cards).forEach((key) => {
            const card = document.querySelector(`[data-summary-card="${key}"] .summary-value`);
            if (!card) {
                return;
            }
            const data = cards[key];
            card.textContent = formatValue(data.value, data.precision, data.suffix || '');
        });
    }

    function updateCardLinks() {
        const params = new URLSearchParams();
        if (schoolYearSelect.value) {
            params.set('school_year_id', schoolYearSelect.value);
        }
        if (gradeSelect.value) {
            params.set('grade_level_id', gradeSelect.value);
        }
        if (classSelect.value) {
            params.set('class_id', classSelect.value);
        }
        const queryString = params.toString();

        // Update card links
        Object.keys(cardRoutes).forEach((key) => {
            const link = document.querySelector(`a[data-card-key="${key}"]`);
            if (link) {
                const baseUrl = cardRoutes[key];
                link.href = queryString ? `${baseUrl}?${queryString}` : baseUrl;
            }
        });

        // Update export button
        if (exportBtn) {
            exportBtn.href = queryString ? `${exportBaseUrl}?${queryString}` : exportBaseUrl;
        }
    }

    function updateEnrollmentSnapshot() {
        const totals = (state.enrollmentSnapshot && state.enrollmentSnapshot.totals) || {};
        if (uniqueStudentsValue) {
            uniqueStudentsValue.textContent = Number(totals.unique_students || 0).toLocaleString();
        }
        if (classCountValue) {
            classCountValue.textContent = Number(totals.classes || 0).toLocaleString();
        }
        if (avgPerClassValue) {
            avgPerClassValue.textContent = (Number(totals.average_per_class || 0)).toFixed(1);
        }

        const enrollmentSnapshot = state.enrollmentSnapshot || {};
        renderGenderBreakdown(enrollmentSnapshot.genderBreakdown || []);
        renderGradeBreakdown(enrollmentSnapshot.gradeBreakdown || []);
        renderClassDistribution(enrollmentSnapshot.classDistribution || []);
    }

    function updateAttendanceSummary() {
        const summary = state.attendanceSummary || {};
        if (attendancePresentValue) {
            attendancePresentValue.textContent = Number(summary.present || 0).toLocaleString();
        }
        if (attendanceAbsentValue) {
            attendanceAbsentValue.textContent = Number(summary.absent || 0).toLocaleString();
        }
        if (attendanceLateValue) {
            attendanceLateValue.textContent = Number(summary.late || 0).toLocaleString();
        }
        if (attendanceSummaryRateValue) {
            attendanceSummaryRateValue.textContent = `${Number(summary.present_rate || 0).toFixed(1)}%`;
        }
    }

    function updateGradesSummary() {
        const summary = state.gradesSummary || {};
        if (gradeAverageValue) {
            gradeAverageValue.textContent = Number(summary.average || 0).toFixed(1);
        }
        if (gradeHighestValue) {
            gradeHighestValue.textContent = Number(summary.highest || 0).toFixed(1);
        }
        if (gradeLowestValue) {
            gradeLowestValue.textContent = Number(summary.lowest || 0).toFixed(1);
        }
        if (gradePassingValue) {
            gradePassingValue.textContent = `${Number(summary.passing_rate || 0).toFixed(1)}%`;
        }
    }

    function renderGenderBreakdown(rows) {
        if (!genderBreakdownList) {
            return;
        }

        if (!rows.length) {
            genderBreakdownList.innerHTML = '<p class="text-muted mb-0">No data yet.</p>';
            return;
        }

        genderBreakdownList.innerHTML = rows.map((row) => (
            `<div class="d-flex justify-content-between mb-1">
                <span>${row.label || 'Group'}</span>
                <span>${Number(row.percentage || 0).toFixed(1)}%</span>
            </div>`
        )).join('');
    }

    function renderGradeBreakdown(rows) {
        if (!gradeBreakdownList) {
            return;
        }

        if (!rows.length) {
            gradeBreakdownList.innerHTML = '<p class="text-muted mb-0">No enrollment data yet.</p>';
            return;
        }

        gradeBreakdownList.innerHTML = rows.map((row) => (
            `<div class="d-flex justify-content-between mb-1">
                <span>${row.label || 'Grade'}</span>
                <span>${Number(row.percentage || 0).toFixed(1)}%</span>
            </div>`
        )).join('');
    }

    function renderClassDistribution(rows) {
        if (!classDistributionBody) {
            return;
        }

        if (!rows.length) {
            classDistributionBody.innerHTML =
                '<tr><td colspan="2" class="text-center text-muted py-4">No classes yet.</td></tr>';
            return;
        }

        classDistributionBody.innerHTML = rows.map((row) => (
            `<tr>
                <td>${row.label || 'Class'}</td>
                <td class="text-end">${Number(row.students || 0).toLocaleString()}</td>
            </tr>`
        )).join('');
    }

    function renderClassLeaderboard(rows) {
        if (!attendanceLeaderboardBody) {
            return;
        }

        if (!rows.length) {
            attendanceLeaderboardBody.innerHTML =
                '<tr><td colspan="3" class="text-center text-muted py-4">No attendance data.</td></tr>';
            return;
        }

        attendanceLeaderboardBody.innerHTML = rows.map((row) => (
            `<tr>
                <td>${row.label || 'Class'}</td>
                <td class="text-end">${Number(row.attendance_rate || 0).toFixed(1)}%</td>
                <td class="text-end">${Number(row.present || 0).toLocaleString()}</td>
            </tr>`
        )).join('');
    }

    function renderGradeLevelAverages(rows) {
        if (!gradeLevelAverageBody) {
            return;
        }

        if (!rows.length) {
            gradeLevelAverageBody.innerHTML =
                '<tr><td colspan="3" class="text-center text-muted">No grade data.</td></tr>';
            return;
        }

        gradeLevelAverageBody.innerHTML = rows.map((row) => (
            `<tr>
                <td>${row.label || 'Grade Level'}</td>
                <td class="text-end">${Number(row.average || 0).toFixed(1)}</td>
                <td class="text-end">${Number(row.records || 0).toLocaleString()}</td>
            </tr>`
        )).join('');
    }

    function rebuildGradeLevelChart() {
        if (!gradeLevelCanvas) {
            return;
        }

        if (charts.gradeLevel) {
            charts.gradeLevel.destroy();
        }

        const enrollmentSnapshot = state.enrollmentSnapshot || {};
        const breakdown = enrollmentSnapshot.gradeBreakdown || [];
        charts.gradeLevel = new Chart(gradeLevelCanvas, {
            type: 'bar',
            data: {
                labels: breakdown.map((row) => row.label || 'Grade'),
                datasets: [{
                    label: 'Students',
                    data: breakdown.map((row) => row.total || 0),
                    backgroundColor: 'rgba(13,110,253,0.7)',
                    borderRadius: 4,
                }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false,
                    },
                },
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

    function rebuildEnrollmentTrendChart() {
        if (!enrollmentTrendCanvas) {
            return;
        }

        if (charts.enrollmentTrend) {
            charts.enrollmentTrend.destroy();
        }

        const enrollmentSnapshot = state.enrollmentSnapshot || {};
        const dataset = enrollmentSnapshot.monthlyTrend || {
            labels: [],
            totals: []
        };
        charts.enrollmentTrend = new Chart(enrollmentTrendCanvas, {
            type: 'line',
            data: {
                labels: dataset.labels || [],
                datasets: [{
                    label: 'Enrollees',
                    data: dataset.totals || [],
                    borderColor: 'rgba(111,66,193,1)',
                    backgroundColor: 'rgba(111,66,193,0.2)',
                    tension: 0.35,
                    fill: true,
                }],
            },
            options: {
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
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

    function rebuildAttendanceTrendChart() {
        if (!attendanceTrendCanvas) {
            return;
        }

        if (charts.attendanceTrend) {
            charts.attendanceTrend.destroy();
        }

        const dataset = state.attendanceTrend || {
            labels: []
        };
        charts.attendanceTrend = new Chart(attendanceTrendCanvas, {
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
                        backgroundColor: 'rgba(255,193,7,0.15)',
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

    function rebuildGradeDistributionChart() {
        if (!gradeDistributionCanvas) {
            return;
        }

        if (charts.gradeDistribution) {
            charts.gradeDistribution.destroy();
        }

        const rows = state.gradeDistribution || [];
        charts.gradeDistribution = new Chart(gradeDistributionCanvas, {
            type: 'bar',
            data: {
                labels: rows.map((row) => row.label || 'Range'),
                datasets: [{
                    label: 'Records',
                    data: rows.map((row) => row.total || 0),
                    backgroundColor: 'rgba(13,202,240,0.7)',
                    borderRadius: 4,
                }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false,
                    },
                },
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
});
