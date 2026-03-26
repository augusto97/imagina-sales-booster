/**
 * Size Guide – Frontend JavaScript
 *
 * Handles modal/expandable open/close, unit toggle (cm/inches),
 * and keyboard accessibility.
 * Vanilla ES6+, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    var CM_TO_INCH = 0.393701;
    var INCH_TO_CM = 2.54;

    /**
     * Open the size guide content.
     *
     * @param {HTMLElement} container The size guide container.
     */
    function openGuide( container ) {
        var content = container.querySelector( '[data-wsb-sg-content]' );
        var trigger = container.querySelector( '[data-wsb-sg-trigger]' );
        if ( ! content ) {
            return;
        }

        content.classList.add( 'wsb-size-guide__content--open' );
        content.setAttribute( 'aria-hidden', 'false' );
        if ( trigger ) {
            trigger.setAttribute( 'aria-expanded', 'true' );
        }

        // Trap focus in modal.
        var display = container.getAttribute( 'data-wsb-sg-display' );
        if ( display === 'modal' ) {
            document.body.style.overflow = 'hidden';

            var closeBtn = content.querySelector( '[data-wsb-sg-close]' );
            if ( closeBtn ) {
                closeBtn.focus();
            }
        }
    }

    /**
     * Close the size guide content.
     *
     * @param {HTMLElement} container The size guide container.
     */
    function closeGuide( container ) {
        var content = container.querySelector( '[data-wsb-sg-content]' );
        var trigger = container.querySelector( '[data-wsb-sg-trigger]' );
        if ( ! content ) {
            return;
        }

        content.classList.remove( 'wsb-size-guide__content--open' );
        content.setAttribute( 'aria-hidden', 'true' );
        if ( trigger ) {
            trigger.setAttribute( 'aria-expanded', 'false' );
            trigger.focus();
        }

        document.body.style.overflow = '';
    }

    /**
     * Convert table cell values between cm and inches.
     *
     * @param {HTMLElement} container The size guide container.
     * @param {string}      unit      Target unit: 'cm' or 'in'.
     */
    function convertUnits( container, unit ) {
        var cells = container.querySelectorAll( '.wsb-size-guide__td' );

        cells.forEach( function ( cell ) {
            var original = cell.getAttribute( 'data-wsb-sg-original' );
            if ( original === null ) {
                // Store original value on first conversion.
                cell.setAttribute( 'data-wsb-sg-original', cell.textContent.trim() );
                original = cell.textContent.trim();
            }

            var num = parseFloat( original );
            if ( isNaN( num ) ) {
                return;
            }

            if ( unit === 'in' ) {
                cell.textContent = ( num * CM_TO_INCH ).toFixed( 1 );
            } else {
                cell.textContent = original;
            }
        } );

        // Update active button.
        var buttons = container.querySelectorAll( '[data-wsb-sg-unit]' );
        buttons.forEach( function ( btn ) {
            btn.classList.toggle(
                'wsb-size-guide__unit-btn--active',
                btn.getAttribute( 'data-wsb-sg-unit' ) === unit
            );
        } );
    }

    /**
     * Initialize all size guide instances.
     */
    function init() {
        // Open trigger.
        document.addEventListener( 'click', function ( e ) {
            var trigger = e.target.closest( '[data-wsb-sg-trigger]' );
            if ( trigger ) {
                e.preventDefault();
                var container = trigger.closest( '[data-wsb-module="size_guide"]' );
                if ( container ) {
                    var content = container.querySelector( '[data-wsb-sg-content]' );
                    var isOpen  = content && content.classList.contains( 'wsb-size-guide__content--open' );
                    if ( isOpen ) {
                        closeGuide( container );
                    } else {
                        openGuide( container );
                    }
                }
            }
        } );

        // Close button.
        document.addEventListener( 'click', function ( e ) {
            var closeBtn = e.target.closest( '[data-wsb-sg-close]' );
            if ( closeBtn ) {
                var container = closeBtn.closest( '[data-wsb-module="size_guide"]' );
                if ( container ) {
                    closeGuide( container );
                }
            }
        } );

        // Overlay click to close.
        document.addEventListener( 'click', function ( e ) {
            var overlay = e.target.closest( '[data-wsb-sg-overlay]' );
            if ( overlay ) {
                var container = overlay.closest( '[data-wsb-module="size_guide"]' );
                if ( container ) {
                    closeGuide( container );
                }
            }
        } );

        // Escape key to close.
        document.addEventListener( 'keydown', function ( e ) {
            if ( e.key !== 'Escape' ) {
                return;
            }
            var openContent = document.querySelector( '.wsb-size-guide__content--open' );
            if ( openContent ) {
                var container = openContent.closest( '[data-wsb-module="size_guide"]' );
                if ( container ) {
                    closeGuide( container );
                }
            }
        } );

        // Unit toggle.
        document.addEventListener( 'click', function ( e ) {
            var unitBtn = e.target.closest( '[data-wsb-sg-unit]' );
            if ( unitBtn ) {
                var unit      = unitBtn.getAttribute( 'data-wsb-sg-unit' );
                var container = unitBtn.closest( '[data-wsb-module="size_guide"]' );
                if ( container && unit ) {
                    convertUnits( container, unit );
                }
            }
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
