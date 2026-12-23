/**
 * Free Shipping Bar — Frontend JS
 *
 * The bar is rendered by PHP with the cart as it was on page load. Whenever
 * the cart changes on the page (AJAX add to cart, popup, sticky bar, bundles,
 * coupons, mini-cart removal) it asks the server for the new state — computed
 * exactly like WooCommerce's Free Shipping rule — and updates in place.
 * No polling: it also refreshes when the shopper returns to the tab or comes
 * back via the browser's back button, the two ways the cart can change
 * elsewhere.
 */
( function () {
    'use strict';

    var timer = null;

    function bars() {
        return document.querySelectorAll( '[data-wsb-fsb]' );
    }

    function update( bar, data ) {
        if ( data.hidden ) {
            bar.hidden = true;
            return;
        }
        bar.hidden = false;

        var fill    = bar.querySelector( '[data-wsb-fsb-fill]' );
        var track   = bar.querySelector( '[data-wsb-fsb-track]' );
        var message = bar.querySelector( '[data-wsb-fsb-message]' );
        var wasMet  = bar.classList.contains( 'wsb-fsb--complete' );

        if ( fill ) fill.style.width = data.progress + '%';
        if ( track ) track.setAttribute( 'aria-valuenow', Math.round( data.progress ) );
        // Server-side sanitised (wp_kses_post) — may contain <strong>.
        if ( message && typeof data.message === 'string' ) message.innerHTML = data.message;

        bar.classList.toggle( 'wsb-fsb--complete', !! data.is_met );
        var color = data.is_met ? bar.dataset.colorComplete : bar.dataset.colorFill;
        if ( color ) bar.style.setProperty( '--wsb-fsb-bar-fill', color );

        if ( data.is_met && ! wasMet ) {
            bar.classList.remove( 'wsb-fsb--celebrate' );
            void bar.offsetWidth; // restart the animation
            bar.classList.add( 'wsb-fsb--celebrate' );
        }
    }

    function refresh() {
        var list = bars();
        if ( ! list.length || typeof wsbData === 'undefined' || ! wsbData.ajaxUrl ) return;

        var fd = new FormData();
        fd.append( 'action', 'wsb_dynamic_data' );
        fd.append( 'nonce', wsbData.nonce || '' );
        fd.append( 'product_id', list[ 0 ].dataset.wsbProduct || wsbData.productId || 0 );
        fd.append( 'modules[]', 'free_shipping_bar' );

        fetch( wsbData.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd } )
            .then( function ( r ) { return r.json(); } )
            .then( function ( res ) {
                var data = res && res.success && res.data && res.data.free_shipping_bar;
                if ( ! data ) return;
                list.forEach( function ( bar ) { update( bar, data ); } );
            } )
            .catch( function () { /* keep the current state */ } );
    }

    // Several cart events can fire for one action — coalesce them.
    function schedule() {
        clearTimeout( timer );
        timer = setTimeout( refresh, 300 );
    }

    function init() {
        if ( ! bars().length ) return;

        // WooCommerce fires these through jQuery, which native listeners never see.
        if ( window.jQuery ) {
            window.jQuery( document.body ).on(
                'added_to_cart removed_from_cart updated_cart_totals updated_wc_div updated_checkout wc_fragments_refreshed applied_coupon removed_coupon',
                schedule
            );
        }
        // Block cart / checkout: totals live in WooCommerce's data store.
        var store = window.wp && wp.data && wp.data.select && document.querySelector( '.wp-block-woocommerce-cart, .wp-block-woocommerce-checkout' );
        if ( store ) {
            var last = null;
            wp.data.subscribe( function () {
                var cart = wp.data.select( 'wc/store/cart' );
                var t = cart && cart.getCartTotals && cart.getCartTotals();
                if ( ! t ) return;
                var now = [ t.total_items, t.total_discount ].join( '|' );
                if ( last !== null && now !== last ) schedule();
                last = now;
            } );
        }

        // A page served from a full-page cache carries the cart of whoever it
        // was generated for: correct it for this shopper.
        var filled = /(^|; )woocommerce_items_in_cart=[1-9]/.test( document.cookie );
        if ( filled !== ( parseFloat( bars()[ 0 ].dataset.wsbFsbTotal ) > 0 ) ) schedule();

        // Sales Booster modules (popup add to cart, bundles, recommendations…).
        document.addEventListener( 'wsb:cart-updated', schedule );

        document.addEventListener( 'visibilitychange', function () {
            if ( ! document.hidden ) schedule();
        } );
        window.addEventListener( 'pageshow', function ( e ) {
            if ( e.persisted ) schedule();
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
