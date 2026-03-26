/**
 * Geolocation — Frontend JS
 *
 * Caches geo data in a cookie and provides location context to other modules.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    var COOKIE_NAME = 'wsb_geo';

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
     * @param {number} hours
     */
    function setCookie( name, value, hours ) {
        var expires = new Date( Date.now() + hours * 3600000 ).toUTCString();
        document.cookie = name + '=' + encodeURIComponent( value ) + ';expires=' + expires + ';path=/;SameSite=Lax';
    }

    /**
     * Store geo data in cookie for caching.
     *
     * @param {HTMLElement} el
     * @param {number}      cacheHours
     */
    function cacheGeoData( el, cacheHours ) {
        var data = {
            country: el.dataset.country || '',
            country_code: el.dataset.countryCode || '',
            state: el.dataset.state || '',
            city: el.dataset.city || ''
        };

        if ( data.country_code ) {
            setCookie( COOKIE_NAME, JSON.stringify( data ), cacheHours );
        }
    }

    /**
     * Dispatch a custom event with geo data for other modules.
     *
     * @param {HTMLElement} el
     */
    function dispatchGeoEvent( el ) {
        var detail = {
            country: el.dataset.country || '',
            countryCode: el.dataset.countryCode || '',
            state: el.dataset.state || '',
            city: el.dataset.city || ''
        };

        document.dispatchEvent( new CustomEvent( 'wsb:geolocation', { detail: detail } ) );
    }

    /**
     * Initialize a single geolocation element.
     *
     * @param {HTMLElement} el
     */
    function initGeolocation( el ) {
        var config;

        try {
            config = JSON.parse( el.dataset.wsbConfig || '{}' );
        } catch ( e ) {
            config = {};
        }

        var cacheHours = config.cacheHours || 24;

        // Cache the geo data in a cookie if not already cached.
        var existing = getCookie( COOKIE_NAME );
        if ( ! existing ) {
            cacheGeoData( el, cacheHours );
        }

        // Dispatch event for other modules.
        dispatchGeoEvent( el );

        // Show the element with animation.
        el.classList.add( 'wsb-geolocation--visible' );
    }

    /**
     * Initialize all geolocation elements on the page.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-geolocation]' );

        if ( ! elements.length ) {
            return;
        }

        elements.forEach( function ( el ) {
            initGeolocation( el );
        } );
    }

    // Run on DOM ready.
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
