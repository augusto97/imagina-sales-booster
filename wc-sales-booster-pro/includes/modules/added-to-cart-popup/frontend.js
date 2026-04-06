/**
 * Added to Cart Popup — Frontend JS
 *
 * Does NOT intercept form.cart submit — lets WooCommerce handle it
 * natively (POST → page reload). Detects successful add via URL
 * parameter and WC notice, then opens popup.
 */
( function () {
    'use strict';

    var popup          = null;
    var config         = {};
    var autoCloseTimer = null;
    var previousFocus  = null;

    function parseConfig() {
        popup = document.querySelector( '[data-wsb-atc-popup]' );
        if ( ! popup ) return false;
        try { config = JSON.parse( popup.dataset.wsbAtcConfig || '{}' ); } catch ( e ) { config = {}; }
        return true;
    }

    /* ── Show / Hide ── */

    function showPopup() {
        updateFloatingCart();
        if ( ! popup ) return;

        previousFocus = document.activeElement;
        popup.removeAttribute( 'hidden' );
        void popup.offsetWidth;

        popup.classList.add( 'wsb-atc-popup--active' );
        popup.setAttribute( 'aria-hidden', 'false' );
        document.body.style.overflow = 'hidden';

        var closeBtn = popup.querySelector( '[data-wsb-atc-close]' );
        if ( closeBtn ) setTimeout( function () { closeBtn.focus(); }, 100 );

        startAutoClose();
        fetchCartItems();
    }

    function hidePopup() {
        if ( ! popup ) return;
        popup.classList.remove( 'wsb-atc-popup--active' );
        popup.setAttribute( 'aria-hidden', 'true' );
        document.body.style.overflow = '';
        stopAutoClose();
        if ( previousFocus && typeof previousFocus.focus === 'function' ) previousFocus.focus();
        setTimeout( function () {
            if ( ! popup.classList.contains( 'wsb-atc-popup--active' ) ) popup.setAttribute( 'hidden', '' );
        }, 350 );
    }

    /* ── Load all cart items via AJAX ── */

    function fetchCartItems() {
        var ajaxUrl = ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) ? wsbData.ajaxUrl : '/wp-admin/admin-ajax.php';

        var fd = new FormData();
        fd.append( 'action', 'wsb_mini_cart' );

        fetch( ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
            .then( function ( r ) { return r.json(); } )
            .then( function ( res ) {
                if ( ! res.success || ! res.data ) return;
                var d = res.data;

                // Update subtotal + count.
                var subtotalEl = popup.querySelector( '[data-wsb-atc-subtotal]' );
                if ( subtotalEl ) subtotalEl.textContent = d.subtotal || '';
                var countEl = popup.querySelector( '[data-wsb-atc-count]' );
                if ( countEl ) countEl.textContent = '(' + ( d.count || 0 ) + ')';

                // Replace product section with all cart items.
                var productEl = popup.querySelector( '.wsb-atc-popup__product' );
                if ( productEl && d.items && d.items.length > 0 ) {
                    var container = document.createElement( 'div' );
                    container.className = 'wsb-atc-popup__cart-items';
                    container.style.maxHeight = '240px';
                    container.style.overflowY = 'auto';

                    d.items.forEach( function ( item ) {
                        var row = document.createElement( 'div' );
                        row.className = 'wsb-atc-popup__product';
                        row.innerHTML =
                            ( item.image ? '<div class="wsb-atc-popup__image"><img class="wsb-atc-popup__img" src="' + item.image + '" alt="" /></div>' : '' ) +
                            '<div class="wsb-atc-popup__details">' +
                                '<h4 class="wsb-atc-popup__name">' + item.name + ( item.qty > 1 ? ' <span style="color:#6B7280;font-weight:400">×' + item.qty + '</span>' : '' ) + '</h4>' +
                                '<span class="wsb-atc-popup__price">' + item.subtotal + '</span>' +
                            '</div>';
                        container.appendChild( row );
                    } );

                    productEl.parentNode.replaceChild( container, productEl );
                }
            } )
            .catch( function () {} );
    }

    /* ── Auto-close ── */

    function startAutoClose() {
        var duration = ( config.autoClose || 0 ) * 1000;
        if ( ! duration || ! config.showAutoClose ) return;
        var bar = popup.querySelector( '[data-wsb-atc-progress]' );
        if ( bar ) {
            bar.style.transition = 'none'; bar.style.transform = 'scaleX(1)'; void bar.offsetWidth;
            bar.style.transition = 'transform ' + duration + 'ms linear';
            bar.classList.add( 'wsb-atc-popup__progress-bar--running' );
        }
        autoCloseTimer = setTimeout( hidePopup, duration );
    }

    function stopAutoClose() {
        if ( autoCloseTimer ) { clearTimeout( autoCloseTimer ); autoCloseTimer = null; }
        var bar = popup ? popup.querySelector( '[data-wsb-atc-progress]' ) : null;
        if ( bar ) {
            bar.classList.remove( 'wsb-atc-popup__progress-bar--running' );
            bar.style.transition = 'none'; bar.style.transform = 'scaleX(1)';
        }
    }

    /* ── Focus trap ── */

    function trapFocus( e ) {
        if ( ! popup || ! popup.classList.contains( 'wsb-atc-popup--active' ) ) return;
        if ( e.key !== 'Tab' ) return;
        var focusable = popup.querySelectorAll( 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])' );
        if ( ! focusable.length ) return;
        var first = focusable[0], last = focusable[ focusable.length - 1 ];
        if ( e.shiftKey ) { if ( document.activeElement === first ) { e.preventDefault(); last.focus(); } }
        else { if ( document.activeElement === last ) { e.preventDefault(); first.focus(); } }
    }

    /* ── Detect product just added (after WC page reload) ── */

    function checkJustAdded() {
        var params = new URLSearchParams( window.location.search );
        if ( params.has( 'added-to-cart' ) ) {
            showPopup();
            return;
        }
        // Fallback: check for WC success notice.
        if ( document.querySelector( '.woocommerce-message' ) ) {
            showPopup();
        }
    }

    /* ── Bind events ── */

    function bindEvents() {
        if ( ! popup ) return;

        // Close.
        var closeBtn = popup.querySelector( '[data-wsb-atc-close]' );
        if ( closeBtn ) closeBtn.addEventListener( 'click', hidePopup );

        var overlay = popup.querySelector( '[data-wsb-atc-overlay]' );
        if ( overlay ) overlay.addEventListener( 'click', hidePopup );

        var contBtn = popup.querySelector( '[data-wsb-atc-continue]' );
        if ( contBtn ) contBtn.addEventListener( 'click', hidePopup );

        document.addEventListener( 'keydown', function ( e ) {
            if ( e.key === 'Escape' && popup.classList.contains( 'wsb-atc-popup--active' ) ) hidePopup();
        } );

        document.addEventListener( 'keydown', trapFocus );

        var content = popup.querySelector( '.wsb-atc-popup__content' );
        if ( content ) {
            content.addEventListener( 'mouseenter', stopAutoClose );
            content.addEventListener( 'mouseleave', function () {
                if ( popup.classList.contains( 'wsb-atc-popup--active' ) ) startAutoClose();
            } );
        }

        // Detect if product was just added (WC reloads page after form submit).
        checkJustAdded();

        // Floating cart button.
        var floatBtn = document.querySelector( '[data-wsb-atc-float-btn]' );
        if ( floatBtn ) {
            floatBtn.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                var floatEl = floatBtn.closest( '[data-wsb-atc-float]' );
                var action  = floatEl ? floatEl.dataset.wsbFloatAction : 'open_popup';
                var cartUrl = floatEl ? floatEl.dataset.wsbCartUrl : '';
                if ( action === 'open_popup' ) showPopup();
                else if ( action === 'cart_page' && cartUrl ) window.location.href = cartUrl;
            } );
        }

        // WooCommerce jQuery 'added_to_cart' event (archive pages with AJAX).
        if ( window.jQuery ) {
            window.jQuery( document.body ).on( 'added_to_cart', function () { showPopup(); } );
        }
    }

    /* ── Floating Cart Button ── */

    function updateFloatingCart() {
        var floatEl = document.querySelector( '[data-wsb-atc-float]' );
        if ( ! floatEl ) return;

        floatEl.classList.remove( 'wsb-atc-float--hidden' );
        floatEl.classList.add( 'wsb-atc-float--bounce' );
        setTimeout( function () { floatEl.classList.remove( 'wsb-atc-float--bounce' ); }, 500 );

        var ajaxUrl = ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) ? wsbData.ajaxUrl : '/wp-admin/admin-ajax.php';
        var fd = new FormData();
        fd.append( 'action', 'wsb_mini_cart' );

        fetch( ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
            .then( function ( r ) { return r.json(); } )
            .then( function ( res ) {
                if ( res && res.success && res.data ) {
                    var countEl = floatEl.querySelector( '[data-wsb-atc-float-count]' );
                    if ( countEl ) countEl.textContent = res.data.count || '0';
                    if ( ( res.data.count || 0 ) <= 0 ) floatEl.classList.add( 'wsb-atc-float--hidden' );
                }
            } )
            .catch( function () {} );
    }

    /* ── Init ── */

    function init() {
        if ( ! parseConfig() ) return;
        bindEvents();
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
