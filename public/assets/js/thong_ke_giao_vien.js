
function createCompetencyChart(elementId, labels, values, colors) {
    const canvas = document.getElementById(elementId);

    if (!canvas) {
        return;
    }

    if (typeof Chart === 'undefined') {
        canvas.parentElement.innerHTML = `
            <div class="alert alert-warning">
                Không thể tải thư viện Chart.js.
                Vui lòng kiểm tra kết nối Internet hoặc CDN.
            </div>
        `;
        return;
    }

    if (!values || values.length === 0) {
        return;
    }

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: colors,
                borderWidth: 2,
                borderColor: '#ffffff',
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        font: {
                            size: 13,
                            family: 'Segoe UI'
                        },
                        padding: 18
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.raw + ' bài';
                        }
                    }
                }
            },
            cutout: '60%'
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const config = document.getElementById('stats-chart-data');

    if (!config) {
        return;
    }

    try {
        createCompetencyChart(
            'officialChart',
            JSON.parse(config.dataset.officialLabels),
            JSON.parse(config.dataset.officialData),
            JSON.parse(config.dataset.officialColors)
        );

        createCompetencyChart(
            'analysisChart',
            JSON.parse(config.dataset.analysisLabels),
            JSON.parse(config.dataset.analysisData),
            JSON.parse(config.dataset.analysisColors)
        );
    } catch (error) {
        console.error('Lỗi tải dữ liệu biểu đồ:', error);
    }
});
