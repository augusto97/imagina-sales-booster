/**
 * Personalized Recommendations — Frontend JS
 *
 * Tracks browsing history in a cookie and handles add-to-cart actions.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    var COOKIE_NAME = 'wsb_browsing_cats';
    var MAX_HISTORY = 20;
    var COOKIE_DAYS = 7;

    /**
     * Get a cookie value by name.
     *
     * @param {string} name
     * @returns {string|null}
     */
    function getCookie( name ) {
        var match = document.cookie.match(
            new RegExp( '(?:^|;\\s*)' + name.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) + '=([^;]*)' )
        );
        return match ? decodeURIComponent( match[ 1 ] ) : null;
    }

    /**
     * Set a cookie.
     *
     * @param {string} name
     * @param {string} value
     * @param {number} days
     */
    function setCookie( name, value, days ) {
        var expires = new Date( Date.now() + days * 86400000 ).toUTCString();
        document.cookie = name + '=' + encodeURIComponent( value ) + ';expires=' + expires + ';path=/;SameSite=Lax';
    }

    /**
     * Track the current product's categories in browsing history cookie.
     *
     * @param {HTMLElement} el
     */
    function trackBrowsingHistory( el ) {
        var historyData;

        try {
            historyData = JSON.parse( el.dataset.wsbHistory || '{}' );
        } catch ( e ) {
            return;
        }

        var categories = historyData.categories || [];

        if ( ! categories.length ) {
            return;
        }

        // Get existing history.
        var existing = [];
        var raw = getCookie( COOKIE_NAME );

        if ( raw ) {
            try {
                existing = JSON.parse( raw );
                if ( ! Array.isArray( existing ) ) {
                    existing = [];
                }
            } catch ( e ) {
                existing = [];
            }
        }

        // Add new categories (avoid duplicates).
        categories.forEach( function ( catId ) {
            var id = parseInt( catId, 10 );
            if ( id && existing.indexOf( id ) === -1 ) {
                existing.push( id );
            }
        } );

        // Limit to max history.
        if ( existing.length > MAX_HISTORY ) {
            existing = existing.slice( existing.length - MAX_HISTORY );
        }

        setCookie( COOKIE_NAME, JSON.stringify( existing ), COOKIE_DAYS );
    }

    /**
     * Handle add-to-cart button click for recommended products.
     *
     * @param {Event} e
     */
    function handleAddToCart( e ) {
        var button = e.target.closest( '[data-wsb-add-to-cart]' );

        if ( ! button ) {
            return;
        }

        e.preventDefault();

        var productId = button.dataset.wsbAddToCart;

        if ( ! productId ) {
            return;
        }

        button.classList.add( 'wsb-recommendations__button--loading' );
        button.textContent = '...';

        var formData = new FormData();
        formData.append( 'action', 'wsb_dynamic_data' );
        formData.append( 'data', JSON.stringify( {
            product_id: productId,
            modules: [ 'add_to_cart' ]
        } ) );

        var nonceEl = document.querySelector( '[data-wsb-nonce]' );
        if ( nonceEl ) {
            formData.append( 'nonce', nonceEl.dataset.wsbNonce );
        }

        var ajaxUrl = ( typeof wsbFrontend !== 'undefined' && wsbFrontend.ajaxUrl )
            ? wsbFrontend.ajaxUrl
            : '/wp-admin/admin-ajax.php';

        fetch( ajaxUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        } )
        .then( function () {
            button.textContent = '\u2713';
            button.classList.remove( 'wsb-recommendations__button--loading' );

            setTimeout( function () {
                button.textContent = button.getAttribute( 'aria-label' ) || 'Add to Cart';
            }, 2000 );
        } )
        .catch( function () {
            button.textContent = 'Error';
            button.classList.remove( 'wsb-recommendations__button--loading' );
        } );
    }

    /**
     * Initialize a single recommendations element.
     *
     * @param {HTMLElement} el
     */
    function initRecommendations( el ) {
        // Track browsing history.
        trackBrowsingHistory( el );

        // Show the element.
        el.classList.add( 'wsb-recommendations--visible' );
    }

    /**
     * Initialize all recommendation elements on the page.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-recommendations]' );

        if ( ! elements.length ) {
            return;
        }

        // Delegate add-to-cart clicks.
        document.addEventListener( 'click', handleAddToCart );

        elements.forEach( function ( el ) {
            if ( 'IntersectionObserver' in window ) {
                var observer = new IntersectionObserver(
                    function ( entries ) {
                        entries.forEach( function ( entry ) {
                            if ( entry.isIntersecting ) {
                                observer.unobserve( entry.target );
                                initRecommendations( entry.target );
                            }
                        } );
                    },
                    { rootMargin: '200px' }
                );
                observer.observe( el );
            } else {
                initRecommendations( el );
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
