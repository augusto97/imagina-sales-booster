/**
 * Chat Button — Frontend Script
 *
 * Click handler for WhatsApp/email links, and real-time availability
 * checking based on configured business hours.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */
( function () {
    'use strict';

    const CONTAINER_SELECTOR = '[data-wsb-chat-button]';
    const STATUS_SELECTOR    = '[data-wsb-cb-status]';
    const ONLINE_CLASS       = 'wsb-chat-button__status--online';
    const OFFLINE_CLASS      = 'wsb-chat-button__status--offline';

    /**
     * Initialise all chat button instances on the page.
     */
    function init() {
        var containers = document.querySelectorAll( CONTAINER_SELECTOR );
        containers.forEach( setupContainer );
    }

    /**
     * Set up a single chat button container.
     *
     * @param {HTMLElement} container The chat button wrapper.
     */
    function setupContainer( container ) {
        var availabilityData = container.getAttribute( 'data-wsb-cb-availability' );
        if ( ! availabilityData ) {
            return;
        }

        var availability;
        try {
            availability = JSON.parse( availabilityData );
        } catch ( e ) {
            return;
        }

        // Initial check.
        updateStatus( container, availability );

        // Re-check every 60 seconds.
        setInterval( function () {
            updateStatus( container, availability );
        }, 60000 );
    }

    /**
     * Update the online/offline status indicator.
     *
     * @param {HTMLElement} container    The chat button wrapper.
     * @param {Object}      availability Availability config { from, to, days }.
     */
    function updateStatus( container, availability ) {
        var statusDot = container.querySelector( STATUS_SELECTOR );
        if ( ! statusDot ) {
            return;
        }

        var isOnline = checkAvailability( availability );

        if ( isOnline ) {
            statusDot.classList.add( ONLINE_CLASS );
            statusDot.classList.remove( OFFLINE_CLASS );
            statusDot.setAttribute( 'aria-label', 'Online' );
        } else {
            statusDot.classList.add( OFFLINE_CLASS );
            statusDot.classList.remove( ONLINE_CLASS );
            statusDot.setAttribute( 'aria-label', 'Offline' );
        }
    }

    /**
     * Check if the current time falls within availability hours.
     *
     * Uses the visitor's local time for simplicity. The server-side
     * render uses the configured timezone for initial state.
     *
     * @param {Object} availability Config with from, to, days.
     * @return {boolean} True if currently available.
     */
    function checkAvailability( availability ) {
        var now  = new Date();
        var day  = now.getDay(); // 0=Sun, 1=Mon, ...6=Sat

        // Convert JS day (0=Sun) to ISO day (1=Mon, 7=Sun).
        var isoDay = day === 0 ? 7 : day;

        // Check day.
        var allowedDays = availability.days || [ 1, 2, 3, 4, 5 ];
        if ( allowedDays.indexOf( isoDay ) === -1 ) {
            return false;
        }

        // Check time.
        var from = availability.from || '09:00';
        var to   = availability.to || '18:00';

        var hours   = String( now.getHours() ).padStart( 2, '0' );
        var minutes = String( now.getMinutes() ).padStart( 2, '0' );
        var current = hours + ':' + minutes;

        return ( current >= from && current <= to );
    }

    /* -----------------------------------------------------------
       Boot
       ----------------------------------------------------------- */
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
