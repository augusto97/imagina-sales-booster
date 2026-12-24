/**
 * Flash Sale Scheduler — Frontend countdown.
 */
(function () {
    'use strict';

    function pad(n) { return String(n).padStart(2, '0'); }

    /* Variations with different discounts: the figure of the chosen one. */
    function followVariations(el) {
        var each, note = el.querySelector('[data-wsb-fs-savings]');
        try { each = JSON.parse(el.getAttribute('data-savings') || 'null'); } catch (e) { each = null; }
        var form = document.querySelector('form.variations_form');
        if (!each || !note || !form || !window.jQuery) return;
        var upTo = note.textContent;
        window.jQuery(form)
            .on('found_variation', function (e, v) {
                var n = each[v.variation_id];
                note.textContent = (el.getAttribute('data-savings-text') || '').replace('{percent}', n);
                note.hidden = !n;
            })
            .on('reset_data', function () { note.textContent = upTo; note.hidden = false; });
    }

    function initBanner(el) {
        followVariations(el);
        var endTime = el.getAttribute('data-end-time');
        if (!endTime) return;

        var endMs = new Date(endTime).getTime();
        if (isNaN(endMs)) return;

        var daysWrap = el.querySelector('[data-wsb-fs-days]');
        var daysNum  = el.querySelector('[data-wsb-fs-days-num]');
        var hoursEl  = el.querySelector('[data-wsb-fs-hours]');
        var minsEl   = el.querySelector('[data-wsb-fs-minutes]');
        var secsEl   = el.querySelector('[data-wsb-fs-seconds]');

        if (!hoursEl || !minsEl || !secsEl) return;

        function tick() {
            var diff = endMs - Date.now();
            if (diff <= 0) {
                var countdown = el.querySelector('[data-wsb-fs-countdown]');
                if (countdown) {
                    var endedText = el.getAttribute('data-ended-text') || 'This deal has ended!';
                    var ended = document.createElement('span');
                    ended.className = 'wsb-flash-sale__ended';
                    ended.textContent = endedText;
                    countdown.textContent = '';
                    countdown.appendChild(ended);
                }
                return;
            }

            var totalSecs = Math.floor(diff / 1000);
            var days = Math.floor(totalSecs / 86400);
            var h = Math.floor((totalSecs % 86400) / 3600);
            var m = Math.floor((totalSecs % 3600) / 60);
            var s = totalSecs % 60;

            // Show/hide days unit
            if (daysWrap && daysNum) {
                if (days > 0) {
                    daysWrap.style.display = '';
                    daysNum.textContent = days;
                } else {
                    daysWrap.style.display = 'none';
                }
            }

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
