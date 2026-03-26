/**
 * Delivery Estimator — Frontend Script
 *
 * Live countdown to cutoff time (updates every minute). Recalculates
 * the delivery date when cutoff passes.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */
( function () {
    'use strict';

    const BLOCK_SELECTOR = '[data-wsb-delivery]';
    const UPDATE_INTERVAL = 60000; // 1 minute.

    /**
     * Initialise all delivery estimator blocks on the page.
     */
    function init() {
        const blocks = document.querySelectorAll( BLOCK_SELECTOR );
        blocks.forEach( setupBlock );
    }

    /**
     * Set up a single delivery estimator block.
     *
     * @param {HTMLElement} block The estimator wrapper element.
     */
    function setupBlock( block ) {
        const cutoffTime      = block.getAttribute( 'data-cutoff-time' );      // "14:00"
        const shippingDays    = parseInt( block.getAttribute( 'data-shipping-days' ), 10 ) || 2;
        const excludeWeekends = block.getAttribute( 'data-exclude-weekends' ) === '1';
        const messageTemplate = block.getAttribute( 'data-message-template' ) || '';
        const deliveryLabel   = block.getAttribute( 'data-delivery-label' ) || 'Estimated delivery';
        let nonBusiness       = [];

        try {
            nonBusiness = JSON.parse( block.getAttribute( 'data-non-business' ) || '[]' );
        } catch ( e ) {
            nonBusiness = [];
        }

        const messageEl   = block.querySelector( '[data-wsb-de-message]' );
        const countdownEl = block.querySelector( '[data-wsb-de-countdown]' );
        const timeEl      = block.querySelector( '[data-wsb-de-time]' );
        const dateEl      = block.querySelector( '[data-wsb-de-date]' );

        /**
         * Update the countdown and delivery date.
         */
        function update() {
            const now       = new Date();
            const cutoff    = getCutoffToday( cutoffTime );
            const remaining = cutoff.getTime() - now.getTime();

            if ( remaining > 0 ) {
                // Before cutoff: show countdown.
                const hours   = Math.floor( remaining / 3600000 );
                const minutes = Math.floor( ( remaining % 3600000 ) / 60000 );
                let timeStr   = '';

                if ( hours > 0 ) {
                    timeStr += hours + 'h ';
                }
                timeStr += minutes + 'm';

                if ( timeEl ) {
                    timeEl.textContent = timeStr;
                }
                if ( countdownEl ) {
                    countdownEl.style.display = '';
                }

                // Calculate delivery date from today.
                const deliveryDate = calculateDeliveryDate( now, shippingDays, excludeWeekends, nonBusiness );
                updateDateDisplay( dateEl, deliveryDate, deliveryLabel );
                updateMessage( messageEl, messageTemplate, timeStr, deliveryDate );
            } else {
                // After cutoff: hide countdown, recalculate from tomorrow.
                if ( countdownEl ) {
                    countdownEl.style.display = 'none';
                }

                const tomorrow     = new Date( now );
                tomorrow.setDate( tomorrow.getDate() + 1 );
                const deliveryDate = calculateDeliveryDate( tomorrow, shippingDays, excludeWeekends, nonBusiness );
                updateDateDisplay( dateEl, deliveryDate, deliveryLabel );

                // Update message without countdown context.
                if ( messageEl ) {
                    messageEl.textContent = deliveryLabel + ': ' + formatDate( deliveryDate );
                }
            }
        }

        // Initial update and interval.
        update();
        setInterval( update, UPDATE_INTERVAL );
    }

    /**
     * Get today's cutoff as a Date object.
     *
     * @param {string} cutoffTime "HH:MM" string.
     * @return {Date}
     */
    function getCutoffToday( cutoffTime ) {
        const parts = cutoffTime.split( ':' );
        const now   = new Date();
        now.setHours( parseInt( parts[0], 10 ) || 14, parseInt( parts[1], 10 ) || 0, 0, 0 );
        return now;
    }

    /**
     * Calculate delivery date by adding business days.
     *
     * @param {Date}    startDate       Start date.
     * @param {number}  shippingDays    Number of business days.
     * @param {boolean} excludeWeekends Skip Saturday/Sunday.
     * @param {Array}   nonBusiness     Array of "YYYY-MM-DD" strings.
     * @return {Date}
     */
    function calculateDeliveryDate( startDate, shippingDays, excludeWeekends, nonBusiness ) {
        const date     = new Date( startDate );
        let daysAdded  = 0;
        let iterations = 0;
        const maxIter  = shippingDays + 60;

        while ( daysAdded < shippingDays && iterations < maxIter ) {
            date.setDate( date.getDate() + 1 );
            iterations++;

            const dow = date.getDay(); // 0=Sun, 6=Sat.
            if ( excludeWeekends && ( dow === 0 || dow === 6 ) ) {
                continue;
            }

            const dateStr = formatDateISO( date );
            if ( nonBusiness.indexOf( dateStr ) !== -1 ) {
                continue;
            }

            daysAdded++;
        }

        return date;
    }

    /**
     * Format a date as "YYYY-MM-DD".
     *
     * @param {Date} date
     * @return {string}
     */
    function formatDateISO( date ) {
        const y = date.getFullYear();
        const m = String( date.getMonth() + 1 ).padStart( 2, '0' );
        const d = String( date.getDate() ).padStart( 2, '0' );
        return y + '-' + m + '-' + d;
    }

    /**
     * Format a date for user-facing display.
     * Produces a locale-friendly "Weekday, Month Day" format.
     *
     * @param {Date} date
     * @return {string}
     */
    function formatDate( date ) {
        try {
            return date.toLocaleDateString( undefined, {
                weekday: 'long',
                month:   'long',
                day:     'numeric',
            } );
        } catch ( e ) {
            return date.toDateString();
        }
    }

    /**
     * Update the delivery date display element.
     *
     * @param {HTMLElement|null} el    The date container.
     * @param {Date}             date  The delivery date.
     * @param {string}           label The delivery label text.
     */
    function updateDateDisplay( el, date, label ) {
        if ( ! el ) {
            return;
        }
        el.innerHTML = '<span class="wsb-delivery-estimator__date-label">' +
            escapeHtml( label ) + ':</span> <strong>' + escapeHtml( formatDate( date ) ) + '</strong>';
    }

    /**
     * Update the main message with merge tags replaced.
     *
     * @param {HTMLElement|null} el       The message element.
     * @param {string}           template Template with {time_remaining} and {delivery_date}.
     * @param {string}           time     The remaining time string.
     * @param {Date}             date     The delivery date.
     */
    function updateMessage( el, template, time, date ) {
        if ( ! el || ! template ) {
            return;
        }
        let text = template;
        text = text.replace( '{time_remaining}', time );
        text = text.replace( '{delivery_date}', formatDate( date ) );
        el.textContent = text;
    }

    /**
     * Simple HTML entity escape.
     *
     * @param {string} str
     * @return {string}
     */
    function escapeHtml( str ) {
        const div = document.createElement( 'div' );
        div.appendChild( document.createTextNode( str ) );
        return div.innerHTML;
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
