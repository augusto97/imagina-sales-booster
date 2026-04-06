/**
 * Added to Cart Popup — Frontend JS
 *
 * Intercepts the form.cart submission on single product pages,
 * sends it via AJAX (preventing full page reload), and shows
 * the popup with product info and updated cart data.
 *
 * Also listens for WooCommerce jQuery 'added_to_cart' event
 * on archive pages where AJAX add-to-cart is native.
 *
 * @package WSB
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
        try {
            config = JSON.parse( popup.dataset.wsbAtcConfig || '{}' );
        } catch ( e ) {
            config = {};
        }
        return true;
    }

    /* ── Show / Hide ── */

    function showPopup() {
        updateFloatingCart();
        if ( ! popup ) return;

        previousFocus = document.activeElement;
        popup.removeAttribute( 'hidden' );

        // Force reflow before adding active class for transition.
        void popup.offsetWidth;

        popup.classList.add( 'wsb-atc-popup--active' );
        popup.setAttribute( 'aria-hidden', 'false' );
        document.body.style.overflow = 'hidden';

        var closeBtn = popup.querySelector( '[data-wsb-atc-close]' );
        if ( closeBtn ) {
            setTimeout( function () { closeBtn.focus(); }, 100 );
        }

        startAutoClose();
        fetchUpdatedCart();
    }

    function hidePopup() {
        if ( ! popup ) return;

        popup.classList.remove( 'wsb-atc-popup--active' );
        popup.setAttribute( 'aria-hidden', 'true' );
        document.body.style.overflow = '';
        stopAutoClose();

        if ( previousFocus && typeof previousFocus.focus === 'function' ) {
            previousFocus.focus();
        }

        setTimeout( function () {
            if ( ! popup.classList.contains( 'wsb-atc-popup--active' ) ) {
                popup.setAttribute( 'hidden', '' );
            }
        }, 350 );
    }

    /* ── Fetch updated cart subtotal + count via AJAX ── */

    function fetchUpdatedCart() {
        var subtotalEl = popup.querySelector( '[data-wsb-atc-subtotal]' );
        var countEl    = popup.querySelector( '[data-wsb-atc-count]' );
        if ( ! subtotalEl && ! countEl ) return;

        if ( typeof wsbData === 'undefined' || ! wsbData.ajaxUrl ) return;

        var fd = new FormData();
        fd.append( 'action', 'wsb_dynamic_data' );
        fd.append( 'nonce', wsbData.nonce || '' );
        fd.append( 'data', JSON.stringify( {
            product_id: config.productId,
            modules: [ 'added_to_cart_popup' ],
        } ) );

        fetch( wsbData.ajaxUrl, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
        } )
        .then( function ( r ) { return r.json(); } )
        .then( function ( json ) {
            if ( json && json.success && json.data && json.data.added_to_cart_popup ) {
                var d = json.data.added_to_cart_popup;
                if ( subtotalEl && d.cart_subtotal ) {
                    subtotalEl.textContent = d.cart_subtotal;
                }
                if ( countEl && typeof d.cart_item_count !== 'undefined' ) {
                    countEl.textContent = '(' + d.cart_item_count + ')';
                }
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
            bar.style.transition = 'none';
            bar.style.transform = 'scaleX(1)';
            void bar.offsetWidth;
            bar.style.transition = 'transform ' + duration + 'ms linear';
            bar.classList.add( 'wsb-atc-popup__progress-bar--running' );
        }

        autoCloseTimer = setTimeout( hidePopup, duration );
    }

    function stopAutoClose() {
        if ( autoCloseTimer ) {
            clearTimeout( autoCloseTimer );
            autoCloseTimer = null;
        }
        var bar = popup ? popup.querySelector( '[data-wsb-atc-progress]' ) : null;
        if ( bar ) {
            bar.classList.remove( 'wsb-atc-popup__progress-bar--running' );
            bar.style.transition = 'none';
            bar.style.transform = 'scaleX(1)';
        }
    }

    /* ── Intercept form.cart submit (single product page) ── */

    function interceptFormSubmit() {
        var form = document.querySelector( 'form.cart' );
        if ( ! form ) return;

        form.addEventListener( 'submit', function ( e ) {
            e.preventDefault();

            var btn = form.querySelector( '.single_add_to_cart_button' );
            if ( ! btn ) return;
            if ( btn.classList.contains( 'disabled' ) || btn.hasAttribute( 'disabled' ) ) return;

            var originalText = btn.textContent;
            btn.classList.add( 'loading' );

            var fd = new FormData( form );

            // Use WooCommerce's own add-to-cart AJAX URL for reliable cart saving.
            var ajaxUrl = ( typeof wc_add_to_cart_params !== 'undefined' && wc_add_to_cart_params.wc_ajax_url )
                ? wc_add_to_cart_params.wc_ajax_url.toString().replace( '%%endpoint%%', 'add_to_cart' )
                : '/?wc-ajax=add_to_cart';

            // For simple products, use WC AJAX. For others, POST to the page URL.
            var productType = form.querySelector( '[name="product_id"]' ) ? 'variable' : 'simple';
            var url = productType === 'simple' ? ajaxUrl : window.location.href;

            fetch( url, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
            } )
            .then( function ( response ) {
                if ( ! response.ok ) throw new Error( 'Request failed' );
                return response.text();
            } )
            .then( function () {
                btn.classList.remove( 'loading' );
                btn.classList.add( 'added' );

                refreshCartFragments();
                showPopup();

                setTimeout( function () {
                    btn.classList.remove( 'added' );
                }, 2000 );
            } )
            .catch( function () {
                btn.classList.remove( 'loading' );
                // Fallback: normal form submit.
                form.submit();
            } );
        } );
    }

    /* ── Refresh WooCommerce cart fragments (mini-cart, count, etc.) ── */

    function refreshCartFragments() {
        // Method 1: jQuery trigger (for themes that listen).
        if ( window.jQuery ) {
            window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
        }

        // Method 2: Call WooCommerce cart fragments endpoint directly.
        var wcFragmentsUrl = typeof wc_cart_fragments_params !== 'undefined'
            ? wc_cart_fragments_params.wc_ajax_url.toString().replace( '%%endpoint%%', 'get_refreshed_fragments' )
            : null;

        if ( ! wcFragmentsUrl ) {
            // Try to build it from wsbData.
            if ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) {
                wcFragmentsUrl = wsbData.ajaxUrl + '?action=woocommerce_get_refreshed_fragments';
            }
        }

        if ( wcFragmentsUrl ) {
            fetch( wcFragmentsUrl, {
                method: 'POST',
                credentials: 'same-origin',
            } )
            .then( function ( r ) { return r.json(); } )
            .then( function ( data ) {
                if ( data && data.fragments ) {
                    // Update all fragment targets in the DOM.
                    Object.keys( data.fragments ).forEach( function ( selector ) {
                        var els = document.querySelectorAll( selector );
                        els.forEach( function ( el ) {
                            el.outerHTML = data.fragments[ selector ];
                        } );
                    } );
                }
            } )
            .catch( function () {} );
        }
    }

    /* ── Focus trap (accessibility) ── */

    function trapFocus( e ) {
        if ( ! popup || ! popup.classList.contains( 'wsb-atc-popup--active' ) ) return;
        if ( e.key !== 'Tab' ) return;

        var focusable = popup.querySelectorAll(
            'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
        );
        if ( ! focusable.length ) return;

        var first = focusable[0];
        var last  = focusable[ focusable.length - 1 ];

        if ( e.shiftKey ) {
            if ( document.activeElement === first ) { e.preventDefault(); last.focus(); }
        } else {
            if ( document.activeElement === last ) { e.preventDefault(); first.focus(); }
        }
    }

    /* ── Bind all events ── */

    function bindEvents() {
        if ( ! popup ) return;

        // Close button.
        var closeBtn = popup.querySelector( '[data-wsb-atc-close]' );
        if ( closeBtn ) closeBtn.addEventListener( 'click', hidePopup );

        // Overlay click.
        var overlay = popup.querySelector( '[data-wsb-atc-overlay]' );
        if ( overlay ) overlay.addEventListener( 'click', hidePopup );

        // Continue shopping button.
        var contBtn = popup.querySelector( '[data-wsb-atc-continue]' );
        if ( contBtn ) contBtn.addEventListener( 'click', hidePopup );

        // Escape key.
        document.addEventListener( 'keydown', function ( e ) {
            if ( e.key === 'Escape' && popup.classList.contains( 'wsb-atc-popup--active' ) ) {
                hidePopup();
            }
        } );

        // Focus trap.
        document.addEventListener( 'keydown', trapFocus );

        // Pause auto-close on hover.
        var content = popup.querySelector( '.wsb-atc-popup__content' );
        if ( content ) {
            content.addEventListener( 'mouseenter', stopAutoClose );
            content.addEventListener( 'mouseleave', function () {
                if ( popup.classList.contains( 'wsb-atc-popup--active' ) ) startAutoClose();
            } );
        }

        // Intercept form.cart submit for single product page AJAX.
        interceptFormSubmit();

        // Floating cart button click.
        var floatBtn = document.querySelector( '[data-wsb-atc-float-btn]' );
        if ( floatBtn ) {
            floatBtn.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                var floatEl = floatBtn.closest( '[data-wsb-atc-float]' );
                var action  = floatEl ? floatEl.dataset.wsbFloatAction : 'open_popup';
                var cartUrl = floatEl ? floatEl.dataset.wsbCartUrl : '';

                if ( action === 'open_popup' ) {
                    loadAndShowMiniCart();
                } else if ( action === 'cart_page' && cartUrl ) {
                    window.location.href = cartUrl;
                }
            } );
        }

        // Also listen for WooCommerce jQuery 'added_to_cart' event
        // (fires on archive pages with native AJAX add-to-cart).
        if ( window.jQuery ) {
            window.jQuery( document.body ).on( 'added_to_cart', function () {
                showPopup();
            } );
        }
    }

    /* ── Mini Cart (load all items from AJAX) ── */

    function loadAndShowMiniCart() {
        if ( ! popup ) return;

        var ajaxUrl = ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl )
            ? wsbData.ajaxUrl
            : '/wp-admin/admin-ajax.php';

        var fd = new FormData();
        fd.append( 'action', 'wsb_mini_cart' );

        fetch( ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
            .then( function ( r ) { return r.json(); } )
            .then( function ( res ) {
                if ( ! res.success || ! res.data ) return;
                var d = res.data;

                // Update header text.
                var headerText = popup.querySelector( '.wsb-atc-popup__success-text' );
                if ( headerText ) headerText.textContent = 'Your Cart (' + ( d.count || 0 ) + ')';

                // Replace product section with all cart items.
                var productEl = popup.querySelector( '.wsb-atc-popup__product' );
                if ( productEl && d.items && d.items.length > 0 ) {
                    var html = '';
                    d.items.forEach( function ( item ) {
                        html += '<div class="wsb-atc-popup__product" style="border-bottom:1px solid #E5E7EB;">';
                        if ( item.image ) html += '<div class="wsb-atc-popup__image"><img class="wsb-atc-popup__img" src="' + item.image + '" alt=""></div>';
                        html += '<div class="wsb-atc-popup__details">';
                        html += '<h4 class="wsb-atc-popup__name">' + item.name + '</h4>';
                        html += '<span class="wsb-atc-popup__price">' + item.price + ' × ' + item.qty + '</span>';
                        html += '</div></div>';
                    } );
                    // Replace the single product section and insert all items.
                    productEl.outerHTML = html;
                }

                // Update subtotal.
                var subtotalEl = popup.querySelector( '[data-wsb-atc-subtotal]' );
                if ( subtotalEl ) subtotalEl.textContent = d.subtotal || '';

                var countEl = popup.querySelector( '[data-wsb-atc-count]' );
                if ( countEl ) countEl.textContent = '(' + ( d.count || 0 ) + ' items)';

                // Hide cross-sells in cart mode.
                var crossSells = popup.querySelector( '.wsb-atc-popup__cross-sells' );
                if ( crossSells ) crossSells.style.display = 'none';

                showPopup();
            } )
            .catch( function () {
                // Fallback: just show the popup as-is.
                showPopup();
            } );
    }

    /* ── Floating Cart Button ── */

    function updateFloatingCart() {
        var floatEl = document.querySelector( '[data-wsb-atc-float]' );
        if ( ! floatEl ) return;

        // Bounce animation.
        floatEl.classList.add( 'wsb-atc-float--bounce' );
        setTimeout( function () { floatEl.classList.remove( 'wsb-atc-float--bounce' ); }, 500 );

        // Update count via AJAX.
        if ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) {
            var fd = new FormData();
            fd.append( 'action', 'wsb_dynamic_data' );
            fd.append( 'nonce', wsbData.nonce || '' );
            fd.append( 'data', JSON.stringify( { product_id: config.productId || 0, modules: [ 'added_to_cart_popup' ] } ) );

            fetch( wsbData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
                .then( function ( r ) { return r.json(); } )
                .then( function ( res ) {
                    if ( res && res.success && res.data && res.data.added_to_cart_popup ) {
                        var countEl = floatEl.querySelector( '[data-wsb-atc-float-count]' );
                        if ( countEl ) countEl.textContent = res.data.added_to_cart_popup.cart_item_count || '0';
                    }
                } )
                .catch( function () {} );
        }
    }

    /* ── Init ── */

    function init() {
        if ( ! parseConfig() ) return;
        bindEvents();
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
