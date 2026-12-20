/* =========================================================
   Hitung mundur jadwal pemilihan - Diklat 9 PASSMEKSA
   Memakai patokan jam server yang ditanam di halaman, lalu
   memuat ulang otomatis saat jadwal buka/tutup tiba.
   ========================================================= */
(function () {
    'use strict';

    var reloading = false;

    function reloadPage() {
        if (reloading) {
            return;
        }

        reloading = true;
        window.location.reload();
    }

    function pad2(value) {
        return value < 10 ? '0' + value : String(value);
    }

    function formatDuration(milliseconds) {
        var totalSeconds = Math.max(0, Math.ceil(milliseconds / 1000));
        var days = Math.floor(totalSeconds / 86400);
        var hours = Math.floor((totalSeconds % 86400) / 3600);
        var minutes = Math.floor((totalSeconds % 3600) / 60);
        var seconds = totalSeconds % 60;
        var clock = pad2(hours) + ':' + pad2(minutes) + ':' + pad2(seconds);

        return days > 0 ? days + ' hari ' + clock : clock;
    }

    function parseTimestamp(value) {
        var parsed = parseInt(value, 10);
        return isFinite(parsed) && parsed > 0 ? parsed : null;
    }

    var countdowns = document.querySelectorAll('[data-election-countdown]');

    Array.prototype.forEach.call(countdowns, function (countdown) {
        var clock = countdown.querySelector('[data-election-countdown-clock]');
        var target = parseTimestamp(countdown.getAttribute('data-target'));
        var serverNow = parseTimestamp(countdown.getAttribute('data-server-now'));

        if (!clock || target === null || serverNow === null) {
            return;
        }

        var skew = serverNow - Date.now();
        var due = false;

        function update() {
            if (due) {
                return;
            }

            var remaining = target - (Date.now() + skew);

            if (remaining <= 0) {
                due = true;
                clock.textContent = formatDuration(0);
                countdown.classList.add('is-due');
                window.clearInterval(timer);
                reloadPage();
                return;
            }

            clock.textContent = formatDuration(remaining);
        }

        var timer = window.setInterval(update, 250);
        update();
    });

    var refreshMarkers = document.querySelectorAll('[data-election-auto-refresh]');

    Array.prototype.forEach.call(refreshMarkers, function (marker) {
        var target = parseTimestamp(marker.getAttribute('data-target'));
        var serverNow = parseTimestamp(marker.getAttribute('data-server-now'));

        if (target === null || serverNow === null) {
            return;
        }

        var skew = serverNow - Date.now();
        var timer = null;
        var done = false;

        function schedule(delay) {
            timer = window.setTimeout(check, delay);
        }

        function check() {
            if (done) {
                return;
            }

            var remaining = target - (Date.now() + skew);

            if (remaining <= 0) {
                done = true;
                if (timer !== null) {
                    window.clearTimeout(timer);
                }
                reloadPage();
                return;
            }

            schedule(Math.min(remaining + 50, 60000));
        }

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden && !done) {
                if (timer !== null) {
                    window.clearTimeout(timer);
                }
                check();
            }
        });

        check();
    });
})();
