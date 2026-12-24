/**
 * Countdown Timer — Frontend JS
 *
 * The server renders the real remaining time; this keeps it ticking.
 * - fixed / recurring: end time comes as ISO 8601 with offset (same instant
 *   for every visitor, whatever their timezone).
 * - evergreen: a per-visitor end time kept in a cookie per product.
 * - variable products: follows the chosen variation's own sale end.
 * Vanilla ES6, no jQuery required (jQuery only to hear WooCommerce's
 * variation events).
 *
 * @package WSB_Pro
 */

( function () {
    'use strict';

    const COOKIE_PREFIX = 'wsb_ct_eg_';
    const URGENT_THRESHOLD_MS = 3600000; // 1 hour

    function getCookie( name ) {
        const match = document.cookie.match(
            new RegExp( '(?:^|;\\s*)' + name.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) + '=([^;]*)' )
        );
        return match ? decodeURIComponent( match[ 1 ] ) : null;
    }

    function setCookie( name, value, hours ) {
        const expires = new Date( Date.now() + hours * 3600000 ).toUTCString();
        document.cookie = name + '=' + encodeURIComponent( value ) + ';expires=' + expires + ';path=/;SameSite=Lax';
    }

    function pad( num ) {
        return String( num ).padStart( 2, '0' );
    }

    function getTimeRemaining( endMs ) {
        const totalMs = endMs - Date.now();
        if ( totalMs <= 0 ) return null;

        const totalSeconds = Math.floor( totalMs / 1000 );
        return {
            days: Math.floor( totalSeconds / 86400 ),
            hours: Math.floor( ( totalSeconds % 86400 ) / 3600 ),
            minutes: Math.floor( ( totalSeconds % 3600 ) / 60 ),
            seconds: totalSeconds % 60,
            totalMs: totalMs,
        };
    }

    function parseEnd( raw ) {
        if ( ! raw || raw === 'evergreen' ) return null;
        const ms = new Date( raw ).getTime();
        return isNaN( ms ) ? null : ms;
    }

    function resolveEndTime( el ) {
        if ( ( el.dataset.type || 'fixed' ) === 'evergreen' ) {
            const cookieName = COOKIE_PREFIX + ( el.dataset.productId || '0' );
            const stored = parseInt( getCookie( cookieName ) || '', 10 );
            if ( ! isNaN( stored ) && stored > Date.now() ) return stored;

            // First visit (or the previous one ran out): a fresh countdown.
            const hours = parseInt( el.dataset.evergreenDuration, 10 ) || 24;
            const endMs = Date.now() + hours * 3600000;
            setCookie( cookieName, String( endMs ), hours );
            return endMs;
        }
        return parseEnd( el.dataset.endTime );
    }

    function updateDisplay( el, r ) {
        const showDays = el.dataset.showDays !== '0';
        const set = function ( sel, v ) {
            const node = el.querySelector( sel );
            if ( node && node.textContent !== v ) node.textContent = v;
        };
        if ( showDays ) set( '[data-wsb-ct-days]', pad( r.days ) );
        set( '[data-wsb-ct-hours]', pad( showDays ? r.hours : r.days * 24 + r.hours ) );
        set( '[data-wsb-ct-minutes]', pad( r.minutes ) );
        set( '[data-wsb-ct-seconds]', pad( r.seconds ) );
        el.classList.toggle( 'wsb-countdown--urgent', r.totalMs <= URGENT_THRESHOLD_MS );
        if ( el.dataset.design === 'circular' ) {
            const dial = function ( name, share ) {
                const node = el.querySelector( '[data-wsb-ct-' + name + ']' );
                if ( node ) node.parentNode.style.setProperty( '--p', Math.min( 100, share * 100 ).toFixed( 1 ) );
            };
            dial( 'days', r.days / Math.max( 1, Math.ceil( ( parseInt( el.dataset.period, 10 ) || 0 ) / 86400 ) ) );
            dial( 'hours', ( showDays ? r.hours : r.days * 24 + r.hours ) / 24 );
            dial( 'minutes', r.minutes / 60 );
            dial( 'seconds', r.seconds / 60 );
        }

        // Progress-bar design: share of the offer's period still left.
        const fill = el.querySelector( '[data-wsb-ct-fill]' );
        const period = parseInt( el.dataset.period, 10 ) * 1000;
        if ( fill && period > 0 ) {
            fill.style.width = Math.max( 0, Math.min( 100, r.totalMs / period * 100 ) ).toFixed( 2 ) + '%';
        }
    }

    function showRunning( el ) {
        el.hidden = false;
        el.classList.remove( 'wsb-countdown--expired' );
        [ '[data-wsb-ct-header]', '.wsb-countdown__timer', '.wsb-countdown__progress' ].forEach( function ( s ) {
            const n = el.querySelector( s );
            if ( n ) n.hidden = false;
        } );
        const ex = el.querySelector( '[data-wsb-ct-expired]' );
        if ( ex ) ex.hidden = true;
    }

    function handleExpiry( el ) {
        const msg = el.dataset.expiredMessage || '';
        if ( ! msg ) {
            el.hidden = true; // "hide" action
            return;
        }
        el.classList.add( 'wsb-countdown--expired' );
        [ '[data-wsb-ct-header]', '.wsb-countdown__timer', '.wsb-countdown__progress' ].forEach( function ( s ) {
            const n = el.querySelector( s );
            if ( n ) n.hidden = true;
        } );
        const ex = el.querySelector( '[data-wsb-ct-expired]' );
        if ( ex ) {
            ex.textContent = msg;
            ex.hidden = false;
        }
    }

    /**
     * (Re)start ticking towards endMs. Safe to call again: a variation
     * change restarts the same element with another end time.
     */
    function start( el, endMs ) {
        if ( el._wsbTimer ) clearInterval( el._wsbTimer );
        el._wsbTimer = null;

        if ( ! endMs ) {
            el.hidden = true;
            return;
        }

        const first = getTimeRemaining( endMs );
        if ( ! first ) {
            handleExpiry( el );
            return;
        }
        // "Only in the last N days": this variation's sale ends later than that.
        if ( el.dataset.within && first.totalMs > el.dataset.within * 1000 ) {
            el.hidden = true;
            return;
        }
        showRunning( el );
        updateDisplay( el, first );
        el.classList.add( 'wsb-countdown--active' );

        el._wsbTimer = setInterval( function () {
            const r = getTimeRemaining( endMs );
            if ( ! r ) {
                clearInterval( el._wsbTimer );
                el._wsbTimer = null;
                handleExpiry( el );
                return;
            }
            updateDisplay( el, r );
        }, 1000 );
    }

    /* Variable product: each variation has its own sale end. */
    function followVariations( el ) {
        let ends;
        try { ends = JSON.parse( el.dataset.variationEnds || 'null' ); } catch ( e ) { ends = null; }
        if ( ! ends || ! window.jQuery ) return;

        const form = document.querySelector( 'form.variations_form' );
        if ( ! form ) return;
        const $form = window.jQuery( form );
        const defaultEnd = parseEnd( el.dataset.endTime );

        $form.on( 'found_variation', function ( e, v ) {
            // A variation that is not on sale has no offer to count down.
            start( el, parseEnd( ends[ v.variation_id ] ) );
        } );
        $form.on( 'reset_data', function () {
            start( el, defaultEnd );
        } );
    }

    function initCountdown( el ) {
        if ( el.dataset.wsbCtInit ) return;
        el.dataset.wsbCtInit = '1';
        // Already expired on the server: nothing to tick.
        if ( ! el.classList.contains( 'wsb-countdown--expired' ) ) start( el, resolveEndTime( el ) );
    }

    function init() {
        document.querySelectorAll( '[data-wsb-countdown]' ).forEach( function ( el ) {
            // Variation choices can happen before the timer scrolls into view.
            followVariations( el );

            // Below the fold: start ticking when it comes near the viewport
            // (the server already printed the right time).
            if ( 'IntersectionObserver' in window ) {
                const observer = new IntersectionObserver( function ( entries ) {
                    entries.forEach( function ( entry ) {
                        if ( entry.isIntersecting ) {
                            observer.unobserve( entry.target );
                            initCountdown( entry.target );
                        }
                    } );
                }, { rootMargin: '200px' } );
                observer.observe( el );
            } else {
                initCountdown( el );
            }
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
