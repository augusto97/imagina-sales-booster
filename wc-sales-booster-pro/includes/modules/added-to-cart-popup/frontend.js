/**
 * Added to Cart Popup — Frontend JS
 *
 * Two separate flows:
 * 1. Add to Cart button: intercepts form, AJAX POST, shows popup (no reload)
 * 2. Floating cart button: opens popup with current cart items via AJAX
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
        if ( bar ) { bar.classList.remove( 'wsb-atc-popup__progress-bar--running' ); bar.style.transition = 'none'; bar.style.transform = 'scaleX(1)'; }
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

    /* ═══════════════════════════════════════════════════
       FLOW 1: Add to Cart → AJAX → Show Popup (no reload)
       This is the ORIGINAL flow that worked.
       ═══════════════════════════════════════════════════ */

    function interceptFormSubmit() {
        var form = document.querySelector( 'form.cart' );
        if ( ! form ) return;

        // External/affiliate products use a GET form that leaves the store.
        if ( ( form.getAttribute( 'method' ) || 'get' ).toLowerCase() !== 'post' ) return;

        // A simple product carries its ID only on the submit button
        // (name="add-to-cart"), which FormData( form ) leaves out.
        function ensureProductField( target, btn ) {
            if ( target.querySelector( '[name="add-to-cart"]:not(button)' ) ) return;
            var hidden = document.createElement( 'input' );
            hidden.type = 'hidden';
            hidden.name = 'add-to-cart';
            hidden.value = btn && btn.value ? btn.value : '';
            target.appendChild( hidden );
        }

        function nativeSubmit( btn ) {
            var newForm = form.cloneNode( true );
            form.parentNode.replaceChild( newForm, form );
            ensureProductField( newForm, btn );
            newForm.submit();
        }

        form.addEventListener( 'submit', function ( e ) {
            var btn = e.submitter || form.querySelector( '.single_add_to_cart_button' );
            if ( ! btn ) return;
            if ( btn.classList.contains( 'disabled' ) || btn.hasAttribute( 'disabled' ) ) return;

            e.preventDefault();
            btn.classList.add( 'loading' );

            var fd = new FormData( form );
            if ( ! fd.has( 'add-to-cart' ) && btn.name === 'add-to-cart' && btn.value ) {
                fd.append( 'add-to-cart', btn.value );
            }

            fetch( window.location.href, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
            } )
            .then( function ( response ) {
                if ( ! response.ok ) throw new Error( 'Failed' );
                return response.text();
            } )
            .then( function ( html ) {
                // WooCommerce refused the item (stock, required options…):
                // submit normally so the shopper sees WooCommerce's own notice.
                if ( html.indexOf( 'woocommerce-error' ) !== -1 || html.indexOf( 'notice-banner is-error' ) !== -1 ) throw new Error( 'Rejected' );

                btn.classList.remove( 'loading' );
                btn.classList.add( 'added' );

                // Refresh WC cart fragments (mini-cart widgets).
                if ( window.jQuery ) {
                    window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
                }

                // Let other modules react (e.g. a clipped coupon now applies).
                document.dispatchEvent( new CustomEvent( 'wsb:cart-updated' ) );

                // Update floating cart button.
                updateFloatingCart();

                // Show the popup.
                showPopup();

                // Update subtotal in popup.
                fetchCartSubtotal();

                setTimeout( function () { btn.classList.remove( 'added' ); }, 2000 );
            } )
            .catch( function () {
                btn.classList.remove( 'loading' );
                nativeSubmit( btn );
            } );
        } );
    }

    /* Update just subtotal + count in popup (not replace products) */
    function fetchCartSubtotal() {
        var ajaxUrl = ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) ? wsbData.ajaxUrl : '/wp-admin/admin-ajax.php';
        var fd = new FormData();
        fd.append( 'action', 'wsb_mini_cart' );
        if ( typeof wsbData !== 'undefined' && wsbData.nonce ) fd.append( 'nonce', wsbData.nonce );

        fetch( ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
            .then( function ( r ) { return r.json(); } )
            .then( function ( res ) {
                if ( ! res.success || ! res.data ) return;
                var subtotalEl = popup.querySelector( '[data-wsb-atc-subtotal]' );
                if ( subtotalEl ) subtotalEl.textContent = res.data.subtotal || '';
                var countEl = popup.querySelector( '[data-wsb-atc-count]' );
                if ( countEl ) countEl.textContent = '(' + ( res.data.count || 0 ) + ')';
            } )
            .catch( function () {} );
    }

    /* ═══════════════════════════════════════════════════
       FLOW 2: Floating Cart Button → Load ALL items → Show
       ═══════════════════════════════════════════════════ */

    function openCartPopup() {
        if ( ! popup ) return;

        var ajaxUrl = ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) ? wsbData.ajaxUrl : '/wp-admin/admin-ajax.php';
        var fd = new FormData();
        fd.append( 'action', 'wsb_mini_cart' );
        if ( typeof wsbData !== 'undefined' && wsbData.nonce ) fd.append( 'nonce', wsbData.nonce );

        fetch( ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
            .then( function ( r ) { return r.json(); } )
            .then( function ( res ) {
                if ( ! res.success || ! res.data || ! res.data.items || res.data.items.length === 0 ) return;
                var d = res.data;

                // Update subtotal + count.
                var subtotalEl = popup.querySelector( '[data-wsb-atc-subtotal]' );
                if ( subtotalEl ) subtotalEl.textContent = d.subtotal || '';
                var countEl = popup.querySelector( '[data-wsb-atc-count]' );
                if ( countEl ) countEl.textContent = '(' + ( d.count || 0 ) + ')';

                // Replace product section with all cart items.
                var productEl = popup.querySelector( '.wsb-atc-popup__product' );
                if ( productEl ) {
                    var container = document.createElement( 'div' );
                    container.className = 'wsb-atc-popup__cart-items';
                    container.style.maxHeight = '240px';
                    container.style.overflowY = 'auto';

                    d.items.forEach( function ( item ) {
                        var row = document.createElement( 'div' );
                        row.className = 'wsb-atc-popup__product';

                        // Build with DOM APIs — product names and prices are
                        // author-controlled data and must never be parsed as HTML.
                        if ( item.image ) {
                            var imgBox = document.createElement( 'div' );
                            imgBox.className = 'wsb-atc-popup__image';
                            var img = document.createElement( 'img' );
                            img.className = 'wsb-atc-popup__img';
                            img.src = item.image;
                            img.alt = '';
                            imgBox.appendChild( img );
                            row.appendChild( imgBox );
                        }

                        var details = document.createElement( 'div' );
                        details.className = 'wsb-atc-popup__details';

                        var nameEl = document.createElement( 'h4' );
                        nameEl.className = 'wsb-atc-popup__name';
                        nameEl.textContent = item.name || '';
                        if ( item.qty > 1 ) {
                            var qtyEl = document.createElement( 'span' );
                            qtyEl.style.color = '#6B7280';
                            qtyEl.style.fontWeight = '400';
                            qtyEl.textContent = ' ×' + item.qty;
                            nameEl.appendChild( qtyEl );
                        }
                        details.appendChild( nameEl );

                        var priceEl = document.createElement( 'span' );
                        priceEl.className = 'wsb-atc-popup__price';
                        priceEl.textContent = item.subtotal || '';
                        details.appendChild( priceEl );

                        row.appendChild( details );
                        container.appendChild( row );
                    } );

                    productEl.parentNode.replaceChild( container, productEl );
                }

                showPopup();
            } )
            .catch( function () { showPopup(); } );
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
        if ( typeof wsbData !== 'undefined' && wsbData.nonce ) fd.append( 'nonce', wsbData.nonce );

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

    /* ── Bind all events ── */

    function bindEvents() {
        if ( ! popup ) return;

        // Close buttons.
        var closeBtn = popup.querySelector( '[data-wsb-atc-close]' );
        if ( closeBtn ) closeBtn.addEventListener( 'click', hidePopup );
        var overlay = popup.querySelector( '[data-wsb-atc-overlay]' );
        // Close on overlay click — but NOT on touch-move (prevents closing on mobile scroll).
        if ( overlay ) {
            var touchMoved = false;
            overlay.addEventListener( 'touchstart', function () { touchMoved = false; }, { passive: true } );
            overlay.addEventListener( 'touchmove', function () { touchMoved = true; }, { passive: true } );
            overlay.addEventListener( 'click', function () { if ( ! touchMoved ) hidePopup(); } );
        }
        var contBtn = popup.querySelector( '[data-wsb-atc-continue]' );
        if ( contBtn ) contBtn.addEventListener( 'click', hidePopup );
        document.addEventListener( 'keydown', function ( e ) {
            if ( e.key === 'Escape' && popup.classList.contains( 'wsb-atc-popup--active' ) ) hidePopup();
        } );
        document.addEventListener( 'keydown', trapFocus );

        // Pause auto-close on hover.
        var content = popup.querySelector( '.wsb-atc-popup__content' );
        if ( content ) {
            content.addEventListener( 'mouseenter', stopAutoClose );
            content.addEventListener( 'mouseleave', function () {
                if ( popup.classList.contains( 'wsb-atc-popup--active' ) ) startAutoClose();
            } );
        }

        // FLOW 1: Intercept form.cart for AJAX add-to-cart + popup.
        interceptFormSubmit();

        // FLOW 1b: WooCommerce jQuery event (archive pages with native AJAX).
        if ( window.jQuery ) {
            window.jQuery( document.body ).on( 'added_to_cart', function () {
                updateFloatingCart();
                showPopup();
                fetchCartSubtotal();
            } );
        }

        // FLOW 2: Floating cart button.
        var floatBtn = document.querySelector( '[data-wsb-atc-float-btn]' );
        if ( floatBtn ) {
            floatBtn.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                var floatEl = floatBtn.closest( '[data-wsb-atc-float]' );
                var action  = floatEl ? floatEl.dataset.wsbFloatAction : 'open_popup';
                var cartUrl = floatEl ? floatEl.dataset.wsbCartUrl : '';
                if ( action === 'open_popup' ) openCartPopup();
                else if ( action === 'cart_page' && cartUrl ) window.location.href = cartUrl;
            } );
        }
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
