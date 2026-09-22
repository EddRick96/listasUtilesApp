document.addEventListener('DOMContentLoaded', function () {
    const chartCanvas = document.getElementById('itemsChart');
    const filterSelect = document.getElementById('filterCursoDashboard');
    let chartInstance = null;

    if (!chartCanvas) return;

    function renderChart(labels, entregados, esperados) {
        const ctx = chartCanvas.getContext('2d');
        
        if (chartInstance) {
            chartInstance.destroy();
        }

        chartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Cantidad Entregada',
                        data: entregados,
                        backgroundColor: 'rgba(13, 110, 253, 0.75)',
                        borderColor: '#0d6efd',
                        borderWidth: 1,
                        borderRadius: 5
                    },
                    {
                        label: 'Cantidad Esperada',
                        data: esperados,
                        backgroundColor: 'rgba(108, 117, 125, 0.3)',
                        borderColor: '#6c757d',
                        borderWidth: 1,
                        borderRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }

    function loadMetrics(cursoId = 0) {
        const url = `${window.BASE_URL || '.'}/index.php?page=api_metrics&curso_id=${cursoId}`;

        fetch(url)
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data) {
                    const labels = res.data.map(item => item.nombre_item);
                    const entregados = res.data.map(item => parseInt(item.total_entregado) || 0);
                    const esperados = res.data.map(item => parseInt(item.total_esperado) || 0);
                    renderChart(labels, entregados, esperados);
                }
            })
            .catch(err => console.error('Error al cargar datos del dashboard:', err));
    }

    if (filterSelect) {
        filterSelect.addEventListener('change', function () {
            loadMetrics(this.value);
        });
    }

    // Carga inicial (Total Global)
    loadMetrics(0);
});