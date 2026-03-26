/**
 * Added to Cart Popup — Frontend JS
 *
 * Listens for WooCommerce 'added_to_cart' jQuery event and native fetch
 * intercept. Shows modal with auto-close countdown. Closes on overlay
 * click, close button, Escape key, and "Continue Shopping" button.
 * Vanilla ES6, no jQuery dependency for own logic.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    var popup         = null;
    var config        = {};
    var autoCloseTimer = null;
    var progressRaf   = null;
    var previousFocus = null;

    /**
     * Parse the popup config from the data attribute.
     */
    function parseConfig() {
        popup = document.querySelector( '[data-wsb-atc-popup]' );

        if ( ! popup ) {
            return false;
        }

        try {
            config = JSON.parse( popup.dataset.wsbAtcConfig || '{}' );
        } catch ( e ) {
            config = {};
        }

        return true;
    }

    /**
     * Show the popup.
     *
     * @param {object} [cartData] Optional cart data from AJAX response.
     */
    function showPopup( cartData ) {
        if ( ! popup ) {
            return;
        }

        previousFocus = document.activeElement;

        // Update subtotal if available.
        if ( cartData ) {
            updateSubtotal( cartData );
        }

        popup.removeAttribute( 'hidden' );
        popup.classList.add( 'wsb-atc-popup--active' );
        popup.setAttribute( 'aria-hidden', 'false' );

        // Prevent body scroll.
        document.body.style.overflow = 'hidden';

        // Focus the close button.
        var closeBtn = popup.querySelector( '[data-wsb-atc-close]' );
        if ( closeBtn ) {
            setTimeout( function () {
                closeBtn.focus();
            }, 100 );
        }

        // Start auto-close if enabled.
        startAutoClose();
    }

    /**
     * Hide the popup.
     */
    function hidePopup() {
        if ( ! popup ) {
            return;
        }

        popup.classList.remove( 'wsb-atc-popup--active' );
        popup.setAttribute( 'aria-hidden', 'true' );

        // Restore body scroll.
        document.body.style.overflow = '';

        // Stop auto-close.
        stopAutoClose();

        // Restore focus.
        if ( previousFocus && typeof previousFocus.focus === 'function' ) {
            previousFocus.focus();
        }

        // Hide fully after transition.
        setTimeout( function () {
            if ( ! popup.classList.contains( 'wsb-atc-popup--active' ) ) {
                popup.setAttribute( 'hidden', '' );
            }
        }, 350 );
    }

    /**
     * Update the cart subtotal display.
     *
     * @param {object} cartData Cart data with fragments or subtotal.
     */
    function updateSubtotal( cartData ) {
        var subtotalEl = popup.querySelector( '[data-wsb-atc-subtotal]' );

        if ( ! subtotalEl ) {
            return;
        }

        // Fetch updated subtotal via WSB or wsbData AJAX.
        if ( typeof WSB !== 'undefined' && typeof WSB.fetchData === 'function' ) {
            WSB.fetchData( {
                product_id: config.productId,
                modules: [ 'added_to_cart_popup' ],
            } ).then( function ( response ) {
                if ( response && response.added_to_cart_popup && response.added_to_cart_popup.cart_subtotal ) {
                    subtotalEl.textContent = response.added_to_cart_popup.cart_subtotal;
                }
            } ).catch( function () {} );
        } else if ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) {
            var formData = new FormData();
            formData.append( 'action', 'wsb_dynamic_data' );
            formData.append( 'nonce', wsbData.nonce || '' );
            formData.append( 'data', JSON.stringify( {
                product_id: config.productId,
                modules: [ 'added_to_cart_popup' ],
            } ) );

            fetch( wsbData.ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
            } )
                .then( function ( res ) { return res.json(); } )
                .then( function ( json ) {
                    if ( json && json.success && json.data && json.data.added_to_cart_popup ) {
                        subtotalEl.textContent = json.data.added_to_cart_popup.cart_subtotal;
                    }
                } )
                .catch( function () {} );
        }
    }

    /**
     * Start the auto-close countdown with progress bar animation.
     */
    function startAutoClose() {
        var duration = ( config.autoClose || 0 ) * 1000;

        if ( ! duration || ! config.showAutoClose ) {
            return;
        }

        var progressBar = popup.querySelector( '[data-wsb-atc-progress]' );

        if ( progressBar ) {
            progressBar.style.transition = 'none';
            progressBar.style.transform = 'scaleX(1)';

            // Force reflow.
            void progressBar.offsetWidth;

            progressBar.style.transition = 'transform ' + duration + 'ms linear';
            progressBar.classList.add( 'wsb-atc-popup__progress-bar--running' );
        }

        autoCloseTimer = setTimeout( function () {
            hidePopup();
        }, duration );
    }

    /**
     * Stop the auto-close countdown.
     */
    function stopAutoClose() {
        if ( autoCloseTimer ) {
            clearTimeout( autoCloseTimer );
            autoCloseTimer = null;
        }

        if ( progressRaf ) {
            cancelAnimationFrame( progressRaf );
            progressRaf = null;
        }

        var progressBar = popup ? popup.querySelector( '[data-wsb-atc-progress]' ) : null;

        if ( progressBar ) {
            progressBar.classList.remove( 'wsb-atc-popup__progress-bar--running' );
            progressBar.style.transition = 'none';
            progressBar.style.transform = 'scaleX(1)';
        }
    }

    /**
     * Trap focus inside the popup for accessibility.
     *
     * @param {KeyboardEvent} e
     */
    function trapFocus( e ) {
        if ( ! popup || ! popup.classList.contains( 'wsb-atc-popup--active' ) ) {
            return;
        }

        if ( e.key !== 'Tab' ) {
            return;
        }

        var focusable = popup.querySelectorAll(
            'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
        );

        if ( ! focusable.length ) {
            return;
        }

        var first = focusable[0];
        var last  = focusable[ focusable.length - 1 ];

        if ( e.shiftKey ) {
            if ( document.activeElement === first ) {
                e.preventDefault();
                last.focus();
            }
        } else {
            if ( document.activeElement === last ) {
                e.preventDefault();
                first.focus();
            }
        }
    }

    /**
     * Bind event listeners.
     */
    function bindEvents() {
        if ( ! popup ) {
            return;
        }

        // Close button.
        var closeBtn = popup.querySelector( '[data-wsb-atc-close]' );
        if ( closeBtn ) {
            closeBtn.addEventListener( 'click', hidePopup );
        }

        // Overlay click.
        var overlay = popup.querySelector( '[data-wsb-atc-overlay]' );
        if ( overlay ) {
            overlay.addEventListener( 'click', hidePopup );
        }

        // Continue shopping button.
        var continueBtn = popup.querySelector( '[data-wsb-atc-continue]' );
        if ( continueBtn ) {
            continueBtn.addEventListener( 'click', hidePopup );
        }

        // Escape key.
        document.addEventListener( 'keydown', function ( e ) {
            if ( e.key === 'Escape' && popup.classList.contains( 'wsb-atc-popup--active' ) ) {
                hidePopup();
            }
        } );

        // Focus trap.
        document.addEventListener( 'keydown', trapFocus );

        // Pause auto-close on hover.
        popup.querySelector( '.wsb-atc-popup__content' ).addEventListener( 'mouseenter', function () {
            stopAutoClose();
        } );

        popup.querySelector( '.wsb-atc-popup__content' ).addEventListener( 'mouseleave', function () {
            if ( popup.classList.contains( 'wsb-atc-popup--active' ) ) {
                startAutoClose();
            }
        } );

        // Listen for WooCommerce jQuery 'added_to_cart' event.
        if ( window.jQuery ) {
            window.jQuery( document.body ).on( 'added_to_cart', function ( event, fragments, cartHash, btn ) {
                showPopup( { fragments: fragments, cartHash: cartHash } );
            } );
        }

        // Intercept native fetch for non-jQuery add-to-cart.
        interceptFetch();
    }

    /**
     * Intercept fetch requests to detect add-to-cart actions
     * that bypass jQuery (e.g., block-based themes, custom implementations).
     */
    function interceptFetch() {
        var originalFetch = window.fetch;

        if ( typeof originalFetch !== 'function' ) {
            return;
        }

        window.fetch = function () {
            var args = arguments;
            var url  = typeof args[0] === 'string' ? args[0] : ( args[0] && args[0].url ? args[0].url : '' );

            var promise = originalFetch.apply( this, args );

            // Check if this looks like a WooCommerce add-to-cart request.
            if ( url && ( url.indexOf( 'add-to-cart' ) !== -1 || url.indexOf( 'wc/store/v1/cart/add-item' ) !== -1 ) ) {
                promise.then( function ( response ) {
                    if ( response.ok ) {
                        // Clone the response so we don't consume it.
                        response.clone().json().then( function () {
                            showPopup( {} );
                        } ).catch( function () {
                            // Not JSON, but still a successful add-to-cart.
                            showPopup( {} );
                        } );
                    }
                    return response;
                } ).catch( function () {} );
            }

            return promise;
        };
    }

    /**
     * Initialize the popup module.
     */
    function init() {
        if ( ! parseConfig() ) {
            return;
        }

        bindEvents();
    }

    // Run on DOM ready.
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
