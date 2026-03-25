/**
 * Countdown Timer — Frontend JS
 *
 * Handles countdown logic for fixed and evergreen types.
 * Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    const COOKIE_PREFIX = 'wsb_ct_eg_';
    const URGENT_THRESHOLD_MS = 3600000; // 1 hour

    /**
     * Get a cookie value by name.
     *
     * @param {string} name
     * @returns {string|null}
     */
    function getCookie( name ) {
        const match = document.cookie.match(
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
        const expires = new Date( Date.now() + hours * 3600000 ).toUTCString();
        document.cookie = name + '=' + encodeURIComponent( value ) + ';expires=' + expires + ';path=/;SameSite=Lax';
    }

    /**
     * Pad a number to 2 digits.
     *
     * @param {number} num
     * @returns {string}
     */
    function pad( num ) {
        return String( num ).padStart( 2, '0' );
    }

    /**
     * Calculate time remaining.
     *
     * @param {number} endMs - End time in milliseconds.
     * @returns {object|null} - { days, hours, minutes, seconds, totalMs } or null if expired.
     */
    function getTimeRemaining( endMs ) {
        const totalMs = endMs - Date.now();

        if ( totalMs <= 0 ) {
            return null;
        }

        const totalSeconds = Math.floor( totalMs / 1000 );
        const days    = Math.floor( totalSeconds / 86400 );
        const hours   = Math.floor( ( totalSeconds % 86400 ) / 3600 );
        const minutes = Math.floor( ( totalSeconds % 3600 ) / 60 );
        const seconds = totalSeconds % 60;

        return { days, hours, minutes, seconds, totalMs };
    }

    /**
     * Resolve the end time for a countdown element.
     *
     * @param {HTMLElement} el
     * @returns {number|null} - End time in ms, or null.
     */
    function resolveEndTime( el ) {
        const type      = el.dataset.type || 'fixed';
        const rawEnd    = el.dataset.endTime || '';
        const productId = el.dataset.productId || '0';

        if ( type === 'evergreen' ) {
            const cookieName = COOKIE_PREFIX + productId;
            const stored = getCookie( cookieName );

            if ( stored ) {
                const storedMs = parseInt( stored, 10 );
                if ( ! isNaN( storedMs ) && storedMs > Date.now() ) {
                    return storedMs;
                }
            }

            // First visit: set new end time.
            const durationHours = parseInt( el.dataset.evergreenDuration, 10 ) || 24;
            const endMs = Date.now() + durationHours * 3600000;
            setCookie( cookieName, String( endMs ), durationHours );
            return endMs;
        }

        // Fixed type.
        if ( ! rawEnd || rawEnd === 'evergreen' ) {
            return null;
        }

        const parsed = new Date( rawEnd ).getTime();
        return isNaN( parsed ) ? null : parsed;
    }

    /**
     * Update the DOM elements of a countdown.
     *
     * @param {HTMLElement} el
     * @param {object}      remaining - from getTimeRemaining()
     */
    function updateDisplay( el, remaining ) {
        const showDays = el.dataset.showDays !== '0';

        const daysEl    = el.querySelector( '[data-wsb-ct-days]' );
        const hoursEl   = el.querySelector( '[data-wsb-ct-hours]' );
        const minutesEl = el.querySelector( '[data-wsb-ct-minutes]' );
        const secondsEl = el.querySelector( '[data-wsb-ct-seconds]' );

        if ( daysEl && showDays ) {
            daysEl.textContent = pad( remaining.days );
        }

        // If days are hidden, add them to hours.
        const displayHours = showDays ? remaining.hours : remaining.days * 24 + remaining.hours;

        if ( hoursEl ) {
            hoursEl.textContent = pad( displayHours );
        }
        if ( minutesEl ) {
            minutesEl.textContent = pad( remaining.minutes );
        }
        if ( secondsEl ) {
            secondsEl.textContent = pad( remaining.seconds );
        }

        // Urgency class when less than 1 hour remains.
        if ( remaining.totalMs <= URGENT_THRESHOLD_MS ) {
            el.classList.add( 'wsb-countdown--urgent' );
        }
    }

    /**
     * Handle countdown expiry.
     *
     * @param {HTMLElement} el
     */
    function handleExpiry( el ) {
        const expiredMsg = el.dataset.expiredMessage || '';

        if ( expiredMsg ) {
            el.setAttribute( 'data-wsb-expired', 'true' );
            const expiredEl = el.querySelector( '[data-wsb-ct-expired]' );
            if ( expiredEl ) {
                expiredEl.textContent = expiredMsg;
                expiredEl.style.display = '';
            }
        } else {
            // No message configured — hide the entire countdown.
            el.style.display = 'none';
        }
    }

    /**
     * Initialize a single countdown element.
     *
     * @param {HTMLElement} el
     */
    function initCountdown( el ) {
        const endMs = resolveEndTime( el );

        if ( ! endMs ) {
            el.style.display = 'none';
            return;
        }

        // Initial render.
        const remaining = getTimeRemaining( endMs );

        if ( ! remaining ) {
            handleExpiry( el );
            el.classList.add( 'wsb-countdown--active' );
            return;
        }

        updateDisplay( el, remaining );
        el.classList.add( 'wsb-countdown--active' );

        // Tick every second.
        const interval = setInterval( function () {
            const r = getTimeRemaining( endMs );

            if ( ! r ) {
                clearInterval( interval );
                handleExpiry( el );
                return;
            }

            updateDisplay( el, r );
        }, 1000 );
    }

    /**
     * Initialize all countdown timers on the page.
     */
    function init() {
        const elements = document.querySelectorAll( '[data-wsb-countdown]' );

        if ( ! elements.length ) {
            return;
        }

        elements.forEach( function ( el ) {
            // Use IntersectionObserver for below-fold countdowns.
            if ( 'IntersectionObserver' in window ) {
                const observer = new IntersectionObserver(
                    function ( entries ) {
                        entries.forEach( function ( entry ) {
                            if ( entry.isIntersecting ) {
                                observer.unobserve( entry.target );
                                initCountdown( entry.target );
                            }
                        } );
                    },
                    { rootMargin: '200px' }
                );
                observer.observe( el );
            } else {
                initCountdown( el );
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
