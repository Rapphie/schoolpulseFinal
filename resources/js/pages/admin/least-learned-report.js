import '../../lib/chart';

// Admin least-learned report: mastery-rate chart.
//
// Page state is rendered by the Blade view as a JSON blob
// (#least-learned-report-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('least-learned-report-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', function() {
    feather.replace();

    if (pageData.hasChartData) {
        // Initialize Chart with real data
        const ctx = document.getElementById('llcChart').getContext('2d');

        const labels = pageData.labels;
        const studentsWrong = pageData.studentsWrong;
        const totalStudents = pageData.totalStudents;

        // Calculate mastery rates
        const masteryRates = studentsWrong.map(wrong => {
            return ((totalStudents - wrong) / totalStudents * 100).toFixed(1);
        });

        // Determine colors based on mastery rate
        const backgroundColors = masteryRates.map(rate => {
            if (rate >= 75) return 'rgba(28, 200, 138, 0.8)';
            if (rate >= 50) return 'rgba(246, 194, 62, 0.8)';
            return 'rgba(231, 74, 59, 0.8)';
        });

        const borderColors = masteryRates.map(rate => {
            if (rate >= 75) return 'rgb(28, 200, 138)';
            if (rate >= 50) return 'rgb(246, 194, 62)';
            return 'rgb(231, 74, 59)';
        });

        const llcChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Mastery Rate (%)',
                    data: masteryRates,
                    backgroundColor: backgroundColors,
                    borderColor: borderColors,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: {
                            display: true,
                            text: 'Mastery Rate (%)'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Category'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.raw + '% mastery rate';
                            }
                        }
                    }
                }
            }
        });
    }
});
