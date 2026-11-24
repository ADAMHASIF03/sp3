const bandColour = (v) =>
    v >= 4 ? '#2E7D46' : v >= 3 ? '#C9862B' : '#B03038';

const valueLabels = {
    id: 'valueLabels',
    afterDatasetsDraw(chart) {
        const { ctx } = chart;
        chart.getDatasetMeta(0).data.forEach((bar, i) => {
            const v = chart.data.datasets[0].data[i];
            if (v == null) return;
            ctx.save();
            ctx.fillStyle = bandColour(v);
            ctx.font = '600 13px "IBM Plex Sans", sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(v.toFixed(1), bar.x, bar.y - 8);
            ctx.restore();
        });
    }
};

const barTrack = {
    id: 'barTrack',
    beforeDatasetsDraw(chart, args, opts) {
        const { ctx, chartArea } = chart;
        if (!chartArea) return;
        const h = chartArea.bottom - chartArea.top;
        chart.getDatasetMeta(0).data.forEach((bar) => {
            const w = bar.width;
            const x = bar.x - w / 2;
            ctx.save();
            ctx.fillStyle = opts.color;
            ctx.beginPath();
            if (ctx.roundRect) {
                ctx.roundRect(x, chartArea.top, w, h, 8);
            } else {
                ctx.rect(x, chartArea.top, w, h);
            }
            ctx.fill();
            ctx.restore();
        });
    }
};

let questionsChartInstance = null;

const renderQuestionsChart = () => {
    const canvas = document.getElementById('questionsChart');
    if (!canvas) return;

    const data = @js($evaluationSummary);
    if (!data?.length) return;
    if (!data.some(d => Number(d.total_responses) > 0)) return;

    if (questionsChartInstance) questionsChartInstance.destroy();

    const scores = data.map(d => parseFloat(d.avg_score));
    const dark   = document.documentElement.classList.contains('dark');
    const text   = dark ? '#d4d4d4' : '#7A7A78';
    const grid   = dark ? 'rgba(255,255,255,0.16)' : 'rgba(17,24,39,0.14)';
    const track  = dark ? 'rgba(255,255,255,0.05)' : 'rgba(17,24,39,0.035)';

    questionsChartInstance = new Chart(canvas.getContext('2d'), {
        type: 'bar',
        plugins: [barTrack, valueLabels],
        data: {
            labels: data.map(d => `Q${d.order_no}`),
            datasets: [{
                data: scores,
                backgroundColor: scores.map(bandColour),
                borderWidth: 0,
                // Wider bars with rounded tops (pill-like); the track behind
                // each bar uses the same radius.
                borderRadius: { topLeft: 8, topRight: 8 },
                borderSkipped: 'bottom',
                barPercentage: 0.75,
                categoryPercentage: 0.85,
                maxBarThickness: 72,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { top: 24 } },
            plugins: {
                legend: { display: false },
                barTrack: { color: track },
                tooltip: {
                    backgroundColor: '#1C3557',
                    padding: 10,
                    displayColors: false,
                    callbacks: {
                        title: (c) => `Question ${data[c[0].dataIndex].order_no}`,
                        label: (c) => `Average ${c.parsed.y.toFixed(2)} / 5.00`,
                        afterLabel: (c) => `${data[c.dataIndex].total_responses} responses`,
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 5,
                    ticks: { stepSize: 1, color: text, font: { size: 12 }, padding: 8 },
                    grid: {
                        color: grid,
                        lineWidth: 1.5,
                        drawTicks: false,
                        drawOnChartArea: true,
                    },
                    border: { display: false },
                },
                x: {
                    offset: true,
                    ticks: { color: text, font: { size: 12, weight: '600' }, padding: 6 },
                    grid: {
                        display: true,
                        color: grid,
                        lineWidth: 1.5,
                        offset: true,
                        drawTicks: false,
                        drawOnChartArea: true,
                    },
                    border: { display: true, color: grid, width: 1.5 },
                }
            },
            animation: { duration: 500, easing: 'easeOutQuart' },
        }
    });
};

renderQuestionsChart();
