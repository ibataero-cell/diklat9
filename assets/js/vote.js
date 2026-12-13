/* =========================================================
   Halaman bilik suara - fingerprint, modal, dan visi/misi
   ========================================================= */
(function () {
    'use strict';

    var deviceInput = document.getElementById('devid');

    if (deviceInput) {
        if (typeof window.FingerprintJS !== 'undefined') {
            (async function () {
                try {
                    var fp = await window.FingerprintJS.load();
                    var result = await fp.get();
                    deviceInput.value = result.visitorId;
                } catch (error) {
                    deviceInput.value = 'unknown';
                }
            })();
        } else {
            deviceInput.value = 'unknown';
        }
    }

    var form = document.getElementById('voteForm');
    var modal = document.getElementById('voteModal');
    var content = document.getElementById('voteModalContent');

    if (form && modal && content) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('modal-open');

            setTimeout(function () {
                modal.classList.remove('opacity-0');
                content.classList.remove('scale-90');
                content.classList.add('scale-100');
            }, 10);
        });
    }

    window.closeVoteModal = function () {
        if (!modal || !content) {
            return;
        }

        modal.classList.add('opacity-0');
        content.classList.remove('scale-100');
        content.classList.add('scale-90');

        setTimeout(function () {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('modal-open');
        }, 300);
    };

    window.toggleVisi = function (elementId) {
        var target = document.getElementById(elementId);
        var icon = document.getElementById('icon-' + elementId);

        if (!target || !icon) {
            return;
        }

        if (target.classList.contains('hidden')) {
            target.classList.remove('hidden');
            icon.style.transform = 'rotate(180deg)';
        } else {
            target.classList.add('hidden');
            icon.style.transform = 'rotate(0deg)';
        }
    };
})();
