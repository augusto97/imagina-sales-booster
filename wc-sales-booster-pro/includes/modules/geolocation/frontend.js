/**
 * Geolocation — Frontend JS
 *
 * Caches geo data in a cookie and dispatches event for other modules.
 */
( function () {
    'use strict';

    var COOKIE = 'wsb_geo';

    function getCookie( name ) {
        var m = document.cookie.match( new RegExp( '(?:^|;\\s*)' + name.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) + '=([^;]*)' ) );
        return m ? decodeURIComponent( m[1] ) : null;
    }

    function setCookie( name, value, hours ) {
        var exp = new Date( Date.now() + hours * 3600000 ).toUTCString();
        document.cookie = name + '=' + encodeURIComponent( value ) + ';expires=' + exp + ';path=/;SameSite=Lax';
    }

    function initGeo( el ) {
        var config;
        try { config = JSON.parse( el.dataset.wsbConfig || '{}' ); } catch ( e ) { config = {}; }

        var hours = config.cacheHours || 24;

        // Cache in cookie if not already.
        if ( ! getCookie( COOKIE ) && el.dataset.countryCode ) {
            setCookie( COOKIE, JSON.stringify( {
                country: el.dataset.country || '',
                country_code: el.dataset.countryCode || '',
                state: el.dataset.state || '',
                city: el.dataset.city || '',
            } ), hours );
        }

        // Dispatch event for other modules (Rule Engine, Delivery Estimator, etc.).
        document.dispatchEvent( new CustomEvent( 'wsb:geolocation', {
            detail: {
                country: el.dataset.country || '',
                countryCode: el.dataset.countryCode || '',
                state: el.dataset.state || '',
                city: el.dataset.city || '',
            },
        } ) );

        // Show with animation.
        el.classList.add( 'wsb-geo--visible' );
    }

    function init() {
        var els = document.querySelectorAll( '[data-wsb-geolocation]' );
        els.forEach( initGeo );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
