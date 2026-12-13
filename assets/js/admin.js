/* =========================================================
   Admin dashboard - chart dan modal edit kandidat
   ========================================================= */
(function () {
    'use strict';

    var dataElement = document.getElementById('adminChartData');
    var chartFont = "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif";

    function initCharts() {
        if (!dataElement || typeof window.Chart === 'undefined') {
            return;
        }

        var data;

        try {
            data = JSON.parse(dataElement.textContent);
        } catch (error) {
            return;
        }

        window.PASSMEKSA_ADMIN_CHARTS = window.PASSMEKSA_ADMIN_CHARTS || {};

        var barCanvas = document.getElementById('voteChart');

        if (barCanvas) {
            window.PASSMEKSA_ADMIN_CHARTS.vote = new window.Chart(barCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: data.labels || [],
                    datasets: [{
                        label: 'Suara',
                        data: data.votes || [],
                        backgroundColor: ['#214779', '#c9a45c', '#2f5f9e', '#b08a3e', '#143459'],
                        borderRadius: 7,
                        maxBarThickness: 46
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0d2340',
                            titleFont: { family: chartFont, size: 11 },
                            bodyFont: { family: chartFont, size: 11 },
                            padding: 10,
                            cornerRadius: 8
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(20, 32, 51, 0.07)' },
                            ticks: { color: '#5f6f88', font: { family: chartFont, size: 9 }, precision: 0 }
                        },
                        x: {
                            grid: { display: false },
                            ticks: {
                                color: '#5f6f88',
                                font: { family: chartFont, size: 9 },
                                maxRotation: 30,
                                minRotation: 0
                            }
                        }
                    }
                }
            });
        }

        var genCanvas = document.getElementById('genChart');

        if (genCanvas) {
            window.PASSMEKSA_ADMIN_CHARTS.gen = new window.Chart(genCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: data.genLabels,
                    datasets: [{
                        data: data.genVotes || [],
                        backgroundColor: ['#214779', '#c9a45c', '#2f5f9e', '#b08a3e', '#143459'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: '#5f6f88',
                                font: { family: chartFont, size: 9 },
                                boxWidth: 9,
                                boxHeight: 9,
                                padding: 9
                            }
                        },
                        tooltip: {
                            backgroundColor: '#0d2340',
                            titleFont: { family: chartFont, size: 11 },
                            bodyFont: { family: chartFont, size: 11 },
                            padding: 10,
                            cornerRadius: 8
                        }
                    },
                    cutout: '70%'
                }
            });
        }
    }

    initCharts();

    var editModal = document.getElementById('editModal');
    var editBox = document.getElementById('editModalBox');

    if (!editModal || !editBox) {
        return;
    }

    window.openEditModal = function (data) {
        document.getElementById('edit_id').value = data.id;
        document.getElementById('edit_nama').value = data.nama;
        document.getElementById('edit_wakil').value = data.nama_wakil;
        document.getElementById('edit_visi').value = data.visi;
        document.getElementById('edit_misi').value = data.misi;

        editModal.classList.remove('hidden');
        editModal.classList.add('flex');
        document.body.classList.add('modal-open');

        setTimeout(function () {
            editModal.classList.remove('opacity-0');
            editBox.classList.remove('scale-90');
            editBox.classList.add('scale-100');
        }, 10);
    };

    window.closeEditModal = function () {
        editModal.classList.add('opacity-0');
        editBox.classList.remove('scale-100');
        editBox.classList.add('scale-90');

        setTimeout(function () {
            editModal.classList.add('hidden');
            editModal.classList.remove('flex');
            document.body.classList.remove('modal-open');
        }, 300);
    };
})();
