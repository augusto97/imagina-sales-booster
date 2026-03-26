/**
 * Module: Recent Purchases — rotates popup notifications.
 *
 * @package WSB
 */
( function () {
    'use strict';

    const STORAGE_KEY = 'wsb_rp_shown_count';

    /**
     * Initialize the Recent Purchases module.
     */
    function init() {
        const container = document.querySelector( '[data-wsb-module="recent_purchases"]' );
        if ( ! container ) {
            return;
        }

        let config;
        try {
            config = JSON.parse( container.getAttribute( 'data-wsb-config' ) || '{}' );
        } catch ( e ) {
            return;
        }

        const purchases        = config.purchases || [];
        const rotationInterval = config.rotationInterval || 5000;
        const maxPerSession    = config.maxPerSession || 5;
        const displayDuration  = config.displayDuration || 5000;

        if ( ! purchases.length ) {
            return;
        }

        // Check session count.
        let shownCount = parseInt( sessionStorage.getItem( STORAGE_KEY ) || '0', 10 );
        if ( shownCount >= maxPerSession ) {
            return;
        }

        const notification = container.querySelector( '.wsb-recent-purchases__notification' );
        const thumb        = container.querySelector( '.wsb-recent-purchases__thumb' );
        const textEl       = container.querySelector( '.wsb-recent-purchases__text' );
        const timeEl       = container.querySelector( '.wsb-recent-purchases__time' );
        const closeBtn     = container.querySelector( '.wsb-recent-purchases__close' );

        if ( ! notification || ! thumb || ! textEl || ! timeEl ) {
            return;
        }

        let currentIndex = 0;
        let hideTimer    = null;
        let rotateTimer  = null;
        let dismissed    = false;

        /**
         * Show the container (make it visible in the DOM).
         */
        function showContainer() {
            container.style.display = '';
        }

        /**
         * Populate the notification with purchase data and slide it in.
         *
         * @param {Object} purchase Purchase data.
         */
        function showNotification( purchase ) {
            if ( dismissed ) {
                return;
            }

            // Check session limit again.
            shownCount = parseInt( sessionStorage.getItem( STORAGE_KEY ) || '0', 10 );
            if ( shownCount >= maxPerSession ) {
                cleanup();
                return;
            }

            // Populate content.
            thumb.src = purchase.image_url || '';
            thumb.alt = purchase.product_name || '';

            textEl.innerHTML =
                '<strong>' + escapeHtml( purchase.name ) + '</strong> ' +
                escapeHtml( purchase.city ? purchase.city : '' ) +
                ' ' + escapeHtml( purchase.product_name );

            timeEl.textContent = purchase.time_ago || '';

            // Show the container and trigger slide-in.
            showContainer();
            container.classList.remove( 'wsb-recent-purchases--hiding' );

            // Force reflow so the transition fires.
            void notification.offsetHeight;
            container.classList.add( 'wsb-recent-purchases--visible' );

            // Increment shown count.
            shownCount++;
            sessionStorage.setItem( STORAGE_KEY, String( shownCount ) );

            // Auto-hide after displayDuration.
            clearTimeout( hideTimer );
            hideTimer = setTimeout( hideNotification, displayDuration );
        }

        /**
         * Slide the notification out.
         */
        function hideNotification() {
            container.classList.remove( 'wsb-recent-purchases--visible' );
            container.classList.add( 'wsb-recent-purchases--hiding' );
        }

        /**
         * Rotate to the next purchase after the current one is hidden.
         */
        function scheduleNext() {
            currentIndex++;
            if ( currentIndex >= purchases.length ) {
                currentIndex = 0;
            }

            if ( shownCount >= maxPerSession ) {
                cleanup();
                return;
            }

            rotateTimer = setTimeout( function () {
                showNotification( purchases[ currentIndex ] );
            }, rotationInterval );
        }

        /**
         * Clean up timers.
         */
        function cleanup() {
            clearTimeout( hideTimer );
            clearTimeout( rotateTimer );
        }

        /**
         * Escape HTML entities in a string.
         *
         * @param {string} str Raw string.
         * @return {string} Escaped string.
         */
        function escapeHtml( str ) {
            const div = document.createElement( 'div' );
            div.appendChild( document.createTextNode( str ) );
            return div.innerHTML;
        }

        // Listen for the hide transition to end, then schedule next.
        notification.addEventListener( 'transitionend', function ( e ) {
            if ( e.propertyName === 'transform' && container.classList.contains( 'wsb-recent-purchases--hiding' ) ) {
                container.classList.remove( 'wsb-recent-purchases--hiding' );
                scheduleNext();
            }
        } );

        // Close button.
        if ( closeBtn ) {
            closeBtn.addEventListener( 'click', function () {
                dismissed = true;
                hideNotification();
                cleanup();
            } );
        }

        // Start showing after an initial delay.
        setTimeout( function () {
            showNotification( purchases[ currentIndex ] );
        }, 3000 );
    }

    // Initialize when DOM is ready.
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
