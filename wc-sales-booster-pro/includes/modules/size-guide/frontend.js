/**
 * Size Guide — Frontend JS
 *
 * - Modal (dialog: focus kept inside, Escape / overlay closes, focus back
 *   to the button) or expandable section.
 * - cm ⇄ inches only for measurement columns (their header says cm / in),
 *   ranges kept ("86-91" → "33.9-35.8"), header labels follow.
 */
( function () {
    'use strict';

    var CM_PER_IN = 2.54;
    var FOCUSABLE = 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])';

    function box( node ) { return node && node.closest( '[data-wsb-module="size_guide"]' ); }

    function open( el ) {
        var content = el.querySelector( '[data-wsb-sg-content]' );
        var trigger = el.querySelector( '[data-wsb-sg-trigger]' );
        if ( ! content ) return;
        content.hidden = false;
        content.classList.add( 'wsb-sg__content--open' );
        if ( trigger ) trigger.setAttribute( 'aria-expanded', 'true' );
        if ( el.getAttribute( 'data-wsb-sg-display' ) === 'modal' ) {
            el._wsbScroll = document.documentElement.style.overflow;
            document.documentElement.style.overflow = 'hidden';
            var first = content.querySelector( '[data-wsb-sg-close]' ) || content.querySelector( FOCUSABLE );
            if ( first ) first.focus();
        }
    }

    function close( el ) {
        var content = el.querySelector( '[data-wsb-sg-content]' );
        var trigger = el.querySelector( '[data-wsb-sg-trigger]' );
        if ( ! content || content.hidden ) return;
        content.hidden = true;
        content.classList.remove( 'wsb-sg__content--open' );
        if ( trigger ) { trigger.setAttribute( 'aria-expanded', 'false' ); trigger.focus(); }
        if ( el.getAttribute( 'data-wsb-sg-display' ) === 'modal' ) document.documentElement.style.overflow = el._wsbScroll || '';
    }

    function fmt( n ) { return ( Math.round( n * 10 ) / 10 ).toString(); }

    // Convert every number in a cell ("86-91", "86,5", "34 – 36") keeping the rest.
    function convert( text, factor ) {
        return text.replace( /\d+(?:[.,]\d+)?/g, function ( m ) {
            return fmt( parseFloat( m.replace( ',', '.' ) ) * factor );
        } );
    }

    function setUnit( el, unit ) {
        var cm = el.getAttribute( 'data-wsb-sg-cm-label' ) || 'cm';
        var inch = el.getAttribute( 'data-wsb-sg-in-label' ) || 'in';
        el.querySelectorAll( '[data-wsb-sg-col]' ).forEach( function ( cell ) {
            var base = cell.getAttribute( 'data-wsb-sg-col' );
            if ( cell.getAttribute( 'data-orig' ) === null ) cell.setAttribute( 'data-orig', cell.textContent );
            var orig = cell.getAttribute( 'data-orig' );
            if ( unit === base ) { cell.textContent = orig; return; }
            if ( cell.tagName === 'TH' ) {
                cell.textContent = base === 'cm'
                    ? orig.replace( /\b(cm|centimet(er|re)s?)\b|centímetros?/i, inch )
                    : orig.replace( /\b(in|inch(es)?)\b|pulgadas?|"/i, cm );
                return;
            }
            cell.textContent = convert( orig, base === 'cm' ? 1 / CM_PER_IN : CM_PER_IN );
        } );
        el.querySelectorAll( '[data-wsb-sg-unit]' ).forEach( function ( btn ) {
            var on = btn.getAttribute( 'data-wsb-sg-unit' ) === unit;
            btn.classList.toggle( 'wsb-sg__unit--active', on );
            btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
        } );
    }

    document.addEventListener( 'click', function ( e ) {
        var t = e.target && e.target.closest ? e.target : null;
        if ( ! t ) return;
        var trigger = t.closest( '[data-wsb-sg-trigger]' );
        if ( trigger ) {
            e.preventDefault();
            var el = box( trigger );
            var c = el && el.querySelector( '[data-wsb-sg-content]' );
            if ( c ) ( c.hidden ? open : close )( el );
            return;
        }
        var x = t.closest( '[data-wsb-sg-close], [data-wsb-sg-overlay]' );
        if ( x ) { close( box( x ) ); return; }
        var u = t.closest( '[data-wsb-sg-unit]' );
        if ( u ) setUnit( box( u ), u.getAttribute( 'data-wsb-sg-unit' ) );
    } );

    document.addEventListener( 'keydown', function ( e ) {
        var dialog = document.querySelector( '.wsb-sg--modal [data-wsb-sg-content]:not([hidden])' );
        if ( ! dialog ) return;
        if ( e.key === 'Escape' ) { close( box( dialog ) ); return; }
        if ( e.key !== 'Tab' ) return;
        // Keep focus inside the dialog.
        var items = Array.prototype.filter.call( dialog.querySelectorAll( FOCUSABLE ), function ( n ) { return n.offsetParent !== null; } );
        if ( ! items.length ) return;
        var first = items[ 0 ], last = items[ items.length - 1 ];
        if ( e.shiftKey && document.activeElement === first ) { e.preventDefault(); last.focus(); }
        else if ( ! e.shiftKey && document.activeElement === last ) { e.preventDefault(); first.focus(); }
    } );
} )();
