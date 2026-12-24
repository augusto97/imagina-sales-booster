/**
 * Back in Stock — Frontend JS
 *
 * - Sends the form without reloading (it also works as a normal POST).
 * - Variable products: the form appears for an out-of-stock variation and
 *   subscribes to that variation (jQuery only to hear WooCommerce events).
 */
( function () {
    'use strict';

    function show( box, text, kind ) {
        var el = box.querySelector( '[data-wsb-bis-message]' );
        var icons = box.querySelector( '[data-wsb-bis-icons]' );
        if ( ! el ) return;
        el.className = 'wsb-bis__msg wsb-bis__msg--' + kind;
        el.textContent = '';
        box.classList.toggle( 'is-error', !! text && kind === 'error' );
        box.classList.toggle( 'is-done', !! text && kind === 'success' );
        if ( ! text ) return;
        var icon = icons && icons.content && icons.content.querySelector( '.is-' + kind );
        if ( icon ) el.appendChild( icon.cloneNode( true ) );
        var span = document.createElement( 'span' );
        span.textContent = text;
        el.appendChild( span );
    }

    function submit( form ) {
        var box = form.closest( '[data-wsb-module="back_in_stock"]' );
        var btn = form.querySelector( '[data-wsb-bis-submit]' );
        var email = form.querySelector( '[data-wsb-bis-email]' );
        var target = form.querySelector( '[data-wsb-bis-target]' );
        if ( ! box || ! btn || ! email || ! email.value.trim() || btn.disabled ) return;

        var id = target ? target.value : '';
        var data = new FormData( form );
        show( box, '', 'info' );
        btn.disabled = true;
        btn.setAttribute( 'aria-busy', 'true' );

        // The answer may arrive when another option is already chosen.
        function answer( text, kind ) {
            if ( kind === 'success' ) ( box._wsbDone = box._wsbDone || {} )[ id ] = text;
            if ( ! target || target.value === id ) show( box, text, kind );
        }

        var url = ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) ? wsbData.ajaxUrl : form.action;

        fetch( url, { method: 'POST', credentials: 'same-origin', body: data } )
            .then( function ( r ) { return r.json(); } )
            .then( function ( res ) {
                var d = res && res.data || {};
                if ( res && res.success ) {
                    answer( box.getAttribute( 'data-wsb-bis-success' ) || d.message || 'OK', 'success' );
                } else if ( d.code === 'already_subscribed' ) {
                    answer( box.getAttribute( 'data-wsb-bis-already' ) || d.message, 'info' );
                } else {
                    answer( d.message || box.getAttribute( 'data-wsb-bis-error' ) || 'Error', 'error' );
                }
            } )
            .catch( function () { answer( box.getAttribute( 'data-wsb-bis-error' ) || 'Error', 'error' ); } )
            .then( function () { btn.disabled = false; btn.removeAttribute( 'aria-busy' ); } );
    }

    // "Negro / S", as the shopper reads it in the options.
    function chosen( vform, v ) {
        var names = [].map.call( vform.querySelectorAll( 'select[name^="attribute_"]' ), function ( s ) {
            return s.value && s.selectedOptions[ 0 ] ? s.selectedOptions[ 0 ].textContent.trim() : '';
        } ).filter( Boolean );
        if ( ! names.length && v.attributes ) {
            names = Object.keys( v.attributes ).map( function ( k ) {
                var a = String( v.attributes[ k ] ).replace( /-/g, ' ' );
                return a.charAt( 0 ).toUpperCase() + a.slice( 1 );
            } ).filter( Boolean );
        }
        return names.join( ' / ' );
    }

    function followVariations( box ) {
        var ids;
        try { ids = JSON.parse( box.getAttribute( 'data-wsb-bis-variations' ) || 'null' ); } catch ( e ) { return; }
        var vform = document.querySelector( 'form.variations_form' );
        var target = box.querySelector( '[data-wsb-bis-target]' );
        var name = box.querySelector( '[data-wsb-bis-variation]' );
        if ( ! ids || ! vform || ! target || ! window.jQuery ) return;

        // Some themes print this block above the options: there it appears out
        // of sight and pushes them down. It goes right after them instead.
        if ( vform.parentNode && box.compareDocumentPosition( vform ) & Node.DOCUMENT_POSITION_FOLLOWING ) {
            vform.parentNode.insertBefore( box, vform.nextSibling );
        }

        function toggle( on ) {
            box.hidden = ! on;
            vform.classList.toggle( 'wsb-bis-on', on && box.hasAttribute( 'data-wsb-bis-hide-cart' ) );
        }

        window.jQuery( vform )
            .on( 'found_variation', function ( e, v ) {
                var waitable = ids.indexOf( v.variation_id ) !== -1;
                toggle( waitable );
                if ( ! waitable ) return;
                if ( name ) {
                    name.textContent = chosen( vform, v );
                    name.hidden = ! name.textContent;
                }
                var id = String( v.variation_id );
                if ( target.value === id ) return;
                target.value = id;
                var done = box._wsbDone && box._wsbDone[ id ];
                show( box, done || '', done ? 'success' : 'info' );
            } )
            .on( 'reset_data', function () { toggle( false ); } );
    }

    document.addEventListener( 'submit', function ( e ) {
        var form = e.target && e.target.closest ? e.target.closest( '[data-wsb-bis-form]' ) : null;
        if ( ! form ) return;
        e.preventDefault();
        submit( form );
    } );

    function init() {
        document.querySelectorAll( '[data-wsb-bis-variations]' ).forEach( followVariations );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
