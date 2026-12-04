import '../../lib/chart';

const pageData = JSON.parse(document.getElementById('grades-report-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', () => {
    const analyticsUrl = pageData.analyticsUrl;
    const initialState = pageData.initialState;

    const state = typeof structuredClone === 'function' ?
        structuredClone(initialState) :
        JSON.parse(JSON.stringify(initialState));

    const schoolYearSelect = document.getElementById('gradesSchoolYearSelect');
    const gradeSelect = document.getElementById('gradesGradeSelect');
    const classSelect = document.getElementById('gradesClassSelect');
    const classSelectHelper = document.getElementById('gradesClassSelectHelper');
    const loader = document.getElementById('gradesLoader');
    const viewingYearName = document.getElementById('gradesViewingYearName');

    const averageValue = document.getElementById('gradesAverageValue');
    const passingRateValue = document.getElementById('gradesPassingRate');
    const highestValue = document.getElementById('gradesHighestValue');
    const recordsValue = document.getElementById('gradesRecordsValue');
    const distributionList = document.getElementById('gradeDistributionList');
    const gradeLevelList = document.getElementById('gradeLevelList');
    const subjectLeaderboardBody = document.getElementById('subjectLeaderboardBody');
    const studentLeaderboardBody = document.getElementById('studentLeaderboardBody');
    const classLeaderboardBody = document.getElementById('classLeaderboardBody');

    // Card links and export button
    const cardAverageLink = document.getElementById('cardAverageLink');
    const cardPassingLink = document.getElementById('cardPassingLink');
    const cardHighestLink = document.getElementById('cardHighestLink');
    const cardRecordsLink = document.getElementById('cardRecordsLink');
    const exportBtn = document.getElementById('gradesExportBtn');

    const initialClassSelection = classSelect?.dataset?.selectedClass || '';

    const charts = {
        quarter: null,
        distribution: null,
        gradeLevel: null,
    };

    rebuildQuarterChart();
    rebuildDistributionChart();
    rebuildGradeLevelChart();
    populateClassSelect(initialClassSelection);
    updateSummaryCards();
    updateCardLinks();
    renderDistributionList(state.gradeDistribution);
    renderGradeLevelList(state.gradeLevelBreakdown);
    renderSubjectLeaderboard(state.subjectLeaderboard);
    renderStudentLeaderboard(state.studentLeaderboard);
    renderClassLeaderboard(state.classLeaderboard);

    schoolYearSelect.addEventListener('change', handleFilterChange);
    gradeSelect.addEventListener('change', () => {
        populateClassSelect();
        handleFilterChange();
    });
    classSelect.addEventListener('change', handleFilterChange);

    function handleFilterChange() {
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

        loader.classList.remove('d-none');

        fetch(`${analyticsUrl}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                },
            })
            .then((response) => response.json())
            .then((data) => {
                state.summary = data.summary || initialState.summary;
                state.gradeDistribution = data.gradeDistribution || [];
                state.quarterTrend = data.quarterTrend || {
                    labels: [],
                    averages: [],
                };
                state.gradeLevelBreakdown = data.gradeLevelBreakdown || [];
                state.subjectLeaderboard = data.subjectLeaderboard || [];
                state.studentLeaderboard = data.studentLeaderboard || [];
                state.classLeaderboard = data.classLeaderboard || [];
                state.classOptionsMap = data.classOptionsMap || state.classOptionsMap;

                viewingYearName.textContent = data.schoolYearLabel || 'N/A';

                populateClassSelect(classSelect.value);
                updateSummaryCards();
                updateCardLinks();
                renderDistributionList(state.gradeDistribution);
                renderGradeLevelList(state.gradeLevelBreakdown);
                renderSubjectLeaderboard(state.subjectLeaderboard);
                renderStudentLeaderboard(state.studentLeaderboard);
                renderClassLeaderboard(state.classLeaderboard);
                rebuildQuarterChart();
                rebuildDistributionChart();
                rebuildGradeLevelChart();
            })
            .catch(() => {
                // Swallow errors but keep UI responsive
            })
            .finally(() => {
                loader.classList.add('d-none');
            });
    }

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
        classSelectHelper.textContent = 'Showing classes for the selected grade level.';

        if (previousValue && options.some((option) => String(option.id) === String(previousValue))) {
            classSelect.value = previousValue;
        } else {
            classSelect.value = '';
        }
    }

    function updateSummaryCards() {
        averageValue.textContent = Number(state.summary.average || 0).toFixed(1);
        passingRateValue.textContent = `${Number(state.summary.passing_rate || 0).toFixed(1)}%`;
        highestValue.textContent = Number(state.summary.highest || 0).toFixed(1);
        recordsValue.textContent = new Intl.NumberFormat().format(state.summary.records || 0);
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

        const detailBaseUrl = pageData.detailBaseUrl;
        const exportBaseUrl = pageData.exportBaseUrl;

        if (cardAverageLink) {
            const url = detailBaseUrl.replace('__TYPE__', 'average');
            cardAverageLink.href = queryString ? `${url}?${queryString}` : url;
        }
        if (cardPassingLink) {
            const url = detailBaseUrl.replace('__TYPE__', 'passing');
            cardPassingLink.href = queryString ? `${url}?${queryString}` : url;
        }
        if (cardHighestLink) {
            const url = detailBaseUrl.replace('__TYPE__', 'highest');
            cardHighestLink.href = queryString ? `${url}?${queryString}` : url;
        }
        if (cardRecordsLink) {
            const url = detailBaseUrl.replace('__TYPE__', 'records');
            cardRecordsLink.href = queryString ? `${url}?${queryString}` : url;
        }
        if (exportBtn) {
            exportBtn.href = queryString ? `${exportBaseUrl}?${queryString}` : exportBaseUrl;
        }
    }

    function renderDistributionList(list) {
        if (!list.length) {
            distributionList.innerHTML =
                '<p class="text-muted text-center mb-0">No grade data for the selected filters.</p>';
            return;
        }

        distributionList.innerHTML = list.map((item) => (
            `<div class="d-flex justify-content-between align-items-center mb-2">
                <span>${item.label}</span>
                <span class="fw-semibold">${Number(item.percentage || 0).toFixed(1)}%</span>
            </div>`
        )).join('');
    }

    function renderGradeLevelList(list) {
        if (!list.length) {
            gradeLevelList.innerHTML =
                '<p class="text-muted text-center mb-0">No grade level data yet.</p>';
            return;
        }

        gradeLevelList.innerHTML = list.map((item) => (
            `<div class="d-flex justify-content-between align-items-center mb-2">
                <span>${item.label}</span>
                <span class="fw-semibold">${Number(item.average || 0).toFixed(1)}</span>
            </div>`
        )).join('');
    }

    function renderSubjectLeaderboard(rows) {
        if (!rows.length) {
            subjectLeaderboardBody.innerHTML =
                '<tr><td colspan="2" class="text-center text-muted py-4">No subject data yet.</td></tr>';
            return;
        }

        subjectLeaderboardBody.innerHTML = rows.map((row) => (
            `<tr>
                <td>${row.label}</td>
                <td class="text-end">${Number(row.average || 0).toFixed(1)}</td>
            </tr>`
        )).join('');
    }

    function renderStudentLeaderboard(rows) {
        if (!rows.length) {
            studentLeaderboardBody.innerHTML =
                '<tr><td colspan="2" class="text-center text-muted py-4">No student data yet.</td></tr>';
            return;
        }

        studentLeaderboardBody.innerHTML = rows.map((row) => (
            `<tr>
                <td>${row.label}</td>
                <td class="text-end">${Number(row.average || 0).toFixed(1)}</td>
            </tr>`
        )).join('');
    }

    function renderClassLeaderboard(rows) {
        if (!rows.length) {
            classLeaderboardBody.innerHTML =
                '<tr><td colspan="2" class="text-center text-muted py-4">No class data yet.</td></tr>';
            return;
        }

        classLeaderboardBody.innerHTML = rows.map((row) => (
            `<tr>
                <td>${row.label}</td>
                <td class="text-end">${Number(row.average || 0).toFixed(1)}</td>
            </tr>`
        )).join('');
    }

    function rebuildQuarterChart() {
        const canvas = document.getElementById('quarterTrendChart');
        if (!canvas || typeof Chart === 'undefined') {
            return;
        }

        if (charts.quarter) {
            charts.quarter.destroy();
        }

        const labels = state.quarterTrend.labels?.length ? state.quarterTrend.labels : ['No data'];
        const dataPoints = state.quarterTrend.averages?.length ? state.quarterTrend.averages : [0];

        charts.quarter = new Chart(canvas, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Average Grade',
                    data: dataPoints,
                    borderColor: 'rgba(13, 110, 253, 1)',
                    backgroundColor: 'rgba(13, 110, 253, 0.15)',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true,
                }, ],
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
                        suggestedMax: 100,
                    },
                },
            },
        });
    }

    function rebuildDistributionChart() {
        const canvas = document.getElementById('gradeDistributionChart');
        if (!canvas || typeof Chart === 'undefined') {
            return;
        }

        if (charts.distribution) {
            charts.distribution.destroy();
        }

        const labels = state.gradeDistribution.length ?
            state.gradeDistribution.map((item) => item.label) : ['No data'];
        const dataPoints = state.gradeDistribution.length ?
            state.gradeDistribution.map((item) => item.total || 0) : [0];

        charts.distribution = new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data: dataPoints,
                    backgroundColor: [
                        'rgba(13,110,253,0.8)',
                        'rgba(25,135,84,0.8)',
                        'rgba(255,193,7,0.8)',
                        'rgba(220,53,69,0.8)',
                        'rgba(111,66,193,0.8)',
                    ],
                    borderWidth: 0,
                }, ],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false,
                    },
                },
            },
        });
    }

    function rebuildGradeLevelChart() {
        const canvas = document.getElementById('gradeLevelChart');
        if (!canvas || typeof Chart === 'undefined') {
            return;
        }

        if (charts.gradeLevel) {
            charts.gradeLevel.destroy();
        }

        const labels = state.gradeLevelBreakdown.length ?
            state.gradeLevelBreakdown.map((item) => item.label) : ['No data'];
        const dataPoints = state.gradeLevelBreakdown.length ?
            state.gradeLevelBreakdown.map((item) => item.average || 0) : [0];

        charts.gradeLevel = new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Average Grade',
                    data: dataPoints,
                    backgroundColor: 'rgba(32, 201, 151, 0.7)',
                    borderRadius: 6,
                }, ],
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
                        suggestedMax: 100,
                    },
                },
            },
        });
    }
});
