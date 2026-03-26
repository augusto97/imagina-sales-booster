/**
 * Visitors Counter — Frontend JS
 *
 * AJAX polling to update visitor count with fade transition.
 * Vanilla ES6, no jQuery. Uses wsbData global and WSB.fetchData utility.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Simple HTML escape.
     *
     * @param {string} str
     * @returns {string}
     */
    function escapeHtml( str ) {
        var div = document.createElement( 'div' );
        div.appendChild( document.createTextNode( str ) );
        return div.innerHTML;
    }

    /**
     * Update the displayed count with a fade transition.
     *
     * @param {HTMLElement} el     The counter container element.
     * @param {number}      count  New visitor count.
     * @param {object}      config Module config from data attribute.
     */
    function updateCount( el, count, config ) {
        var textEl = el.querySelector( '[data-wsb-vc-text]' );

        if ( ! textEl ) {
            return;
        }

        var message = ( config.message || '{count} people are viewing this right now' )
            .replace( '{count}', formatCount( count, config.displayFormat ) );

        // Fade out, swap text, fade in.
        textEl.classList.add( 'wsb-visitors-counter__text--fading' );

        setTimeout( function () {
            textEl.textContent = message;
            textEl.classList.remove( 'wsb-visitors-counter__text--fading' );
        }, 300 );
    }

    /**
     * Format the count based on display format.
     *
     * @param {number} count         Raw count.
     * @param {string} displayFormat Format type.
     * @returns {string}
     */
    function formatCount( count, displayFormat ) {
        switch ( displayFormat ) {
            case 'rounded':
                if ( count >= 100 ) {
                    return String( Math.round( count / 10 ) * 10 ) + '+';
                }
                if ( count >= 10 ) {
                    return String( Math.round( count / 5 ) * 5 ) + '+';
                }
                return String( count );

            case 'range':
                var low  = Math.max( 1, count - Math.floor( Math.random() * 4 + 2 ) );
                var high = count + Math.floor( Math.random() * 4 + 2 );
                return low + '-' + high;

            case 'exact':
            default:
                return String( count );
        }
    }

    /**
     * Poll the server for updated count data.
     *
     * @param {HTMLElement} el     The counter container element.
     * @param {object}      config Module config.
     */
    function poll( el, config ) {
        // Use WSB.fetchData if available, otherwise fall back to fetch.
        if ( typeof WSB !== 'undefined' && typeof WSB.fetchData === 'function' ) {
            WSB.fetchData( {
                product_id: config.productId,
                modules: [ 'visitors_counter' ],
            } ).then( function ( response ) {
                if ( response && response.visitors_counter && typeof response.visitors_counter.count === 'number' ) {
                    updateCount( el, response.visitors_counter.count, config );
                }
            } ).catch( function () {
                // Silent failure — keep showing last known count.
            } );
        } else if ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) {
            var formData = new FormData();
            formData.append( 'action', 'wsb_dynamic_data' );
            formData.append( 'nonce', wsbData.nonce || '' );
            formData.append( 'data', JSON.stringify( {
                product_id: config.productId,
                modules: [ 'visitors_counter' ],
            } ) );

            fetch( wsbData.ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
            } )
                .then( function ( res ) { return res.json(); } )
                .then( function ( json ) {
                    if ( json && json.success && json.data && json.data.visitors_counter ) {
                        updateCount( el, json.data.visitors_counter.count, config );
                    }
                } )
                .catch( function () {
                    // Silent failure.
                } );
        }
    }

    /**
     * Initialize a single visitors counter element.
     *
     * @param {HTMLElement} el The counter container.
     */
    function initCounter( el ) {
        var config;

        try {
            config = JSON.parse( el.dataset.wsbConfig || '{}' );
        } catch ( e ) {
            config = {};
        }

        var interval = config.updateInterval || 60000;

        // Show the element with fade-in.
        el.classList.add( 'wsb-visitors-counter--visible' );

        // Start polling.
        setInterval( function () {
            poll( el, config );
        }, interval );
    }

    /**
     * Initialize all visitors counters on the page.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-visitors-counter]' );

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
                                initCounter( entry.target );
                            }
                        } );
                    },
                    { rootMargin: '100px' }
                );
                observer.observe( el );
            } else {
                initCounter( el );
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
