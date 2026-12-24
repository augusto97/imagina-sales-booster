/**
 * Satisfaction Rate — Frontend JS
 *
 * Grows the bar when it comes into view and takes "Based on N reviews" to
 * the reviews, opening their tab or accordion if they are inside one.
 */
( function () {
    'use strict';

    function openReviews( e ) {
        var link = e.target.closest( '[data-wsb-sr-link]' );
        if ( ! link ) return;
        var panel  = document.getElementById( 'tab-reviews' );
        var target = document.getElementById( 'reviews' ) || panel || document.querySelector( '.wp-block-woocommerce-product-reviews, .wp-block-woocommerce-blockified-product-reviews' );
        if ( ! target ) return;
        e.preventDefault();

        var tab = document.querySelector( '.reviews_tab a, [href="#tab-reviews"], [aria-controls="tab-reviews"]' );
        if ( tab && panel && ! panel.offsetParent ) tab.click();
        var details = target.closest( 'details' );
        if ( details ) details.open = true;
        var item = target.closest( '.wp-block-woocommerce-accordion-item, .wp-block-accordion-item' );
        var head = item && item.querySelector( 'button[aria-expanded="false"]' );
        if ( head ) head.click();

        var calm = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
        setTimeout( function () {
            window.scrollTo( { top: target.getBoundingClientRect().top + window.pageYOffset - 100, behavior: calm ? 'auto' : 'smooth' } );
            // Keyboard and screen readers follow.
            if ( ! target.hasAttribute( 'tabindex' ) ) target.setAttribute( 'tabindex', '-1' );
            target.style.outline = 'none';
            target.focus( { preventScroll: true } );
        }, 60 );
    }

    function init() {
        document.addEventListener( 'click', openReviews );
        if ( ! ( 'IntersectionObserver' in window ) ) return;
        var seen = new IntersectionObserver( function ( entries ) {
            entries.forEach( function ( entry ) {
                if ( ! entry.isIntersecting ) return;
                seen.unobserve( entry.target );
                entry.target.classList.add( 'wsb-satisfaction-rate--enter' );
            } );
        } );
        document.querySelectorAll( '[data-wsb-module="satisfaction_rate"]' ).forEach( function ( el ) { seen.observe( el ); } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
