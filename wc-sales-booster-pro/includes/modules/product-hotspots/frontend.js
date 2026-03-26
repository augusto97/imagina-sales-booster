/**
 * Product Hotspots — Frontend JS
 *
 * Positions the hotspot overlay on the product gallery image and handles
 * click/hover tooltip display with edge detection. Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Initialize a single hotspots instance.
     *
     * @param {HTMLElement} container The hotspots container.
     */
    function initHotspots( container ) {
        var trigger  = container.getAttribute( 'data-trigger' ) || 'click';
        var dots     = container.querySelectorAll( '[data-wsb-hs-dot]' );
        var openTip  = null;

        if ( ! dots.length ) {
            return;
        }

        // Attach the overlay to the product gallery image.
        positionOverlay( container );

        // Set up event handlers on each dot.
        dots.forEach( function ( dot ) {
            var index   = dot.getAttribute( 'data-wsb-hs-dot' );
            var tooltip = dot.querySelector( '[data-wsb-hs-tooltip="' + index + '"]' );

            if ( ! tooltip ) {
                return;
            }

            if ( trigger === 'hover' ) {
                dot.addEventListener( 'mouseenter', function () {
                    showTooltip( dot, tooltip );
                } );

                dot.addEventListener( 'mouseleave', function () {
                    hideTooltip( dot, tooltip );
                } );

                // Also support keyboard focus.
                dot.addEventListener( 'focus', function () {
                    showTooltip( dot, tooltip );
                } );

                dot.addEventListener( 'blur', function () {
                    hideTooltip( dot, tooltip );
                } );
            } else {
                // Click trigger.
                dot.addEventListener( 'click', function ( e ) {
                    e.stopPropagation();

                    if ( tooltip.classList.contains( 'wsb-product-hotspots__tooltip--visible' ) ) {
                        hideTooltip( dot, tooltip );
                    } else {
                        closeAllTooltips();
                        showTooltip( dot, tooltip );
                    }
                } );

                // Keyboard support.
                dot.addEventListener( 'keydown', function ( e ) {
                    if ( e.key === 'Enter' || e.key === ' ' ) {
                        e.preventDefault();
                        dot.click();
                    }

                    if ( e.key === 'Escape' ) {
                        hideTooltip( dot, tooltip );
                    }
                } );
            }
        } );

        // Close tooltips when clicking outside (click mode).
        if ( trigger === 'click' ) {
            document.addEventListener( 'click', function () {
                closeAllTooltips();
            } );
        }

        /**
         * Show a tooltip with edge detection.
         *
         * @param {HTMLElement} dot     The dot element.
         * @param {HTMLElement} tooltip The tooltip element.
         */
        function showTooltip( dot, tooltip ) {
            // Reset position classes.
            tooltip.classList.remove(
                'wsb-product-hotspots__tooltip--left',
                'wsb-product-hotspots__tooltip--right',
                'wsb-product-hotspots__tooltip--below'
            );

            // Show temporarily offscreen to measure.
            tooltip.style.visibility = 'hidden';
            tooltip.classList.add( 'wsb-product-hotspots__tooltip--visible' );

            var containerRect = container.getBoundingClientRect();
            var dotRect       = dot.getBoundingClientRect();
            var tipRect       = tooltip.getBoundingClientRect();

            // Check if tooltip goes off the top.
            if ( tipRect.top < 0 ) {
                tooltip.classList.add( 'wsb-product-hotspots__tooltip--below' );
            }

            // Check horizontal edges.
            var dotCenterX = dotRect.left + dotRect.width / 2;
            var halfTip    = tipRect.width / 2;

            if ( dotCenterX - halfTip < containerRect.left ) {
                tooltip.classList.add( 'wsb-product-hotspots__tooltip--left' );
            } else if ( dotCenterX + halfTip > containerRect.right ) {
                tooltip.classList.add( 'wsb-product-hotspots__tooltip--right' );
            }

            // Now make visible with animation.
            tooltip.style.visibility = '';
            tooltip.classList.add( 'wsb-product-hotspots__tooltip--visible' );

            dot.setAttribute( 'aria-expanded', 'true' );
            openTip = tooltip;
        }

        /**
         * Hide a tooltip.
         *
         * @param {HTMLElement} dot     The dot element.
         * @param {HTMLElement} tooltip The tooltip element.
         */
        function hideTooltip( dot, tooltip ) {
            tooltip.classList.remove( 'wsb-product-hotspots__tooltip--visible' );
            dot.setAttribute( 'aria-expanded', 'false' );

            if ( openTip === tooltip ) {
                openTip = null;
            }
        }

        /**
         * Close all open tooltips.
         */
        function closeAllTooltips() {
            dots.forEach( function ( d ) {
                var idx = d.getAttribute( 'data-wsb-hs-dot' );
                var tip = d.querySelector( '[data-wsb-hs-tooltip="' + idx + '"]' );

                if ( tip ) {
                    hideTooltip( d, tip );
                }
            } );
        }
    }

    /**
     * Position the hotspot overlay on the product gallery image.
     *
     * @param {HTMLElement} container The hotspots container.
     */
    function positionOverlay( container ) {
        // Find the main product image container.
        var gallery = document.querySelector( '.woocommerce-product-gallery__image' );

        if ( ! gallery ) {
            gallery = document.querySelector( '.woocommerce-product-gallery' );
        }

        if ( ! gallery ) {
            // Fallback: try the first product image.
            gallery = document.querySelector( '.product .wp-post-image' );
            if ( gallery ) {
                gallery = gallery.parentElement;
            }
        }

        if ( ! gallery ) {
            return;
        }

        // Ensure the gallery has relative positioning for the overlay.
        var galleryStyle = window.getComputedStyle( gallery );
        if ( galleryStyle.position === 'static' ) {
            gallery.style.position = 'relative';
        }

        // Move the hotspot container inside the gallery.
        gallery.appendChild( container );
    }

    /**
     * Initialize all hotspot instances.
     */
    function init() {
        var containers = document.querySelectorAll( '[data-wsb-product-hotspots]' );

        if ( ! containers.length ) {
            return;
        }

        containers.forEach( function ( el ) {
            initHotspots( el );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
