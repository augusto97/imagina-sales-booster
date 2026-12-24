/**
 * Recent Purchases — popup notifications.
 *
 * - "x minutes ago" is computed from each purchase's timestamp at display
 *   time (pages served from a cache stay correct).
 * - Per browser session: a maximum number of popups, closing stops them on
 *   every page, and the rotation continues where the previous page left off.
 */
(function () {
    'use strict';

    var KEY_SHOWN  = 'wsb_rp_shown';
    var KEY_CLOSED = 'wsb_rp_closed';
    var KEY_INDEX  = 'wsb_rp_index';

    // sessionStorage throws in some private modes: degrade to "no memory".
    function sget(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }
    function sset(k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} }

    function init() {
        var el = document.querySelector('[data-wsb-module="recent_purchases"]');
        if (!el) return;

        var cfg;
        try { cfg = JSON.parse(el.getAttribute('data-wsb-config') || '{}'); } catch (e) { return; }

        var purchases = cfg.purchases || [];
        if (!purchases.length || sget(KEY_CLOSED)) return;
        if (cfg.showMobile === false && window.matchMedia('(max-width: 600px)').matches) return;

        var interval  = cfg.rotationInterval || 8000;
        var maxShow   = cfg.maxPerSession || 5;
        var duration  = cfg.displayDuration || 5000;
        var delay     = cfg.initialDelay || 3000;
        var showImg   = cfg.showImage !== false;
        var showTime  = cfg.showTime !== false;
        var showClose = cfg.showClose !== false;
        var tpl       = cfg.messageTemplate || '{name} from {city} bought {product}';
        var tplNoCity = cfg.messageNoCity || '{name} bought {product}';
        var t         = cfg.timeFormats || {};

        // Server clock vs. browser clock (a wrong device clock must not turn
        // "5 minutes ago" into "3 days ago"). Only trusted when the page is
        // fresh: a cached page's "now" is old, so skip larger gaps.
        var skew = cfg.now ? (Date.now() / 1000 - cfg.now) : 0;
        if (Math.abs(skew) > 600) skew = 0;

        function plural(one, many, n) {
            return (n === 1 && one ? one : many || '').replace('{n}', n);
        }

        function timeAgo(p) {
            var secs = p.ts ? Math.max(0, Math.round(Date.now() / 1000 - skew - p.ts)) : (p.seconds_ago || 0);
            if (secs < 10) return t.just_now || 'just now';
            if (secs < 60) return (t.seconds || '{n} seconds ago').replace('{n}', secs);
            var mins = Math.floor(secs / 60);
            if (mins < 60) return plural(t.minute, t.minutes || '{n} minutes ago', mins);
            var hrs = Math.floor(secs / 3600);
            if (hrs < 24) return plural(t.hour, t.hours || '{n} hours ago', hrs);
            return plural(t.day, t.days || '{n} days ago', Math.floor(secs / 86400));
        }

        var shown = parseInt(sget(KEY_SHOWN) || '0', 10);
        if (shown >= maxShow) return;

        var card   = el.querySelector('.wsb-recent-purchases__notification');
        var thumb  = el.querySelector('.wsb-recent-purchases__thumb');
        var imgBox = el.querySelector('.wsb-recent-purchases__image');
        var textEl = el.querySelector('.wsb-recent-purchases__text');
        var timeEl = el.querySelector('.wsb-recent-purchases__time');
        var close  = el.querySelector('.wsb-recent-purchases__close');
        var verified = el.querySelector('[data-wsb-rp-verified]');
        if (!card || !textEl) return;

        if (!showImg && imgBox) imgBox.style.display = 'none';
        if (!showTime && timeEl) timeEl.style.display = 'none';
        if (!showClose && close) close.style.display = 'none';

        // Continue the rotation from the previous page.
        var idx = (parseInt(sget(KEY_INDEX) || '0', 10) || 0) % purchases.length;
        var hideT, nextT, dead = false;

        function strong(text) {
            var b = document.createElement('strong');
            b.textContent = text;
            return b;
        }

        // The product's name; its link covers the whole notification (CSS).
        function product(p) {
            // (No link on the product's own page.)
            if (cfg.linkProduct === false || !/^https?:/.test(p.url || '') || String(p.pid) === el.getAttribute('data-wsb-product')) return strong(p.product_name || '');
            var a = document.createElement('a');
            a.className = 'wsb-recent-purchases__link';
            a.href = p.url;
            a.appendChild(strong(p.product_name || ''));
            return a;
        }

        // Template → DOM (names and products are customer/store data: never HTML).
        function render(p) {
            var text = (p.city ? tpl : tplNoCity);
            textEl.textContent = '';
            text.split(/(\{name\}|\{city\}|\{product\})/).forEach(function (part) {
                if (part === '{name}') textEl.appendChild(strong(p.name || ''));
                else if (part === '{product}') textEl.appendChild(product(p));
                else if (part === '{city}') textEl.appendChild(document.createTextNode(p.city || ''));
                else if (part) textEl.appendChild(document.createTextNode(part));
            });
        }

        function coversBuyButton() {
            var a = card.getBoundingClientRect();
            return Array.prototype.some.call(document.querySelectorAll('form.cart button[type="submit"], form.cart .single_add_to_cart_button, #place_order, .checkout-button'), function (btn) {
                var b = btn.getBoundingClientRect();
                return b.width && a.left < b.right && b.left < a.right && a.top - 12 < b.bottom && b.top < a.bottom + 12;
            });
        }

        function show(p) {
            if (dead) return;
            shown = parseInt(sget(KEY_SHOWN) || '0', 10);
            if (shown >= maxShow || sget(KEY_CLOSED)) { stop(); return; }

            // Never over the button the shopper is about to press: wait for the
            // page to scroll, without using up one of the popups.
            el.style.display = '';
            render(p);
            if (coversBuyButton()) {
                el.style.display = 'none';
                nextT = setTimeout(function () { show(p); }, 2500);
                return;
            }
            if (thumb && showImg) { thumb.src = p.image_url || ''; thumb.alt = ''; }
            // Only real orders are "verified".
            if (verified) verified.hidden = !p.real;
            if (timeEl && showTime) timeEl.textContent = timeAgo(p);

            el.classList.remove('wsb-recent-purchases--hiding');
            void card.offsetHeight;
            el.classList.add('wsb-recent-purchases--visible');

            shown++;
            sset(KEY_SHOWN, String(shown));
            sset(KEY_INDEX, String((idx + 1) % purchases.length));

            clearTimeout(hideT);
            hideT = setTimeout(hide, duration);
        }

        function hide() {
            el.classList.remove('wsb-recent-purchases--visible');
            el.classList.add('wsb-recent-purchases--hiding');
            // Normally the end of the slide-out animation moves on; with
            // "reduce motion" there is no animation and no such event.
            clearTimeout(hideT);
            hideT = setTimeout(settled, 700);
        }

        function settled() {
            if (!el.classList.contains('wsb-recent-purchases--hiding')) return;
            clearTimeout(hideT);
            el.classList.remove('wsb-recent-purchases--hiding');
            next();
        }

        // Time to read it: hovering or focusing the notification keeps it.
        function hold() { if (el.classList.contains('wsb-recent-purchases--visible')) clearTimeout(hideT); }
        function release() {
            if (dead || !el.classList.contains('wsb-recent-purchases--visible')) return;
            clearTimeout(hideT);
            hideT = setTimeout(hide, 1500);
        }
        card.addEventListener('mouseenter', hold);
        card.addEventListener('mouseleave', release);
        card.addEventListener('focusin', hold);
        card.addEventListener('focusout', release);

        // Scrolling brought the buy button under it: step aside.
        var checking = false;
        window.addEventListener('scroll', function () {
            if (checking || dead || !el.classList.contains('wsb-recent-purchases--visible')) return;
            checking = true;
            requestAnimationFrame(function () {
                checking = false;
                if (el.classList.contains('wsb-recent-purchases--visible') && coversBuyButton()) hide();
            });
        }, { passive: true });

        function next() {
            idx = (idx + 1) % purchases.length;
            if (shown >= maxShow || dead) { stop(); return; }
            nextT = setTimeout(function () { show(purchases[idx]); }, interval);
        }

        function stop() { clearTimeout(hideT); clearTimeout(nextT); dead = true; }

        card.addEventListener('transitionend', function (e) {
            if (e.propertyName === 'transform') settled();
        });

        if (close) close.addEventListener('click', function () {
            // Closed by the shopper: no more popups this session, on any page.
            sset(KEY_CLOSED, '1');
            stop();
            hide();
        });

        setTimeout(function () { show(purchases[idx]); }, delay);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
