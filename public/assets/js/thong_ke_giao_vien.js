
/**
 * Khởi tạo biểu đồ phân bố năng lực.
 */
function createCompetencyChart(elementId, labels, values, colors) {
    const canvas = document.getElementById(elementId);

    if (!canvas || !Array.isArray(values) || values.length === 0) {
        return;
    }

    if (typeof Chart === 'undefined') {
        const container = canvas.parentElement;

        if (container) {
            container.innerHTML = `
                <div class="alert alert-warning mb-0">
                    Không thể tải thư viện Chart.js.
                    Vui lòng kiểm tra kết nối Internet hoặc CDN.
                </div>
            `;
        }

        return;
    }

    const chartLabels = Array.isArray(labels) ? labels : [];
    const chartColors = Array.isArray(colors) ? colors : [];

    const total = values.reduce(
        (sum, value) => sum + (Number(value) || 0),
        0
    );

    new Chart(canvas, {
        type: 'doughnut',

        data: {
            labels: chartLabels,

            datasets: [{
                data: values,
                backgroundColor: chartColors,
                borderColor: '#ffffff',
                borderWidth: 4,
                hoverBorderWidth: 4,
                hoverOffset: 7,
                borderRadius: 5,
                spacing: 2
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '67%',

            animation: {
                duration: 850,
                easing: 'easeOutQuart'
            },

            plugins: {
                legend: {
                    position: window.innerWidth < 576 ? 'bottom' : 'right',
                    align: 'center',

                    labels: {
                        usePointStyle: true,
                        pointStyle: 'circle',
                        boxWidth: 8,
                        boxHeight: 8,
                        padding: 17,
                        color: '#69667f',

                        font: {
                            size: 11,
                            family: "'Be Vietnam Pro', 'Segoe UI', sans-serif",
                            weight: '500'
                        }
                    }
                },

                tooltip: {
                    backgroundColor: '#302b58',

                    titleFont: {
                        family: "'Be Vietnam Pro', 'Segoe UI', sans-serif",
                        weight: '700'
                    },

                    bodyFont: {
                        family: "'Be Vietnam Pro', 'Segoe UI', sans-serif"
                    },

                    padding: 12,
                    cornerRadius: 9,
                    displayColors: true,

                    callbacks: {
                        label: function(context) {
                            const value = Number(context.raw) || 0;

                            const percent = total > 0
                                ? ((value / total) * 100).toFixed(1)
                                : '0.0';

                            return ` ${context.label}: ${value} bài (${percent}%)`;
                        }
                    }
                }
            }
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
            JSON.parse(config.dataset.officialLabels || '[]'),
            JSON.parse(config.dataset.officialData || '[]'),
            JSON.parse(config.dataset.officialColors || '[]')
        );

        createCompetencyChart(
            'analysisChart',
            JSON.parse(config.dataset.analysisLabels || '[]'),
            JSON.parse(config.dataset.analysisData || '[]'),
            JSON.parse(config.dataset.analysisColors || '[]')
        );

    } catch (error) {
        console.error('Lỗi tải dữ liệu biểu đồ thống kê:', error);
    }
});
