/**
 * Size Guide — Frontend JS
 * Modal/expandable open/close + unit toggle (cm/inches).
 */
( function () {
    'use strict';

    var CM_TO_IN = 0.393701;

    function openGuide( el ) {
        var content = el.querySelector( '[data-wsb-sg-content]' );
        var trigger = el.querySelector( '[data-wsb-sg-trigger]' );
        if ( ! content ) return;
        content.classList.add( 'wsb-sg__content--open' );
        content.setAttribute( 'aria-hidden', 'false' );
        if ( trigger ) trigger.setAttribute( 'aria-expanded', 'true' );
        if ( el.dataset.wsbSgDisplay === 'modal' ) {
            document.body.style.overflow = 'hidden';
            var close = content.querySelector( '[data-wsb-sg-close]' );
            if ( close ) close.focus();
        }
    }

    function closeGuide( el ) {
        var content = el.querySelector( '[data-wsb-sg-content]' );
        var trigger = el.querySelector( '[data-wsb-sg-trigger]' );
        if ( ! content ) return;
        content.classList.remove( 'wsb-sg__content--open' );
        content.setAttribute( 'aria-hidden', 'true' );
        if ( trigger ) { trigger.setAttribute( 'aria-expanded', 'false' ); trigger.focus(); }
        document.body.style.overflow = '';
    }

    function convertUnits( el, unit ) {
        el.querySelectorAll( '.wsb-sg__td' ).forEach( function ( cell ) {
            var orig = cell.getAttribute( 'data-orig' );
            if ( orig === null ) { cell.setAttribute( 'data-orig', cell.textContent.trim() ); orig = cell.textContent.trim(); }
            var num = parseFloat( orig );
            if ( isNaN( num ) ) return;
            cell.textContent = unit === 'in' ? ( num * CM_TO_IN ).toFixed( 1 ) : orig;
        } );
        el.querySelectorAll( '[data-wsb-sg-unit]' ).forEach( function ( btn ) {
            btn.classList.toggle( 'wsb-sg__unit--active', btn.dataset.wsbSgUnit === unit );
        } );
    }

    function init() {
        document.addEventListener( 'click', function ( e ) {
            var trigger = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '[data-wsb-sg-trigger]' );
            if ( trigger ) {
                e.preventDefault();
                var el = trigger.closest( '[data-wsb-module="size_guide"]' );
                if ( ! el ) return;
                var open = el.querySelector( '.wsb-sg__content--open' );
                open ? closeGuide( el ) : openGuide( el );
                return;
            }

            var close = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '[data-wsb-sg-close]' ) || ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '[data-wsb-sg-overlay]' );
            if ( close ) {
                var el2 = close.closest( '[data-wsb-module="size_guide"]' );
                if ( el2 ) closeGuide( el2 );
                return;
            }

            var unitBtn = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '[data-wsb-sg-unit]' );
            if ( unitBtn ) {
                var el3 = unitBtn.closest( '[data-wsb-module="size_guide"]' );
                if ( el3 ) convertUnits( el3, unitBtn.dataset.wsbSgUnit );
            }
        } );

        document.addEventListener( 'keydown', function ( e ) {
            if ( e.key === 'Escape' ) {
                var open = document.querySelector( '.wsb-sg__content--open' );
                if ( open ) closeGuide( open.closest( '[data-wsb-module="size_guide"]' ) );
            }
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
