/**
 * Size Guide — Frontend JS
 *
 * - Window or side panel (native <dialog>: focus kept inside, Escape closes)
 *   or a section that opens in place.
 * - cm ⇄ inches only for measurement columns (their header says cm / in),
 *   ranges kept ("86-91" → "33.9-35.8"), header labels follow.
 * - The row of the size chosen in the product's options is marked.
 */
( function () {
    'use strict';

    var CM_PER_IN = 2.54;

    function box( node ) { return node && node.closest( '[data-wsb-module="size_guide"]' ); }

    function open( el ) {
        var content = el.querySelector( '[data-wsb-sg-content]' );
        var trigger = el.querySelector( '[data-wsb-sg-trigger]' );
        if ( ! content ) return;
        markSize( el );
        if ( content.showModal ) {
            content.showModal();
            el._wsbScroll = document.documentElement.style.overflow;
            document.documentElement.style.overflow = 'hidden';
        } else {
            content.hidden = false;
            content.setAttribute( 'open', '' );
        }
        if ( trigger ) trigger.setAttribute( 'aria-expanded', 'true' );
    }

    function close( el ) {
        var content = el.querySelector( '[data-wsb-sg-content]' );
        if ( content.showModal ) { content.close(); return; } // the rest, in "close"
        content.hidden = true;
        content.removeAttribute( 'open' );
        el.querySelector( '[data-wsb-sg-trigger]' ).setAttribute( 'aria-expanded', 'false' );
    }

    // "Talla: M" chosen → the "M" row, whichever attribute holds the size.
    function markSize( el ) {
        var label = el.getAttribute( 'data-wsb-sg-mark' );
        if ( label === null ) return;
        var chosen = [].map.call( document.querySelectorAll( 'form.variations_form select[name^="attribute_"]' ), function ( s ) {
            return s.value && s.selectedOptions[ 0 ] ? s.selectedOptions[ 0 ].textContent.trim().toLowerCase() : '';
        } ).filter( Boolean );
        el.querySelectorAll( '[data-wsb-sg-size]' ).forEach( function ( row ) {
            var on = chosen.indexOf( row.getAttribute( 'data-wsb-sg-size' ).trim().toLowerCase() ) > -1;
            var tag = row.querySelector( '.wsb-sg__mine' );
            row.classList.toggle( 'is-mine', on );
            if ( on && ! tag ) {
                tag = document.createElement( 'span' );
                tag.className = 'wsb-sg__mine';
                tag.textContent = label;
                row.firstElementChild.appendChild( tag );
            } else if ( ! on && tag ) tag.remove();
        } );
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
            if ( c ) ( c.hasAttribute( 'open' ) ? close : open )( el );
            return;
        }
        // The dialog itself is only hit outside its panel: the backdrop.
        if ( t.closest( '[data-wsb-sg-close]' ) || t.matches( 'dialog[data-wsb-sg-content]' ) ) { close( box( t ) ); return; }
        var u = t.closest( '[data-wsb-sg-unit]' );
        if ( u ) setUnit( box( u ), u.getAttribute( 'data-wsb-sg-unit' ) );
    } );

    // Closed by any means (Escape too). "close" does not bubble: capture it.
    document.addEventListener( 'close', function ( e ) {
        var el = e.target.matches && e.target.matches( '[data-wsb-sg-content]' ) ? box( e.target ) : null;
        if ( ! el ) return;
        document.documentElement.style.overflow = el._wsbScroll || '';
        var trigger = el.querySelector( '[data-wsb-sg-trigger]' );
        if ( trigger ) trigger.setAttribute( 'aria-expanded', 'false' );
    }, true );

    // Open in place: keep the mark up to date (WooCommerce sends jQuery events too, after these).
    document.addEventListener( 'change', function ( e ) {
        if ( ! e.target.closest || ! e.target.closest( 'form.variations_form' ) ) return;
        document.querySelectorAll( '.wsb-sg [data-wsb-sg-content][open]' ).forEach( function ( c ) { markSize( box( c ) ); } );
    } );
} )();
