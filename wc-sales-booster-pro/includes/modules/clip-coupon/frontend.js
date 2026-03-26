/**
 * Clip Coupon — Frontend JS
 *
 * Handles coupon clipping via WooCommerce AJAX, tracks clips,
 * and updates the UI state. Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Initialize a single clip coupon instance.
     *
     * @param {HTMLElement} container The clip coupon container.
     */
    function initClipCoupon( container ) {
        var checkbox    = container.querySelector( '[data-wsb-cc-checkbox]' );
        var textEl      = container.querySelector( '[data-wsb-cc-text]' );
        var spinner     = container.querySelector( '[data-wsb-cc-spinner]' );
        var couponCode  = container.getAttribute( 'data-coupon-code' );
        var productId   = container.getAttribute( 'data-product-id' );
        var nonce       = container.getAttribute( 'data-nonce' );
        var ajaxUrl     = container.getAttribute( 'data-ajax-url' );
        var textClip    = container.getAttribute( 'data-text-clip' );
        var textClipped = container.getAttribute( 'data-text-clipped' );

        if ( ! checkbox || ! couponCode ) {
            return;
        }

        // Already clipped — no interaction needed.
        if ( container.classList.contains( 'wsb-clip-coupon--clipped' ) ) {
            return;
        }

        checkbox.addEventListener( 'change', function () {
            if ( ! checkbox.checked ) {
                return;
            }

            applyCoupon();
        } );

        /**
         * Apply the coupon via WooCommerce AJAX.
         */
        function applyCoupon() {
            container.classList.add( 'wsb-clip-coupon--loading' );
            spinner.style.display = '';

            // Build form data for WooCommerce apply coupon action.
            var formData = new FormData();
            formData.append( 'action', 'wsb_clip_coupon' );
            formData.append( 'coupon_code', couponCode );
            formData.append( 'product_id', productId );
            formData.append( 'nonce', nonce );

            fetch( ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            } )
                .then( function ( response ) {
                    return response.json();
                } )
                .then( function ( data ) {
                    if ( data.success ) {
                        setClippedState();
                        trackClip();
                    } else {
                        setErrorState( data.data && data.data.message ? data.data.message : 'Could not apply coupon' );
                    }
                } )
                .catch( function () {
                    setErrorState( 'Network error. Please try again.' );
                } )
                .finally( function () {
                    container.classList.remove( 'wsb-clip-coupon--loading' );
                    spinner.style.display = 'none';
                } );
        }

        /**
         * Update UI to clipped state.
         */
        function setClippedState() {
            container.classList.add( 'wsb-clip-coupon--clipped' );
            checkbox.checked  = true;
            checkbox.disabled = true;

            if ( textEl ) {
                textEl.textContent = textClipped;
            }
        }

        /**
         * Show error state and revert checkbox.
         *
         * @param {string} message Error message.
         */
        function setErrorState( message ) {
            checkbox.checked = false;

            if ( textEl ) {
                var original = textEl.textContent;
                textEl.textContent = message;
                textEl.style.color = '#DC2626';

                setTimeout( function () {
                    textEl.textContent = textClip;
                    textEl.style.color = '';
                }, 3000 );
            }
        }

        /**
         * Track the coupon clip in the analytics table.
         */
        function trackClip() {
            var formData = new FormData();
            formData.append( 'action', 'wsb_dynamic_data' );
            formData.append( 'data', JSON.stringify( {
                product_id: productId,
                modules: [ 'clip_coupon_track' ],
                coupon_code: couponCode
            } ) );

            fetch( ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            } ).catch( function () {
                // Silent fail for analytics tracking.
            } );
        }
    }

    /**
     * Initialize all clip coupon instances.
     */
    function init() {
        var containers = document.querySelectorAll( '[data-wsb-clip-coupon]' );

        if ( ! containers.length ) {
            return;
        }

        containers.forEach( function ( el ) {
            initClipCoupon( el );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
