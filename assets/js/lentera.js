/* =========================================================
   Lentera Diklat IX - interaksi halaman publik
   Token slip, cap "Sah", dan parallax maskot yang terbatas.
   ========================================================= */
(function () {
    'use strict';

    var tokenInput = document.getElementById('token');
    var tokenSlip = document.getElementById('token-slip');

    if (tokenInput && tokenSlip) {
        var syncToken = function () {
            var clean = tokenInput.value.toUpperCase().replace(/[^0-9A-F]/g, '').slice(0, 10);

            if (tokenInput.value !== clean) {
                tokenInput.value = clean;
            }

            tokenSlip.classList.toggle('is-ready', clean.length === 10);
        };

        tokenInput.addEventListener('input', syncToken);
        tokenInput.addEventListener('blur', syncToken);
        syncToken();
    }

    var hero = document.querySelector('.hero-lentera');
    var portrait = document.querySelector('.hero-portrait');

    if (hero && portrait && window.matchMedia) {
        var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
        var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

        if (finePointer.matches && !reducedMotion.matches) {
            var frameRequest = 0;

            hero.addEventListener('pointermove', function (event) {
                if (frameRequest) {
                    return;
                }

                frameRequest = window.requestAnimationFrame(function () {
                    var box = hero.getBoundingClientRect();
                    var offset = ((event.clientX - box.left) / box.width) - 0.5;
                    var tilt = Math.max(-1.2, Math.min(1.2, offset * 2.4));

                    portrait.style.setProperty('--tilt', tilt.toFixed(2) + 'deg');
                    frameRequest = 0;
                });
            });

            var resetTilt = function () {
                if (frameRequest) {
                    window.cancelAnimationFrame(frameRequest);
                    frameRequest = 0;
                }

                portrait.style.setProperty('--tilt', '0deg');
            };

            hero.addEventListener('pointerleave', resetTilt);
            hero.addEventListener('pointercancel', resetTilt);
        }
    }

    var tokenJump = document.querySelector('a[href="#token-slip"]');

    if (tokenJump && tokenInput) {
        tokenJump.addEventListener('click', function () {
            window.setTimeout(function () {
                tokenInput.focus({ preventScroll: true });
            }, 420);
        });
    }
})();
