/**
 * Savings Calculator — Frontend JS
 *
 * Handles variation change updates for variable products.
 * Recalculates savings display when a different variation is selected.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Format a price according to WooCommerce currency settings.
     *
     * @param {number} amount     The price amount.
     * @param {object} currencyArgs Currency formatting config.
     * @returns {string} Formatted price string.
     */
    function formatPrice( amount, currencyArgs ) {
        if ( ! currencyArgs ) {
            return amount.toFixed( 2 );
        }

        const decimals    = ( currencyArgs.decimals !== undefined && currencyArgs.decimals !== '' ) ? parseInt( currencyArgs.decimals, 10 ) : 2;
        const decimalSep  = currencyArgs.decimal_sep || '.';
        const thousandSep = currencyArgs.thousand_sep !== undefined ? currencyArgs.thousand_sep : ',';
        const symbol      = currencyArgs.symbol || '$';
        const format      = currencyArgs.price_format || '%1$s%2$s';

        // Format the number.
        const fixed    = Math.abs( amount ).toFixed( decimals );
        const parts    = fixed.split( '.' );
        const intPart  = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, thousandSep );
        const decPart  = parts.length > 1 ? decimalSep + parts[ 1 ] : '';
        const formatted = intPart + decPart;

        // Apply WooCommerce price format.
        return format.replace( '%1$s', symbol ).replace( '%2$s', formatted );
    }

    /**
     * Parse the savings config from data attribute.
     *
     * @param {HTMLElement} el
     * @returns {object|null}
     */
    function parseConfig( el ) {
        try {
            return JSON.parse( el.dataset.savingsConfig || 'null' );
        } catch ( e ) {
            return null;
        }
    }

    /**
     * Build the savings message for a specific variation.
     *
     * @param {number} regular      Regular price.
     * @param {number} sale         Sale price.
     * @param {object} config       Savings config.
     * @returns {string} The formatted message.
     */
    function buildVariationMessage( regular, sale, config ) {
        if ( regular <= 0 || sale >= regular ) {
            return '';
        }

        const savingsAmount  = regular - sale;
        const savingsPercent = Math.round( ( savingsAmount / regular ) * 100 );
        const formattedAmount = formatPrice( savingsAmount, config.currencyArgs );

        let message = config.messageFormat || 'You save {savings_amount} ({savings_percent}%)';

        const amountDisplay  = config.showAmount ? formattedAmount : '';
        const percentDisplay = config.showPercent ? savingsPercent + '%' : '';

        message = message.replace( '{savings_amount}', amountDisplay );
        message = message.replace( '{savings_percent}', percentDisplay );
        message = message.replace( '{regular_price}', formatPrice( regular, config.currencyArgs ) );
        message = message.replace( '{sale_price}', formatPrice( sale, config.currencyArgs ) );

        // Clean up empty parentheses.
        message = message.replace( /\(\s*\)/g, '' );
        message = message.replace( /\s{2,}/g, ' ' ).trim();

        return message;
    }

    /**
     * Update the savings display for a variation.
     *
     * @param {HTMLElement} el
     * @param {object}      variation WooCommerce variation data.
     */
    function updateForVariation( el, variation ) {
        const config = parseConfig( el );

        if ( ! config ) {
            return;
        }

        const textEl = el.querySelector( '[data-wsb-savings-text]' );

        if ( ! textEl ) {
            return;
        }

        // Get prices from variation data.
        let regular = 0;
        let sale    = 0;

        if ( variation && variation.variation_id && config.variations ) {
            const vData = config.variations[ variation.variation_id ];
            if ( vData ) {
                regular = parseFloat( vData.regular ) || 0;
                sale    = parseFloat( vData.sale ) || 0;
            }
        } else if ( variation ) {
            // Fallback: parse from variation display prices.
            regular = parseFloat( variation.display_regular_price ) || 0;
            sale    = parseFloat( variation.display_price ) || 0;
        }

        if ( regular <= 0 || sale >= regular ) {
            el.style.display = 'none';
            return;
        }

        const message = buildVariationMessage( regular, sale, config );

        if ( ! message ) {
            el.style.display = 'none';
            return;
        }

        el.style.display = '';
        textEl.textContent = message;

        // Trigger highlight animation.
        el.classList.remove( 'wsb-savings--updated' );
        void el.offsetWidth; // Force reflow.
        el.classList.add( 'wsb-savings--updated' );
    }

    /**
     * Bridge WooCommerce jQuery variation events to handle savings updates.
     *
     * @param {HTMLElement} el
     */
    function bridgeVariationEvents( el ) {
        var form = document.querySelector( 'form.variations_form' );

        if ( ! form ) {
            return;
        }

        if ( window.jQuery ) {
            window.jQuery( form ).on( 'found_variation', function ( event, variation ) {
                updateForVariation( el, variation );
            } );

            window.jQuery( form ).on( 'reset_data', function () {
                // Reset to range display or hide.
                var textEl = el.querySelector( '[data-wsb-savings-text]' );
                var originalText = el.dataset.originalText;

                if ( textEl && originalText ) {
                    textEl.textContent = originalText;
                    el.style.display = '';
                }
            } );
        }
    }

    /**
     * Initialize a single savings calculator element.
     *
     * @param {HTMLElement} el
     */
    function initSavings( el ) {
        var isVariable = el.dataset.isVariable === '1';
        var textEl     = el.querySelector( '[data-wsb-savings-text]' );

        // Store original text for reset.
        if ( textEl ) {
            el.dataset.originalText = textEl.textContent;
        }

        // Show the element.
        el.classList.add( 'wsb-savings--visible' );

        // For variable products, set up variation listeners.
        if ( isVariable ) {
            bridgeVariationEvents( el );
        }
    }

    /**
     * Initialize all savings calculators on the page.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-savings]' );

        if ( ! elements.length ) {
            return;
        }

        elements.forEach( function ( el ) {
            if ( 'IntersectionObserver' in window ) {
                var observer = new IntersectionObserver(
                    function ( entries ) {
                        entries.forEach( function ( entry ) {
                            if ( entry.isIntersecting ) {
                                observer.unobserve( entry.target );
                                initSavings( entry.target );
                            }
                        } );
                    },
                    { rootMargin: '100px' }
                );
                observer.observe( el );
            } else {
                initSavings( el );
            }
        } );
    }

    // Run on DOM ready.
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
