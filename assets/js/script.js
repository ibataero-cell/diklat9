/* =========================================================
   Shared UI helpers - Diklat 9 PASSMEKSA
   Modal konfirmasi generik untuk halaman admin.
   ========================================================= */
(function () {
    'use strict';

    var modal = document.getElementById('customModal');
    var box = document.getElementById('modalBox');
    var confirmBtn = document.getElementById('modalConfirmBtn');
    var modalIcon = document.getElementById('modalIcon');
    var pendingForm = null;

    if (!modal || !box || !confirmBtn) {
        return;
    }

    var baseButtonClass = 'btn flex-1';

    window.showModal = function (formId, title, desc, type) {
        pendingForm = document.getElementById(formId);

        document.getElementById('modalTitle').innerText = title;
        document.getElementById('modalDesc').innerText = desc;

        if (type === 'red') {
            confirmBtn.className = baseButtonClass + ' btn-danger';
            if (modalIcon) {
                modalIcon.innerText = modal.dataset.iconRed || '!';
            }
        } else {
            var color = modal.dataset.confirmColor || 'navy';
            confirmBtn.className = baseButtonClass + (color === 'emerald' || color === 'green' ? ' btn-success' : ' btn-primary');
            if (modalIcon) {
                modalIcon.innerText = modal.dataset.iconDefault || '?';
            }
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('modal-open');

        setTimeout(function () {
            modal.classList.remove('opacity-0');
            box.classList.remove('scale-90');
            box.classList.add('scale-100');
        }, 10);
    };

    window.submitConfirmedForm = function () {
        if (pendingForm) {
            pendingForm.submit();
        }
    };

    window.closeModal = function () {
        pendingForm = null;
        modal.classList.add('opacity-0');
        box.classList.remove('scale-100');
        box.classList.add('scale-90');

        setTimeout(function () {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('modal-open');
        }, 300);
    };
})();
