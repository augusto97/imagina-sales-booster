/**
 * Stock Indicator — Frontend JS
 *
 * Handles animated progress bar and variation change updates.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Parse color levels from JSON data attribute.
     *
     * @param {HTMLElement} el
     * @returns {object} Color levels config.
     */
    function parseColorLevels( el ) {
        try {
            return JSON.parse( el.dataset.colorLevels || '{}' );
        } catch ( e ) {
            return {
                high:   { min: 11, color: '#10B981' },
                medium: { min: 5,  color: '#F59E0B' },
                low:    { min: 0,  color: '#EF4444' },
            };
        }
    }

    /**
     * Get the fill color based on stock and levels.
     *
     * @param {number} stock
     * @param {object} levels
     * @returns {string} Hex color.
     */
    function getBarColor( stock, levels ) {
        if ( stock >= ( levels.high?.min || 11 ) ) {
            return levels.high?.color || '#10B981';
        }
        if ( stock >= ( levels.medium?.min || 5 ) ) {
            return levels.medium?.color || '#F59E0B';
        }
        return levels.low?.color || '#EF4444';
    }

    /**
     * Get the CSS level class.
     *
     * @param {number} stock
     * @param {object} levels
     * @returns {string} Level name.
     */
    function getLevelClass( stock, levels ) {
        if ( stock >= ( levels.high?.min || 11 ) ) {
            return 'high';
        }
        if ( stock >= ( levels.medium?.min || 5 ) ) {
            return 'medium';
        }
        return 'low';
    }

    /**
     * Calculate bar width percentage.
     *
     * @param {number} stock
     * @param {number} threshold
     * @returns {number} Percentage 0-100.
     */
    function getBarWidth( stock, threshold ) {
        if ( threshold <= 0 ) {
            return 0;
        }
        return Math.max( 0, Math.min( 100, Math.round( ( stock / threshold ) * 100 * 10 ) / 10 ) );
    }

    /**
     * Build the message from template.
     *
     * @param {number}      stock
     * @param {number}      threshold
     * @param {HTMLElement}  el
     * @returns {string}
     */
    function buildMessage( stock, threshold, el ) {
        const showSold = el.dataset.showSold === '1';

        if ( showSold && threshold > 0 ) {
            const soldPercent = Math.max( 0, Math.min( 100, Math.round( ( ( threshold - stock ) / threshold ) * 100 ) ) );
            const template = el.dataset.soldMessage || '{percent}% sold — only {stock} left';
            return template.replace( '{percent}', soldPercent ).replace( '{stock}', stock );
        }

        const template = el.dataset.messageTemplate || '{stock} left in stock';
        return template.replace( '{stock}', stock );
    }

    /**
     * Update the indicator display.
     *
     * @param {HTMLElement} el
     * @param {number}      stock
     */
    function updateIndicator( el, stock ) {
        const threshold = parseInt( el.dataset.threshold, 10 ) || 15;
        const levels    = parseColorLevels( el );

        // Hide if stock is above threshold or null.
        if ( stock === null || stock === undefined || stock > threshold ) {
            el.style.display = 'none';
            return;
        }

        el.style.display = '';

        const fillEl    = el.querySelector( '[data-wsb-si-fill]' );
        const messageEl = el.querySelector( '[data-wsb-si-message]' );
        const color     = getBarColor( stock, levels );
        const width     = getBarWidth( stock, threshold );
        const level     = getLevelClass( stock, levels );
        const message   = buildMessage( stock, threshold, el );

        // Update fill bar.
        if ( fillEl ) {
            fillEl.style.backgroundColor = color;

            // Keep both in sync: the inline width is what the load animation
            // reads as its target, the variable drives the animated state.
            fillEl.style.width = width + '%';
            el.style.setProperty( '--wsb-si-target-width', width + '%' );

            fillEl.setAttribute( 'aria-valuenow', stock );
        }

        // Update message.
        if ( messageEl ) {
            const iconEl = messageEl.querySelector( '.wsb-stock-indicator__icon' );
            const iconHtml = iconEl ? iconEl.outerHTML : '';
            messageEl.innerHTML = iconHtml + ' ' + escapeHtml( message );
        }

        // Update level classes.
        el.classList.remove(
            'wsb-stock-indicator--level-high',
            'wsb-stock-indicator--level-medium',
            'wsb-stock-indicator--level-low',
            'wsb-stock-indicator--critical'
        );
        el.classList.add( 'wsb-stock-indicator--level-' + level );

        // Critical state for very low stock.
        if ( stock <= 2 && stock > 0 ) {
            el.classList.add( 'wsb-stock-indicator--critical' );
        }

        // Update CSS variable for fill color.
        el.style.setProperty( '--wsb-si-fill', color );
    }

    /**
     * Simple HTML escape.
     *
     * @param {string} str
     * @returns {string}
     */
    function escapeHtml( str ) {
        const div = document.createElement( 'div' );
        div.appendChild( document.createTextNode( str ) );
        return div.innerHTML;
    }

    /**
     * Trigger the load animation for an indicator.
     *
     * @param {HTMLElement} el
     */
    function triggerLoadAnimation( el ) {
        const fillEl = el.querySelector( '[data-wsb-si-fill]' );

        if ( ! fillEl || ! el.classList.contains( 'wsb-stock-indicator--animate' ) ) {
            el.classList.add( 'wsb-stock-indicator--visible' );
            return;
        }

        // Store target width from the inline style, then animate to it.
        const currentWidth = fillEl.style.width;
        el.style.setProperty( '--wsb-si-target-width', currentWidth );
        fillEl.style.width = '0%';

        // Show the element first, then trigger animation.
        el.classList.add( 'wsb-stock-indicator--visible' );

        requestAnimationFrame( function () {
            requestAnimationFrame( function () {
                el.classList.add( 'wsb-stock-indicator--loaded' );
            } );
        } );
    }

    /**
     * Initialize a single stock indicator.
     *
     * @param {HTMLElement} el
     */
    function initIndicator( el ) {
        const isVariable = el.dataset.isVariable === '1';
        const stock      = parseInt( el.dataset.stock, 10 );
        const threshold  = parseInt( el.dataset.threshold, 10 ) || 15;
        const levels     = parseColorLevels( el );
        const level      = getLevelClass( isNaN( stock ) ? 0 : stock, levels );

        // Set initial level class.
        el.classList.add( 'wsb-stock-indicator--level-' + level );

        if ( ! isNaN( stock ) && stock <= 2 && stock > 0 ) {
            el.classList.add( 'wsb-stock-indicator--critical' );
        }

        // For simple products, just animate in.
        if ( ! isVariable ) {
            triggerLoadAnimation( el );
        }

        // For variable products, listen for variation change events.
        if ( isVariable ) {
            // Listen for WooCommerce's native variation found event.
            // WooCommerce triggers these as jQuery events on the form.
            // We listen on the document for the custom DOM event or hook into
            // the variation form via a MutationObserver fallback.
            document.addEventListener( 'wsb_variation_stock_update', function ( e ) {
                if ( ! e.detail ) {
                    return;
                }

                const productId = el.dataset.productId;
                if ( e.detail.productId && String( e.detail.productId ) !== String( productId ) ) {
                    return;
                }

                updateIndicator( el, e.detail.stock );

                if ( ! el.classList.contains( 'wsb-stock-indicator--visible' ) ) {
                    triggerLoadAnimation( el );
                }
            } );

            // Bridge WooCommerce jQuery events to vanilla JS.
            bridgeVariationEvents( el );
        }
    }

    /**
     * Bridge WooCommerce jQuery variation events to custom DOM events.
     * WooCommerce fires jQuery events; we capture them and dispatch
     * native CustomEvents so our vanilla JS can handle them.
     *
     * @param {HTMLElement} el
     */
    function bridgeVariationEvents( el ) {
        const form = document.querySelector( 'form.variations_form' );

        if ( ! form ) {
            return;
        }

        // If jQuery is available (WooCommerce loads it for variations),
        // use it to bridge the events.
        if ( window.jQuery ) {
            window.jQuery( form ).on( 'found_variation', function ( event, variation ) {
                const stock = variation.max_qty !== undefined && variation.max_qty !== ''
                    ? parseInt( variation.max_qty, 10 )
                    : null;

                document.dispatchEvent( new CustomEvent( 'wsb_variation_stock_update', {
                    detail: {
                        productId: el.dataset.productId,
                        stock: stock,
                        variation: variation,
                    },
                } ) );
            } );

            window.jQuery( form ).on( 'reset_data', function () {
                // Hide indicator when no variation is selected.
                el.style.display = 'none';
            } );
        } else {
            // Fallback: watch for changes in the variation data via DOM.
            const observer = new MutationObserver( function ( mutations ) {
                for ( const mutation of mutations ) {
                    if ( mutation.type === 'attributes' && mutation.attributeName === 'data-product_variations' ) {
                        // Variation data was updated; cannot extract stock without parsing.
                        break;
                    }
                }
            } );

            observer.observe( form, { attributes: true, subtree: true } );
        }
    }

    /**
     * Initialize all stock indicators on the page.
     */
    function init() {
        const elements = document.querySelectorAll( '[data-wsb-stock-indicator]' );

        if ( ! elements.length ) {
            return;
        }

        elements.forEach( function ( el ) {
            // Styles for the fade/bar animation only apply once JS is running,
            // so the indicator stays fully visible without JavaScript.
            el.classList.add( 'wsb-stock-indicator--js' );

            // Variable products start hidden (display:none) until a variation
            // is chosen; an IntersectionObserver would never fire for them.
            if ( el.dataset.isVariable === '1' || ! ( 'IntersectionObserver' in window ) ) {
                initIndicator( el );
                return;
            }

            const observer = new IntersectionObserver(
                function ( entries ) {
                    entries.forEach( function ( entry ) {
                        if ( entry.isIntersecting ) {
                            observer.unobserve( entry.target );
                            initIndicator( entry.target );
                        }
                    } );
                },
                { rootMargin: '100px' }
            );
            observer.observe( el );
        } );
    }

    // Run on DOM ready.
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
