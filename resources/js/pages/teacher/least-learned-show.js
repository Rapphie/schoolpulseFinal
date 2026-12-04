import '../../lib/chart';

const pageData = JSON.parse(document.getElementById('least-learned-show-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('categoryMasteryChart');
    if (!ctx) {
        return;
    }
    const labels = pageData.labels;
    const dataset = pageData.dataset;
    const backgroundColors = dataset.map(value => value > 50 ? 'rgba(231, 74, 59, 0.8)' :
        'rgba(28, 200, 138, 0.8)');
    const borderColors = backgroundColors.map(color => color.replace('0.8', '1'));

    new Chart(ctx.getContext('2d'), {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: '% of students who struggled',
                data: dataset,
                backgroundColor: backgroundColors,
                borderColor: borderColors,
                borderWidth: 1,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        callback: value => `${value}%`
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: ctx => `${ctx.raw}% of students answered incorrectly`
                    }
                }
            }
        }
    });

    if (window.feather) {
        feather.replace();
    }
});
