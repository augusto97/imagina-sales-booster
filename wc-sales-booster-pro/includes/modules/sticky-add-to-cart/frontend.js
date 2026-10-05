/**
 * Sticky Add to Cart — Frontend Script
 *
 * Shows/hides the sticky bar once the original
 * add-to-cart scrolls out of view. Syncs qty & variations
 * between sticky bar and original form.
 */
( function () {
    'use strict';

    const SEL       = '[data-wsb-sticky-atc]';
    const VIS_CLS   = 'wsb-satc--visible';
    const BTN_SEL   = '.single_add_to_cart_button';
    const FORM_SEL  = 'form.cart';

    function init() {
        const bar = document.querySelector( SEL );
        if ( ! bar ) return;

        const originalBtn = document.querySelector( BTN_SEL );
        if ( ! originalBtn ) return;

        setupObserver( bar, originalBtn );
        setupQuantity( bar );
        setupVariations( bar );
        setupAddToCart( bar );
    }

    /* ── Show / Hide ── */
    function setupObserver( bar, target ) {
        // A scroll check (rAF-throttled) rather than an IntersectionObserver:
        // a jump straight past the button — anchor links to reviews, restored
        // scroll position, "back to top" — never crosses the viewport, so an
        // observer would not fire and the bar would stay hidden.
        var ticking = false;
        function check() {
            ticking = false;
            toggleBar( bar, target.getBoundingClientRect().bottom < 0 );
        }
        function onScroll() {
            if ( ! ticking ) {
                ticking = true;
                window.requestAnimationFrame( check );
            }
        }
        window.addEventListener( 'scroll', onScroll, { passive: true } );
        window.addEventListener( 'resize', onScroll, { passive: true } );
        check();
    }

    function toggleBar( bar, show ) {
        bar.classList.toggle( VIS_CLS, show );
        bar.setAttribute( 'aria-hidden', show ? 'false' : 'true' );

        // Publish the bar's height so other floating elements (purchase
        // notifications, chat, floating cart) sit above it instead of under it.
        var root = document.documentElement.style;
        if ( show && bar.classList.contains( 'wsb-satc--bottom' ) ) {
            root.setProperty( '--wsb-bottom-offset', bar.offsetHeight + 'px' );
        } else {
            root.removeProperty( '--wsb-bottom-offset' );
        }
    }

    /* ── Quantity ── */
    function setupQuantity( bar ) {
        const minus = bar.querySelector( '[data-wsb-satc-qty-minus]' );
        const plus  = bar.querySelector( '[data-wsb-satc-qty-plus]' );
        const input = bar.querySelector( '[data-wsb-satc-qty]' );
        if ( ! minus || ! plus || ! input ) return;

        minus.addEventListener( 'click', function () {
            var v = parseInt( input.value, 10 ) || 1;
            var mn = parseInt( input.min, 10 ) || 1;
            if ( v > mn ) { input.value = --v; syncQty( v ); }
        } );

        plus.addEventListener( 'click', function () {
            var v = parseInt( input.value, 10 ) || 1;
            var mx = parseInt( input.max, 10 ) || Infinity;
            if ( v < mx ) { input.value = ++v; syncQty( v ); }
        } );

        input.addEventListener( 'change', function () {
            var v = parseInt( input.value, 10 ) || 1;
            var mn = parseInt( input.min, 10 ) || 1;
            var mx = parseInt( input.max, 10 ) || Infinity;
            v = Math.max( mn, Math.min( mx, v ) );
            input.value = v;
            syncQty( v );
        } );

        // Sync original → sticky.
        var origQty = document.querySelector( FORM_SEL + ' .qty' );
        if ( origQty ) {
            origQty.addEventListener( 'change', function () {
                input.value = origQty.value;
            } );
        }
    }

    function syncQty( val ) {
        var origQty = document.querySelector( FORM_SEL + ' .qty' );
        if ( origQty ) {
            origQty.value = val;
            origQty.dispatchEvent( new Event( 'change', { bubbles: true } ) );
        }
    }

    /* ── Variations ── */
    function setupVariations( bar ) {
        var selects = bar.querySelectorAll( '[data-wsb-satc-attribute]' );
        if ( ! selects.length ) return;

        selects.forEach( function ( sel ) {
            var attrName = sel.getAttribute( 'data-attribute_name' );

            // Sticky → original.
            sel.addEventListener( 'change', function () {
                var orig = document.querySelector( FORM_SEL + ' select[name="' + attrName + '"]' );
                if ( orig ) {
                    orig.value = sel.value;
                    orig.dispatchEvent( new Event( 'change', { bubbles: true } ) );
                }
            } );

            // Original → sticky.
            var orig = document.querySelector( FORM_SEL + ' select[name="' + attrName + '"]' );
            if ( orig ) {
                orig.addEventListener( 'change', function () {
                    sel.value = orig.value;
                } );
                if ( orig.value ) sel.value = orig.value;
            }
        } );
    }

    /* ── Add to Cart ── */
    function setupAddToCart( bar ) {
        var btn = bar.querySelector( '[data-wsb-satc-add]' );
        if ( ! btn ) return;

        btn.addEventListener( 'click', function ( e ) {
            e.preventDefault();
            var originalBtn = document.querySelector( BTN_SEL );
            if ( originalBtn ) originalBtn.click();
        } );
    }

    /* ── Boot ── */
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
