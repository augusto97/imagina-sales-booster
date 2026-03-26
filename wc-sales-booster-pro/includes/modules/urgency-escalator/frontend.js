/**
 * Urgency Escalator – Frontend JavaScript
 *
 * Periodically recalculates the active threshold and updates
 * the message, color, and animation class accordingly.
 * Vanilla ES6+, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    var ICONS = {
        info:    '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/>',
        warning: '<path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>',
        fire:    '<path d="M13.5.67s.74 2.65.74 4.8c0 2.06-1.35 3.73-3.41 3.73-2.07 0-3.63-1.67-3.63-3.73l.03-.36C5.21 7.51 4 10.62 4 14c0 4.42 3.58 8 8 8s8-3.58 8-8C20 8.61 17.41 3.8 13.5.67zM11.71 19c-1.78 0-3.22-1.4-3.22-3.14 0-1.62 1.05-2.76 2.81-3.12 1.77-.36 3.6-1.21 4.62-2.58.39 1.29.59 2.65.59 4.04 0 2.65-2.15 4.8-4.8 4.8z"/>'
    };

    /**
     * Find the matching threshold for a given number of remaining hours.
     *
     * @param {number} hoursRemaining
     * @param {Array}  thresholds
     * @return {Object|null}
     */
    function getActiveThreshold( hoursRemaining, thresholds ) {
        var sorted = thresholds.slice().sort( function ( a, b ) {
            return b.hours_remaining - a.hours_remaining;
        } );

        var match = null;
        for ( var i = 0; i < sorted.length; i++ ) {
            if ( hoursRemaining <= sorted[ i ].hours_remaining ) {
                match = sorted[ i ];
            }
        }

        if ( ! match && hoursRemaining > 0 ) {
            match = sorted[ 0 ];
        }

        return match;
    }

    /**
     * Update a single urgency escalator element.
     *
     * @param {HTMLElement} el
     */
    function updateEscalator( el ) {
        var endTs      = parseInt( el.getAttribute( 'data-wsb-ue-end' ), 10 );
        var thresholds = JSON.parse( el.getAttribute( 'data-wsb-ue-thresholds' ) || '[]' );

        if ( ! endTs || ! thresholds.length ) {
            return;
        }

        var nowSecs        = Math.floor( Date.now() / 1000 );
        var remainingSecs  = endTs - nowSecs;

        if ( remainingSecs <= 0 ) {
            el.style.display = 'none';
            return;
        }

        var hoursRemaining = remainingSecs / 3600;
        var active         = getActiveThreshold( hoursRemaining, thresholds );

        if ( ! active ) {
            return;
        }

        var messageEl = el.querySelector( '[data-wsb-ue-message]' );
        if ( messageEl ) {
            messageEl.textContent = active.message;
        }

        var color     = active.color || '#6b7280';
        var bg        = active.bg || '#F3F4F6';
        var border    = active.border || '#D1D5DB';
        var animation = active.animation || 'none';

        el.style.setProperty( '--wsb-ue-text', color );
        el.style.setProperty( '--wsb-ue-icon', color );
        el.style.setProperty( '--wsb-ue-bg', bg );
        el.style.setProperty( '--wsb-ue-border', border );

        // Update animation class.
        el.classList.remove( 'wsb-urgency-escalator--pulse', 'wsb-urgency-escalator--shake' );
        if ( animation !== 'none' ) {
            el.classList.add( 'wsb-urgency-escalator--' + animation );
        }

        // Update icon.
        var iconName = active.icon || 'info';
        var iconSvg  = ICONS[ iconName ] || ICONS.info;
        var iconEl   = el.querySelector( '.wsb-urgency-escalator__icon svg' );
        if ( iconEl ) {
            iconEl.innerHTML = iconSvg;
        }
    }

    /**
     * Initialize all urgency escalator instances.
     */
    function init() {
        var elements = document.querySelectorAll( '[data-wsb-module="urgency_escalator"]' );

        if ( ! elements.length ) {
            return;
        }

        // Initial update.
        elements.forEach( updateEscalator );

        // Update every 60 seconds.
        setInterval( function () {
            elements.forEach( updateEscalator );
        }, 60000 );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
