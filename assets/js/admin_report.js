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

    function voteConfig() {
        var options = gridOptions();
        options.indexAxis = 'y';
        options.scales = {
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

        return {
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
            options: options
        };
    }

    function generationConfig() {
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

        return {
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
            options: options
        };
    }

    function timelineConfig() {
        var options = gridOptions();
        options.plugins.legend = { display: false };
        options.scales.x.grid = { display: false };

        return {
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
            options: options
        };
    }

    function mountChart(id, config, isPrint) {
        var canvas = document.getElementById(id);

        if (!canvas) {
            return;
        }

        if (isPrint) {
            config.options.responsive = false;
            config.options.maintainAspectRatio = false;
            config.options.animation = false;
            config.options.devicePixelRatio = 3;
        }

        try {
            new window.Chart(canvas.getContext('2d'), config);
        } catch (error) {
            // Biarkan grafik lain tetap tampil jika satu kanvas gagal dibuat.
        }
    }

    mountChart('reportVoteChart', voteConfig(), false);
    mountChart('reportVoteChartPrint', voteConfig(), true);
    mountChart('reportGenChart', generationConfig(), false);
    mountChart('reportGenChartPrint', generationConfig(), true);
    mountChart('reportTimelineChart', timelineConfig(), false);
    mountChart('reportTimelineChartPrint', timelineConfig(), true);
})();
