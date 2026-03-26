/**
 * Sticky Add to Cart — Frontend Script
 *
 * Uses IntersectionObserver to detect when the original add-to-cart button
 * leaves the viewport and shows/hides the sticky bar accordingly.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */
( function () {
    'use strict';

    const BAR_SELECTOR       = '[data-wsb-sticky-atc]';
    const VISIBLE_CLASS      = 'wsb-sticky-atc--visible';
    const ORIGINAL_BTN_SEL   = '.single_add_to_cart_button';
    const ORIGINAL_FORM_SEL  = 'form.cart';

    /**
     * Initialise the sticky add-to-cart bar.
     */
    function init() {
        const bar = document.querySelector( BAR_SELECTOR );
        if ( ! bar ) {
            return;
        }

        const originalBtn = document.querySelector( ORIGINAL_BTN_SEL );
        if ( ! originalBtn ) {
            return;
        }

        setupObserver( bar, originalBtn );
        setupQuantity( bar );
        setupVariations( bar );
        setupAddToCart( bar );
    }

    /* -----------------------------------------------------------
       Intersection Observer — show / hide bar
       ----------------------------------------------------------- */
    function setupObserver( bar, target ) {
        if ( ! ( 'IntersectionObserver' in window ) ) {
            // Fallback: always show on scroll.
            window.addEventListener( 'scroll', function () {
                const rect = target.getBoundingClientRect();
                toggleBar( bar, rect.bottom < 0 );
            }, { passive: true } );
            return;
        }

        const observer = new IntersectionObserver(
            function ( entries ) {
                entries.forEach( function ( entry ) {
                    // Show bar when the original button is NOT intersecting.
                    toggleBar( bar, ! entry.isIntersecting );
                } );
            },
            { threshold: 0 }
        );

        observer.observe( target );
    }

    function toggleBar( bar, show ) {
        if ( show ) {
            bar.classList.add( VISIBLE_CLASS );
            bar.setAttribute( 'aria-hidden', 'false' );
        } else {
            bar.classList.remove( VISIBLE_CLASS );
            bar.setAttribute( 'aria-hidden', 'true' );
        }
    }

    /* -----------------------------------------------------------
       Quantity +/- buttons
       ----------------------------------------------------------- */
    function setupQuantity( bar ) {
        const minus = bar.querySelector( '[data-wsb-satc-qty-minus]' );
        const plus  = bar.querySelector( '[data-wsb-satc-qty-plus]' );
        const input = bar.querySelector( '[data-wsb-satc-qty]' );

        if ( ! minus || ! plus || ! input ) {
            return;
        }

        minus.addEventListener( 'click', function () {
            let val = parseInt( input.value, 10 ) || 1;
            const min = parseInt( input.min, 10 ) || 1;
            if ( val > min ) {
                val--;
                input.value = val;
                syncQuantityToOriginal( val );
            }
        } );

        plus.addEventListener( 'click', function () {
            let val = parseInt( input.value, 10 ) || 1;
            const max = parseInt( input.max, 10 ) || Infinity;
            if ( val < max ) {
                val++;
                input.value = val;
                syncQuantityToOriginal( val );
            }
        } );

        input.addEventListener( 'change', function () {
            let val = parseInt( input.value, 10 ) || 1;
            const min = parseInt( input.min, 10 ) || 1;
            const max = parseInt( input.max, 10 ) || Infinity;
            val = Math.max( min, Math.min( max, val ) );
            input.value = val;
            syncQuantityToOriginal( val );
        } );

        // Sync from original form to sticky bar.
        const originalQty = document.querySelector( ORIGINAL_FORM_SEL + ' .qty' );
        if ( originalQty ) {
            originalQty.addEventListener( 'change', function () {
                input.value = originalQty.value;
            } );
        }
    }

    function syncQuantityToOriginal( val ) {
        const originalQty = document.querySelector( ORIGINAL_FORM_SEL + ' .qty' );
        if ( originalQty ) {
            originalQty.value = val;
            originalQty.dispatchEvent( new Event( 'change', { bubbles: true } ) );
        }
    }

    /* -----------------------------------------------------------
       Variation selects — mirror to/from original form
       ----------------------------------------------------------- */
    function setupVariations( bar ) {
        const selects = bar.querySelectorAll( '[data-wsb-satc-attribute]' );
        if ( ! selects.length ) {
            return;
        }

        selects.forEach( function ( select ) {
            const attrName = select.getAttribute( 'data-attribute_name' );

            // Sync from sticky bar → original form.
            select.addEventListener( 'change', function () {
                const original = document.querySelector(
                    ORIGINAL_FORM_SEL + ' select[name="' + attrName + '"]'
                );
                if ( original ) {
                    original.value = select.value;
                    original.dispatchEvent( new Event( 'change', { bubbles: true } ) );
                }
            } );

            // Sync from original form → sticky bar.
            const original = document.querySelector(
                ORIGINAL_FORM_SEL + ' select[name="' + attrName + '"]'
            );
            if ( original ) {
                original.addEventListener( 'change', function () {
                    select.value = original.value;
                } );

                // Initialise with current value.
                if ( original.value ) {
                    select.value = original.value;
                }
            }
        } );
    }

    /* -----------------------------------------------------------
       Add-to-cart button — trigger original form
       ----------------------------------------------------------- */
    function setupAddToCart( bar ) {
        const btn = bar.querySelector( '[data-wsb-satc-add]' );
        if ( ! btn ) {
            return;
        }

        btn.addEventListener( 'click', function ( e ) {
            e.preventDefault();

            const originalBtn = document.querySelector( ORIGINAL_BTN_SEL );
            if ( originalBtn ) {
                originalBtn.click();
            }
        } );
    }

    /* -----------------------------------------------------------
       Boot
       ----------------------------------------------------------- */
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
