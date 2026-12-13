/* =========================================================
   Admin realtime - polling ringan 4 detik (tanpa WebSocket/SSE)
   mode=full  : dashboard (statistik + chart + log suara)
   mode=badge : halaman lain (hanya badge pending)
   ========================================================= */
(function () {
    'use strict';

    if (window.__PASSMEKSA_REALTIME_STARTED__) {
        return;
    }
    window.__PASSMEKSA_REALTIME_STARTED__ = true;

    if (typeof window.fetch !== 'function') {
        return;
    }

    var mode = (document.body && document.body.dataset && document.body.dataset.realtime) || '';
    if (mode !== 'full' && mode !== 'badge') {
        return;
    }

    var endpoint = 'admin_stats.php?mode=' + mode;
    var BASE_DELAY = 4000;
    var MAX_DELAY = 32000;
    var TIMEOUT = 8000;
    var delay = BASE_DELAY;
    var timer = null;
    var controller = null;
    var running = false;

    function makeController() {
        if (typeof window.AbortController === 'function') {
            return new window.AbortController();
        }
        return { signal: undefined, abort: function () {} };
    }

    function applyPending(value) {
        var pending = Math.max(0, parseInt(value, 10) || 0);
        var badges = document.querySelectorAll('[data-pending-badge]');

        for (var i = 0; i < badges.length; i++) {
            var suffix = badges[i].getAttribute('data-pending-suffix') || '';
            badges[i].textContent = String(pending) + suffix;
            if (pending > 0) {
                badges[i].classList.remove('hidden');
            } else {
                badges[i].classList.add('hidden');
            }
        }
    }

    function makeElement(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    }

    function renderLogCards(logs) {
        var container = document.querySelector('[data-vote-log="cards"]');
        if (!container) {
            return;
        }

        container.textContent = '';

        if (logs.length === 0) {
            container.appendChild(makeElement('p', 'empty-state', 'Belum ada suara.'));
            return;
        }

        logs.forEach(function (log) {
            var card = makeElement('div', 'data-card');
            var head = makeElement('div', 'flex items-start justify-between gap-3');
            var identity = makeElement('div', 'min-w-0');

            identity.appendChild(makeElement('p', 'data-value truncate', log.nama));
            identity.appendChild(makeElement('p', 'data-label mt-1', 'Gen ' + log.generasi));

            head.appendChild(identity);
            head.appendChild(makeElement('span', 'badge badge-neutral shrink-0', log.waktu));

            var choice = makeElement('div', 'mt-3 border-t border-line pt-3');
            choice.appendChild(makeElement('p', 'data-label', 'Memilih'));
            choice.appendChild(makeElement('p', 'log-choice mt-0.5 text-sm', log.kandidat));

            card.appendChild(head);
            card.appendChild(choice);
            container.appendChild(card);
        });
    }

    function renderLogTable(logs) {
        var tbody = document.querySelector('[data-vote-log="table"]');
        if (!tbody) {
            return;
        }

        tbody.textContent = '';

        if (logs.length === 0) {
            var emptyRow = document.createElement('tr');
            var emptyCell = makeElement('td', 'empty-state', 'Belum ada suara.');
            emptyCell.colSpan = 3;
            emptyRow.appendChild(emptyCell);
            tbody.appendChild(emptyRow);
            return;
        }

        logs.forEach(function (log) {
            var row = document.createElement('tr');
            row.appendChild(makeElement('td', 'whitespace-nowrap text-xs text-muted', log.waktu));

            var nameCell = makeElement('td', 'font-semibold', log.nama + ' ');
            nameCell.appendChild(makeElement('span', 'log-gen', 'Gen ' + log.generasi));
            row.appendChild(nameCell);

            row.appendChild(makeElement('td', 'log-choice', log.kandidat));
            tbody.appendChild(row);
        });
    }

    function renderLogs(logs) {
        if (!Array.isArray(logs)) {
            return;
        }
        renderLogCards(logs);
        renderLogTable(logs);
    }

    function applyStat(name, value) {
        var element = document.querySelector('[data-stat="' + name + '"]');
        if (element) {
            element.textContent = String(value);
        }
    }

    function updateCharts(data) {
        var charts = window.PASSMEKSA_ADMIN_CHARTS || {};
        var voteChart = charts.vote;

        if (voteChart && Array.isArray(data.labels) && Array.isArray(data.votes) && voteChart.data.datasets[0]) {
            voteChart.data.labels = data.labels.slice();
            voteChart.data.datasets[0].data = data.votes.slice();
            voteChart.update('none');
        }

        var genChart = charts.gen;
        if (genChart && Array.isArray(data.genLabels) && Array.isArray(data.genVotes) && genChart.data.datasets[0]) {
            genChart.data.labels = data.genLabels.slice();
            genChart.data.datasets[0].data = data.genVotes.slice();
            genChart.update('none');

            var empty = document.getElementById('genEmpty');
            if (empty) {
                if (data.genLabels.length > 0) {
                    empty.classList.add('hidden');
                } else {
                    empty.classList.remove('hidden');
                }
            }
        }
    }

    function apply(data) {
        if (!data || typeof data !== 'object') {
            return;
        }

        if (typeof data.pending === 'number') {
            applyPending(data.pending);
        }

        if (mode !== 'full') {
            return;
        }

        if (typeof data.total_votes === 'number') {
            applyStat('total_votes', data.total_votes);
        }
        if (typeof data.candidates === 'number') {
            applyStat('candidates', data.candidates);
        }
        updateCharts(data);
        renderLogs(data.logs);
    }

    function stop() {
        running = false;
        if (timer !== null) {
            window.clearTimeout(timer);
            timer = null;
        }
        if (controller) {
            controller.abort();
            controller = null;
        }
    }

    function schedule() {
        if (!running) {
            return;
        }
        timer = window.setTimeout(fetchStats, delay);
    }

    function fetchStats() {
        timer = null;

        if (!running || document.visibilityState === 'hidden') {
            return;
        }

        var activeController = makeController();
        controller = activeController;

        var timeoutId = window.setTimeout(function () {
            activeController.abort();
        }, TIMEOUT);

        fetch(endpoint, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json' },
            signal: activeController.signal
        }).then(function (response) {
            // Sesi habis: init.php mengalihkan ke halaman login/beranda.
            // Jangan ikuti HTML hasil redirect sebagai JSON.
            if (response.redirected || response.status === 401 || response.status === 403) {
                stop();
                return null;
            }
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            var contentType = response.headers.get('content-type') || '';
            if (contentType.indexOf('application/json') === -1) {
                stop();
                return null;
            }

            return response.json();
        }).then(function (data) {
            if (data === null) {
                return;
            }
            apply(data);
            delay = BASE_DELAY;
        }).catch(function () {
            delay = Math.min(MAX_DELAY, delay * 2);
        }).then(function () {
            window.clearTimeout(timeoutId);
            if (controller === activeController) {
                controller = null;
            }
            schedule();
        });
    }

    function start() {
        if (running || document.visibilityState === 'hidden') {
            return;
        }
        running = true;
        delay = BASE_DELAY;
        fetchStats();
    }

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
            stop();
        } else {
            start();
        }
    });

    window.addEventListener('pagehide', stop);

    start();
})();
