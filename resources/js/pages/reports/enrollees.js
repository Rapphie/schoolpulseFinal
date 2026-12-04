import '../../lib/chart';

const pageData = JSON.parse(document.getElementById('enrollees-report-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', () => {
    const analyticsUrl = pageData.analyticsUrl;
    const exportUrl = pageData.exportUrl;
    const schoolYearSelect = document.getElementById('schoolYearSelect');
    const gradeFilter = document.getElementById('gradeFilter');
    const loader = document.getElementById('analyticsLoader');
    const viewingYearName = document.getElementById('viewingYearName');
    const totalStudentsCount = document.getElementById('totalStudentsCount');
    const totalSectionsCount = document.getElementById('totalSectionsCount');
    const averagePerSection = document.getElementById('averagePerSection');
    const largestSection = document.getElementById('largestSection');
    const gradeSummaryContainer = document.getElementById('gradeSummaryContainer');
    const sectionsTableBody = document.getElementById('sectionsTableBody');
    const exportLink = document.getElementById('enrolleesExportLink');

    const charts = {
        monthly: buildLineChart(document.getElementById('monthlyTrendChart'), pageData.monthlyTrend),
        grade: buildDoughnutChart(document.getElementById('gradeDistributionChart'), pageData.gradeChartData),
        section: buildBarChart(document.getElementById('sectionDistributionChart'), pageData.classChartData)
    };

    const analyticsState = pageData.analyticsState;

    updateSummaryCards(analyticsState);
    renderGradeSummary(analyticsState.sectionsByGrade);
    renderSectionsTable(analyticsState.sectionsByGrade);
    updateExportLink();

    schoolYearSelect.addEventListener('change', handleFilterChange);
    gradeFilter.addEventListener('change', handleFilterChange);

    function handleFilterChange() {
        updateExportLink();
        updateCardLinks();
        fetchAnalytics();
    }

    async function fetchAnalytics() {
        const params = new URLSearchParams();
        if (schoolYearSelect.value) {
            params.append('school_year_id', schoolYearSelect.value);
        }
        if (schoolYearSelect.value) {
            params.append('school_year_id', schoolYearSelect.value);
        }
        if (gradeFilter.value) {
            params.append('grade', gradeFilter.value);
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
                throw new Error('Unable to fetch analytics data.');
            }

            const payload = await response.json();

            analyticsState.sectionsByGrade = payload.sectionsByGrade || [];
            analyticsState.classChartData = payload.classChartData || {
                labels: [],
                totals: [],
                colors: [],
            };
            analyticsState.gradeChartData = payload.gradeChartData || {
                labels: [],
                totals: [],
                colors: [],
            };
            analyticsState.monthlyTrend = payload.monthlyTrend || {
                labels: [],
                totals: [],
            };
            analyticsState.totalStudents = payload.totalStudents || 0;
            analyticsState.totalSections = payload.totalSections || 0;
            analyticsState.averagePerSection = payload.averagePerSection || 0;
            analyticsState.largestSection = payload.largestSection || 0;

            updateSummaryCards(analyticsState);
            renderGradeSummary(analyticsState.sectionsByGrade);
            renderSectionsTable(analyticsState.sectionsByGrade);
            updateChart(charts.monthly, analyticsState.monthlyTrend.labels, analyticsState.monthlyTrend
                .totals);
            updateChart(
                charts.grade,
                analyticsState.gradeChartData.labels,
                analyticsState.gradeChartData.totals,
                analyticsState.gradeChartData.colors,
            );
            updateChart(
                charts.section,
                analyticsState.classChartData.labels,
                analyticsState.classChartData.totals,
                analyticsState.classChartData.colors,
            );

            if (payload.schoolYearLabel) {
                viewingYearName.textContent = payload.schoolYearLabel;
            }
        } catch (error) {
            console.error(error);
            alert('Unable to refresh analytics data. Please try again.');
        } finally {
            toggleLoading(false);
        }
    }

    function toggleLoading(isLoading) {
        loader.classList.toggle('d-none', !isLoading);
        schoolYearSelect.disabled = isLoading;
        gradeFilter.disabled = isLoading;
    }

    function updateSummaryCards(state) {
        totalStudentsCount.textContent = Number(state.totalStudents).toLocaleString();
        totalSectionsCount.textContent = Number(state.totalSections).toLocaleString();
        averagePerSection.textContent = Number(state.averagePerSection).toLocaleString(undefined, {
            minimumFractionDigits: 1,
            maximumFractionDigits: 1,
        });
        largestSection.textContent = Number(state.largestSection).toLocaleString();
    }

    function renderGradeSummary(groups) {
        if (!gradeSummaryContainer) return;

        if (!groups || groups.length === 0) {
            gradeSummaryContainer.innerHTML =
                '<div class="text-muted text-center py-4">No enrollment data for the selected filters.</div>';
            return;
        }

        const cards = groups
            .map((group) => {
                return `
                    <div class="border rounded p-3 mb-3" data-grade="${group.grade ?? ''}">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">${group.label}</h6>
                                <small class="text-muted">Sections: ${group.section_count}</small>
                            </div>
                            <span class="badge" style="background-color: ${group.color};">
                                ${group.total_students} students
                            </span>
                        </div>
                        <div class="mt-2 d-flex justify-content-between small text-muted">
                            <span>Avg / section</span>
                            <span>${group.average_per_section}</span>
                        </div>
                    </div>`;
            })
            .join('');

        gradeSummaryContainer.innerHTML = cards;
    }

    function renderSectionsTable(groups) {
        if (!sectionsTableBody) return;
        const rows = [];

        (groups || []).forEach((group) => {
            (group.sections || []).forEach((section) => {
                rows.push(`
                    <tr>
                        <td>${group.label}</td>
                        <td>${section.name}</td>
                        <td>${section.students}</td>
                        <td>${section.percentage}%</td>
                    </tr>`);
            });
        });

        sectionsTableBody.innerHTML = rows.length ?
            rows.join('') :
            '<tr><td colspan="4" class="text-center text-muted py-4">No enrollment data for the selected filters.</td></tr>';
    }

    function buildLineChart(canvas, dataset) {
        return new Chart(canvas, {
            type: 'line',
            data: {
                labels: dataset.labels || [],
                datasets: [{
                    label: 'Enrollees',
                    data: dataset.totals || [],
                    borderColor: 'rgba(13,110,253,0.9)',
                    backgroundColor: 'rgba(13,110,253,0.15)',
                    pointBackgroundColor: 'rgba(13,110,253,1)',
                    pointRadius: 4,
                    tension: 0.3,
                    fill: true,
                }, ],
            },
            options: {
                maintainAspectRatio: false,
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

    function buildDoughnutChart(canvas, dataset) {
        return new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: dataset.labels || [],
                datasets: [{
                    data: dataset.totals || [],
                    backgroundColor: dataset.colors || [],
                    borderWidth: 1,
                }, ],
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

    function buildBarChart(canvas, dataset) {
        return new Chart(canvas, {
            type: 'bar',
            data: {
                labels: dataset.labels || [],
                datasets: [{
                    label: 'Students',
                    data: dataset.totals || [],
                    backgroundColor: dataset.colors || 'rgba(13,110,253,0.7)',
                    borderWidth: 0,
                }, ],
            },
            options: {
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                        },
                    },
                    x: {
                        ticks: {
                            autoSkip: false,
                        },
                    },
                },
                plugins: {
                    legend: {
                        display: false
                    },
                },
            },
        });
    }

    function updateChart(chart, labels, totals, colors) {
        if (!chart) return;
        chart.data.labels = labels || [];
        chart.data.datasets[0].data = totals || [];
        if (colors && chart.config.type !== 'line') {
            chart.data.datasets[0].backgroundColor = colors;
        }
        chart.update();
    }

    function updateExportLink() {
        if (!exportLink) return;
        const params = new URLSearchParams();
        if (gradeFilter.value) {
            params.append('grade', gradeFilter.value);
        }
        exportLink.href = params.toString() ? `${exportUrl}?${params.toString()}` : exportUrl;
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
            if (gradeFilter.value) {
                params.append('grade', gradeFilter.value);
            }

            const baseUrl = detailBaseUrl.replace('__TYPE__', type);
            link.href = params.toString() ? `${baseUrl}?${params.toString()}` : baseUrl;
        });
    }
});
