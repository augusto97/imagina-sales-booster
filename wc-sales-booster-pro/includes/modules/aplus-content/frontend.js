/**
 * A+ Content – Frontend JavaScript
 *
 * Handles lazy-loading of images via IntersectionObserver
 * and smooth section reveal animations.
 * Vanilla ES6+, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Initialize A+ content sections with fade-in on scroll.
     */
    function init() {
        var sections = document.querySelectorAll( '.wsb-aplus__section' );

        if ( ! sections.length || ! ( 'IntersectionObserver' in window ) ) {
            // If no IntersectionObserver support, show all sections immediately.
            sections.forEach( function ( section ) {
                section.style.opacity = '1';
                section.style.transform = 'none';
            } );
            return;
        }

        // Set initial hidden state.
        sections.forEach( function ( section ) {
            section.style.opacity = '0';
            section.style.transform = 'translateY(20px)';
            section.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        } );

        var observer = new IntersectionObserver( function ( entries ) {
            entries.forEach( function ( entry ) {
                if ( entry.isIntersecting ) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'none';
                    observer.unobserve( entry.target );
                }
            } );
        }, {
            rootMargin: '0px 0px -50px 0px',
            threshold: 0.1
        } );

        sections.forEach( function ( section ) {
            observer.observe( section );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
