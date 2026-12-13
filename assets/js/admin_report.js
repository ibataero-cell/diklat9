/* =========================================================
   Laporan pemilihan - grafik statis untuk layar dan cetak
   ========================================================= */
(function () {
    'use strict';

    var dataElement = document.getElementById('reportChartData');

    if (!dataElement || typeof window.Chart === 'undefined') {
        return;
    }

    var data;

    try {
        data = JSON.parse(dataElement.textContent);
    } catch (error) {
        return;
    }

    var font = "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif";
    var palette = ['#214779', '#c9a45c', '#2f5f9e', '#b08a3e', '#143459', '#7d5f1f'];
    var charts = [];

    function gridOptions() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#0d2340',
                    titleFont: { family: font, size: 11 },
                    bodyFont: { family: font, size: 11 },
                    padding: 10,
                    cornerRadius: 8
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: 'rgba(20, 32, 51, 0.08)' },
                    ticks: { color: '#5f6f88', font: { family: font, size: 10 }, precision: 0 }
                },
                y: {
                    grid: { display: false },
                    ticks: { color: '#5f6f88', font: { family: font, size: 10 } }
                }
            }
        };
    }

    var voteCanvas = document.getElementById('reportVoteChart');

    if (voteCanvas) {
        var voteOptions = gridOptions();
        voteOptions.indexAxis = 'y';
        voteOptions.scales = {
            x: {
                beginAtZero: true,
                grid: { color: 'rgba(20, 32, 51, 0.08)' },
                ticks: { color: '#5f6f88', font: { family: font, size: 10 }, precision: 0 }
            },
            y: {
                grid: { display: false },
                ticks: { color: '#30455f', font: { family: font, size: 10 } }
            }
        };

        charts.push(new window.Chart(voteCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: data.candidateLabels || [],
                datasets: [{
                    label: 'Suara',
                    data: data.candidateVotes || [],
                    backgroundColor: palette,
                    borderRadius: 4,
                    maxBarThickness: 34
                }]
            },
            options: voteOptions
        }));
    }

    var genCanvas = document.getElementById('reportGenChart');

    if (genCanvas) {
        charts.push(new window.Chart(genCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: data.generationLabels || [],
                datasets: [
                    {
                        label: 'Terdaftar',
                        data: data.generationRegistered || [],
                        backgroundColor: '#d8cdb8',
                        borderRadius: 4,
                        maxBarThickness: 26
                    },
                    {
                        label: 'Sudah memilih',
                        data: data.generationVoted || [],
                        backgroundColor: '#214779',
                        borderRadius: 4,
                        maxBarThickness: 26
                    }
                ]
            },
            options: (function () {
                var options = gridOptions();
                options.plugins.legend = {
                    display: true,
                    position: 'bottom',
                    labels: {
                        color: '#5f6f88',
                        font: { family: font, size: 10 },
                        boxWidth: 9,
                        boxHeight: 9,
                        padding: 12
                    }
                };
                return options;
            })()
        }));
    }

    var timelineCanvas = document.getElementById('reportTimelineChart');

    if (timelineCanvas) {
        charts.push(new window.Chart(timelineCanvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: data.timelineLabels || [],
                datasets: [{
                    label: 'Suara masuk',
                    data: data.timelineVotes || [],
                    borderColor: '#214779',
                    backgroundColor: 'rgba(33, 71, 121, 0.12)',
                    fill: true,
                    tension: 0.28,
                    pointRadius: 3,
                    pointBackgroundColor: '#c9a45c',
                    pointBorderColor: '#214779',
                    pointBorderWidth: 1.5
                }]
            },
            options: (function () {
                var options = gridOptions();
                options.plugins.legend = { display: false };
                options.scales.x.grid = { display: false };
                return options;
            })()
        }));
    }

    function resizeCharts() {
        charts.forEach(function (chart) {
            chart.resize();
            chart.update('none');
        });
    }

    window.addEventListener('beforeprint', function () {
        resizeCharts();
    });

    window.addEventListener('afterprint', function () {
        resizeCharts();
    });
})();
