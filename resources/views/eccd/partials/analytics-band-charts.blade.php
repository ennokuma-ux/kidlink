{
    const bands = @json($eccdBands);
    const palette = ['#ff8555', '#ffca3a', '#1982c4', '#6fa51c', '#583d7c'];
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
                datasets: (bands.scaled ?? []).map((band, index) => ({ ...band, backgroundColor: palette[index % palette.length] }))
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
                    backgroundColor: palette
                }]
            },
            options
        });
    }
}
