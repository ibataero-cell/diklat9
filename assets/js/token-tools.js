/* =========================================================
   Token tools - Diklat 9 PASSMEKSA
   Tombol salin token untuk admin dan tombol tempel token
   untuk pemilih. Mendukung clipboard API maupun fallback.
   ========================================================= */
(function () {
    'use strict';

    function extractToken(raw) {
        var text = String(raw == null ? '' : raw).toUpperCase();
        var match = text.match(/\b[A-F0-9]{10}\b/);

        if (match) {
            return match[0];
        }

        var cleaned = text.replace(/[^A-F0-9]/g, '');
        return cleaned.length === 10 ? cleaned : '';
    }

    function legacyCopy(text) {
        return new Promise(function (resolve, reject) {
            var area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', 'readonly');
            area.style.position = 'fixed';
            area.style.top = '-1000px';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            area.setSelectionRange(0, text.length);

            var ok = false;
            try {
                ok = document.execCommand('copy');
            } catch (error) {
                ok = false;
            }

            document.body.removeChild(area);
            if (ok) {
                resolve();
            } else {
                reject(new Error('copy-failed'));
            }
        });
    }

    function copyText(text) {
        if (window.isSecureContext && navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            return navigator.clipboard.writeText(text).catch(function () {
                return legacyCopy(text);
            });
        }

        return legacyCopy(text);
    }

    function setCopyLabel(button, label, copied) {
        var text = button.querySelector('[data-copy-label]');
        if (text) {
            text.textContent = label;
        }
        button.classList.toggle('is-copied', copied);
    }

    Array.prototype.forEach.call(document.querySelectorAll('[data-copy-token]'), function (button) {
        button.addEventListener('click', function () {
            var token = button.getAttribute('data-copy-token') || '';
            if (!token) {
                return;
            }

            copyText(token).then(function () {
                setCopyLabel(button, 'Tersalin', true);
                window.clearTimeout(button._copyTimer);
                button._copyTimer = window.setTimeout(function () {
                    setCopyLabel(button, 'Salin', false);
                }, 1800);
            }).catch(function () {
                setCopyLabel(button, 'Gagal', false);
                window.clearTimeout(button._copyTimer);
                button._copyTimer = window.setTimeout(function () {
                    setCopyLabel(button, 'Salin', false);
                }, 1800);
            });
        });
    });

    var input = document.getElementById('token');
    var pasteButton = document.querySelector('[data-token-paste]');

    if (!input || !pasteButton) {
        return;
    }

    var note = document.querySelector('[data-token-paste-note]');

    function showNote(message, isError) {
        if (!note) {
            return;
        }
        note.textContent = message;
        note.hidden = false;
        note.classList.toggle('is-error', Boolean(isError));
    }

    function applyToken(raw) {
        var token = extractToken(raw);

        if (!token) {
            showNote('Clipboard tidak berisi token 10 karakter. Salin ulang kode dari WhatsApp.', true);
            input.focus();
            return;
        }

        input.value = token;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        showNote('Token ditempel. Periksa lalu tekan Masuk.', false);
        input.focus();
    }

    pasteButton.addEventListener('click', function () {
        if (!window.isSecureContext || !navigator.clipboard || typeof navigator.clipboard.readText !== 'function') {
            showNote('Tempel otomatis tidak tersedia di browser atau koneksi ini. Tekan lama token di WhatsApp, pilih Salin, lalu tempel manual di kolom ini.', true);
            input.focus();
            return;
        }

        navigator.clipboard.readText().then(applyToken).catch(function () {
            showNote('Izin clipboard ditolak. Tekan lama token di WhatsApp, pilih Salin, lalu tempel manual di kolom ini.', true);
            input.focus();
        });
    });

    input.addEventListener('paste', function (event) {
        var raw = event.clipboardData ? event.clipboardData.getData('text') : '';
        var token = extractToken(raw);

        if (!token) {
            return;
        }

        event.preventDefault();
        input.value = token;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        showNote('Token ditempel. Periksa lalu tekan Masuk.', false);
    });
})();
