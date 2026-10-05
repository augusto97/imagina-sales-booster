/**
 * Return Policy — Frontend JS
 * Toggle expandable detail section.
 */
( function () {
    'use strict';

    document.addEventListener( 'click', function ( e ) {
        var btn = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '[data-wsb-rp-toggle]' );
        if ( ! btn ) return;

        var el = btn.closest( '[data-wsb-module="return_policy"]' );
        if ( ! el ) return;

        var detail = el.querySelector( '[data-wsb-rp-detail]' );
        if ( ! detail ) return;

        var open = detail.classList.toggle( 'wsb-rp__detail--open' );
        btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
    } );
} )();
