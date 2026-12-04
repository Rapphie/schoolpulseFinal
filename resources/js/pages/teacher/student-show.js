import '../../lib/chart';

// Teacher student profile: section-history table and attendance trend chart.
//
// Page state is rendered by the Blade view as a JSON blob
// (#student-show-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('student-show-page-data')?.textContent || '{}');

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

document.addEventListener('DOMContentLoaded', function() {
    if (typeof feather !== 'undefined') {
        feather.replace();
    }
});

if (Array.isArray(pageData.attendanceTrend) && pageData.attendanceTrend.length > 0) {
    document.addEventListener('DOMContentLoaded', function() {
        const allData = pageData.attendanceTrend;
        let chartInstance = null;

        function renderChart(days) {
            const filtered = allData.slice(-days);
            const labels = filtered.map(d => {
                const date = new Date(d.date);
                return date.toLocaleDateString('en-US', {
                    month: 'short',
                    day: 'numeric'
                });
            });

            const config = {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                            label: 'Present',
                            data: filtered.map(d => d.present),
                            borderColor: '#198754',
                            backgroundColor: 'rgba(25, 135, 84, 0.1)',
                            fill: true,
                            tension: 0.3
                        },
                        {
                            label: 'Late',
                            data: filtered.map(d => d.late),
                            borderColor: '#ffc107',
                            backgroundColor: 'rgba(255, 193, 7, 0.1)',
                            fill: true,
                            tension: 0.3
                        },
                        {
                            label: 'Absent',
                            data: filtered.map(d => d.absent),
                            borderColor: '#dc3545',
                            backgroundColor: 'rgba(220, 53, 69, 0.1)',
                            fill: true,
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1,
                                precision: 0
                            }
                        }
                    }
                }
            };

            if (chartInstance) {
                chartInstance.destroy();
            }

            const ctx = document.getElementById('attendanceTrendChart');
            if (ctx) {
                chartInstance = new Chart(ctx, config);
            }
        }

        renderChart(7);

        document.querySelectorAll('.attendance-range-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.attendance-range-btn').forEach(b => b
                    .classList.remove('active'));
                this.classList.add('active');
                renderChart(parseInt(this.dataset.days));
            });
        });
    });
}
