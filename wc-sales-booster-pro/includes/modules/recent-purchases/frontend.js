/**
 * Recent Purchases — popup notifications.
 */
(function () {
    'use strict';

    var KEY = 'wsb_rp_shown';

    function init() {
        var el = document.querySelector('[data-wsb-module="recent_purchases"]');
        if (!el) return;

        var cfg;
        try { cfg = JSON.parse(el.getAttribute('data-wsb-config') || '{}'); } catch (e) { return; }

        var purchases = cfg.purchases || [];
        var interval  = cfg.rotationInterval || 8000;
        var maxShow   = cfg.maxPerSession || 5;
        var duration  = cfg.displayDuration || 5000;
        var delay     = cfg.initialDelay || 3000;
        var showImg   = cfg.showImage !== false;
        var showTime  = cfg.showTime !== false;
        var showClose = cfg.showClose !== false;
        var tpl       = cfg.messageTemplate || '{name} from {city} bought {product}';
        var timeFmt   = cfg.timeFormats || {};
        var fmtJustNow = timeFmt.just_now || 'just now';
        var fmtSecs    = timeFmt.seconds || '{n} seconds ago';
        var fmtMins    = timeFmt.minutes || '{n} minutes ago';
        var fmtHours   = timeFmt.hours || '{n} hours ago';
        var fmtDays    = timeFmt.days || '{n} days ago';

        function formatTimeAgo(secsAgo) {
            if (secsAgo < 10) return fmtJustNow;
            if (secsAgo < 60) return fmtSecs.replace('{n}', secsAgo);
            var mins = Math.floor(secsAgo / 60);
            if (mins < 60) return fmtMins.replace('{n}', mins);
            var hrs = Math.floor(secsAgo / 3600);
            if (hrs < 24) return fmtHours.replace('{n}', hrs);
            var days = Math.floor(secsAgo / 86400);
            return fmtDays.replace('{n}', days);
        }

        if (!purchases.length) return;

        var shown = parseInt(sessionStorage.getItem(KEY) || '0', 10);
        if (shown >= maxShow) return;

        var card   = el.querySelector('.wsb-recent-purchases__notification');
        var thumb  = el.querySelector('.wsb-recent-purchases__thumb');
        var imgBox = el.querySelector('.wsb-recent-purchases__image');
        var textEl = el.querySelector('.wsb-recent-purchases__text');
        var timeEl = el.querySelector('.wsb-recent-purchases__time');
        var close  = el.querySelector('.wsb-recent-purchases__close');
        if (!card || !textEl) return;

        // Hide image/time/close based on config.
        if (!showImg && imgBox) imgBox.style.display = 'none';
        if (!showTime && timeEl) timeEl.style.display = 'none';
        if (!showClose && close) close.style.display = 'none';

        var idx = 0, hideT, nextT, dead = false;

        function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

        function show(p) {
            if (dead) return;
            shown = parseInt(sessionStorage.getItem(KEY) || '0', 10);
            if (shown >= maxShow) { stop(); return; }

            // Build message from template.
            var msg = tpl
                .replace('{name}', '<strong>' + esc(p.name || '') + '</strong>')
                .replace('{city}', esc(p.city || ''))
                .replace('{product}', '<strong>' + esc(p.product_name || '') + '</strong>');

            textEl.innerHTML = msg;
            if (thumb && showImg) { thumb.src = p.image_url || ''; thumb.alt = p.product_name || ''; }
            if (timeEl && showTime) timeEl.textContent = formatTimeAgo(p.seconds_ago || 0);

            el.style.display = '';
            el.classList.remove('wsb-recent-purchases--hiding');
            void card.offsetHeight;
            el.classList.add('wsb-recent-purchases--visible');

            shown++;
            sessionStorage.setItem(KEY, String(shown));

            clearTimeout(hideT);
            hideT = setTimeout(hide, duration);
        }

        function hide() {
            el.classList.remove('wsb-recent-purchases--visible');
            el.classList.add('wsb-recent-purchases--hiding');
        }

        function next() {
            idx = (idx + 1) % purchases.length;
            if (shown >= maxShow) { stop(); return; }
            nextT = setTimeout(function () { show(purchases[idx]); }, interval);
        }

        function stop() { clearTimeout(hideT); clearTimeout(nextT); dead = true; }

        card.addEventListener('transitionend', function (e) {
            if (e.propertyName === 'transform' && el.classList.contains('wsb-recent-purchases--hiding')) {
                el.classList.remove('wsb-recent-purchases--hiding');
                next();
            }
        });

        if (close) close.addEventListener('click', function () { dead = true; hide(); stop(); });

        setTimeout(function () { show(purchases[0]); }, delay);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
