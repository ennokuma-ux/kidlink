{
    const bands = @json($eccdBands);
    const options = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    };
    const scaledCanvas = document.getElementById('eccdScaledBandChart');
    if (scaledCanvas) {
        new Chart(scaledCanvas, {
            type: 'bar',
            data: {
                labels: bands.domains ?? [],
                datasets: (bands.scaled ?? []).map(band => ({ label: band.label, data: band.data, backgroundColor: band.color }))
            },
            options: { ...options, scales: { x: { stacked: true }, y: { ...options.scales.y, stacked: true } } }
        });
    }

    const standardCanvas = document.getElementById('eccdStandardBandChart');
    if (standardCanvas) {
        new Chart(standardCanvas, {
            type: 'bar',
            data: {
                labels: Object.keys(bands.standard ?? {}),
                datasets: [{
                    label: @json(__('expert.child_count')),
                    data: Object.values(bands.standard ?? {}),
                    backgroundColor: Object.values(bands.standardColors ?? {})
                }]
            },
            options
        });
    }
}
