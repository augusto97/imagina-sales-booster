/**
 * Flash Sale Scheduler — Frontend countdown.
 */
(function () {
    'use strict';

    function pad(n) { return String(n).padStart(2, '0'); }

    function initBanner(el) {
        var endTime = el.getAttribute('data-end-time');
        if (!endTime) return;

        var endMs = new Date(endTime).getTime();
        if (isNaN(endMs)) return;

        var hoursEl = el.querySelector('[data-wsb-fs-hours]');
        var minsEl = el.querySelector('[data-wsb-fs-minutes]');
        var secsEl = el.querySelector('[data-wsb-fs-seconds]');

        if (!hoursEl || !minsEl || !secsEl) return;

        function tick() {
            var diff = endMs - Date.now();
            if (diff <= 0) {
                hoursEl.textContent = '00';
                minsEl.textContent = '00';
                secsEl.textContent = '00';
                var countdown = el.querySelector('[data-wsb-fs-countdown]');
                if (countdown) {
                    var endedText = el.getAttribute('data-ended-text') || 'This deal has ended!';
                    countdown.innerHTML = '<span style="font-weight:700;color:inherit;">' + endedText + '</span>';
                }
                return;
            }

            var totalSecs = Math.floor(diff / 1000);
            var h = Math.floor(totalSecs / 3600);
            var m = Math.floor((totalSecs % 3600) / 60);
            var s = totalSecs % 60;

            hoursEl.textContent = pad(h);
            minsEl.textContent = pad(m);
            secsEl.textContent = pad(s);

            setTimeout(tick, 1000);
        }

        tick();
    }

    var banners = document.querySelectorAll('.wsb-flash-sale');
    banners.forEach(initBanner);
})();
